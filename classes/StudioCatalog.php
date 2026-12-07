<?php

/** The same local catalog drives the editor and authoritative checkout validation. */
final class StudioCatalog
{
    public static function catalog(): array
    {
        $catalog = json_decode(file_get_contents(__DIR__ . '/../assets/models/studio-catalog.json'), true, flags: JSON_THROW_ON_ERROR);
        return class_exists('AdminSettings') ? AdminSettings::catalog($catalog,($GLOBALS['conn'] ?? null) instanceof PDO ? $GLOBALS['conn'] : null) : $catalog;
    }

    public static function snapshot(array $config, int $quantity, bool $forCart = true): array
    {
        $catalog = self::catalog();
        $template = null;
        foreach ($catalog['templates'] as $candidate) {
            if ($candidate['id'] === ($config['templateId'] ?? null) && $candidate['enabled']) $template = $candidate;
        }
        $name = $config['name'] ?? null;
        $size = $config['size'] ?? null;
        if (!$template || ($config['configurationVersion'] ?? null) !== $template['configurationVersion']
            || ($config['appearanceVersion'] ?? null) !== 'surface-v2'
            || !is_string($name) || trim($name) === '' || mb_strlen($name) > 80
            || !(($size === null && !$forCart) || in_array($size, array_column(array_filter($template['sizes'], static fn ($s) => $s['enabled']), 'value'), true))
            || $quantity < 1 || $quantity > $template['maxQuantity']) {
            throw new DomainException('This design needs an available template, size and current configuration. Open it in Design It Yourself.');
        }
        if($forCart&&($template['availableForNew']??true)===false)throw new DomainException('This template is archived for new orders. Your saved design is kept.');
        if ($forCart && !empty($template['requiresStock']) && empty($template['stockTracked']) && ($GLOBALS['conn'] ?? null) instanceof PDO) {
            throw new DomainException('Stock is not set up for this template yet.');
        }
        if ($forCart && !empty($template['stockTracked'])) {
            if (($template['totalStock'] ?? 0) <= 0) {
                throw new DomainException('This template is currently out of stock. Your saved design is kept.');
            }
            $sizeRow = null;
            foreach ($template['sizes'] as $candidateSize) {
                if ((int) $candidateSize['value'] === (int) $size) {
                    $sizeRow = $candidateSize;
                    break;
                }
            }
            $sizeStock = (int) ($sizeRow['stock'] ?? 0);
            if ($sizeStock <= 0) {
                throw new DomainException('Size ' . (int) $size . ' is currently out of stock for this template. Choose another available size.');
            }
            if ($quantity > $sizeStock) {
                throw new DomainException('Only ' . $sizeStock . ' ' . ($sizeStock === 1 ? 'pair is' : 'pairs are') . ' available in Size ' . (int) $size . ' for this template.');
            }
        }
        $parts = $config['selections'] ?? null;
        $layout = $config['upperLayoutVersion'] ?? 1;
        if (isset($template['upperLayoutVersion']) && (!in_array($layout, [1,2], true) || (array_key_exists('upperLayoutVersion',$config) && !in_array($config['upperLayoutVersion'],[1,2],true)))) throw new DomainException('Choose an available upper layout.');
        $activeComponents = array_filter($template['components'], static fn ($c) => empty($c['retired']) && ($c['introducedUpperLayout'] ?? 1) <= $layout);
        if (!is_array($parts) || !array_is_list($parts) || count($parts) < count($activeComponents) || count($parts) > count($template['components'])) {
            throw new DomainException('Choose an available option for every shoe part.');
        }
        $components = array_column($template['components'], null, 'id');
        $seen = $snapshots = $upgrades = [];
        $grouped = [];
        $unit = $template['basePriceCentavos'];
        foreach ($parts as $part) {
            if (!is_array($part)) throw new DomainException('A shoe part is invalid.');
            $id = $part['componentId'] ?? null;
            if (!is_int($id) || !isset($components[$id]) || isset($seen[$id])) throw new DomainException('A shoe part is missing or repeated.');
            $seen[$id] = true;
            $component = $components[$id];
            if (($component['introducedUpperLayout'] ?? 1) > $layout) throw new DomainException('Confirm the upper layout update before adding new parts.');
            $tone = $part['patternToneMode'] ?? null;
            if (!in_array($tone, ['auto', 'light', 'dark'], true)) throw new DomainException('Choose an available pattern tone.');
            $snapshot = ['component' => $id === 2201 && $layout === 1 ? 'Upper body (side panels + toe box)' : $component['name'], 'componentId' => $id, 'patternToneMode' => $tone];
            foreach (['color' => 'colorOptionId', 'finish' => 'finishOptionId', 'pattern' => 'patternOptionId'] as $kind => $field) {
                $optionId = $part[$field] ?? null;
                if (!is_int($optionId)) throw new DomainException('A part selection is invalid.');
                $choice = null;
                if ($kind === 'color' && !empty($template['replaceBaseColor']) && $optionId === $id * 1000 + 100) {
                    $choice = ['name' => 'Original color', 'surchargeCentavos' => 0];
                }
                $values = $catalog[['color' => 'colors', 'finish' => 'finishes', 'pattern' => 'patterns'][$kind]];
                foreach ($values as $value) {
                    $allowed = $kind === 'color' || !empty($component['fabric']) || ($kind === 'finish' && $value['id'] <= 2202) || ($kind === 'pattern' && $value['id'] === 2401);
                    if ($allowed && $value['enabled'] && $optionId === $id * 1000 + $value['id'] - ($kind === 'pattern' ? 2100 : 2000)) $choice = $value;
                }
                foreach ($catalog['legacyOptions'] as $legacy) {
                    if ($legacy['componentId'] === $id && $legacy['kind'] === $kind && $legacy['id'] === $optionId && $legacy['enabled']) {
                        $choice = ['name' => $legacy['label'], 'surchargeCentavos' => $legacy['surchargeCentavos']];
                    }
                }
                if (!$choice) throw new DomainException('A customization choice is unavailable for this shoe part.');
                if($forCart&&empty($component['retired'])&&($choice['selectable']??true)===false)throw new DomainException('A selected option is archived for new orders. Choose an available option; your saved copy is kept.');
                // Retired IDs remain valid archival selections, never active charges.
                $cost = !empty($component['retired']) ? 0 : ($choice['surchargeCentavos'] ?? 0);
                if (!empty($component['pricingGroup']) && $layout === 2) {
                    $groupKey = $component['pricingGroup'] . ':' . $kind;
                    if (!isset($grouped[$groupKey]) || $grouped[$groupKey]['centavos'] < $cost) $grouped[$groupKey] = ['label' => 'Upper (side panels + toe box) / ' . $choice['name'], 'optionId' => $optionId, 'centavos' => $cost];
                } else {
                    $unit += $cost;
                    if ($cost) $upgrades[] = ['label' => $component['name'] . ' / ' . $choice['name'], 'optionId' => $optionId, 'centavos' => $cost];
                }
                $snapshot[$field] = $optionId;
                $snapshot[$kind] = $choice['name'];
            }
            if (empty($component['retired'])) $snapshots[] = $snapshot;
        }
        foreach ($activeComponents as $component) {
            if (!isset($seen[$component['id']])) throw new DomainException('Choose an available option for every shoe part.');
        }
        foreach ($grouped as $upgrade) { $unit += $upgrade['centavos']; if ($upgrade['centavos']) $upgrades[] = $upgrade; }
        $accessories = [];
        $normalized = array_intersect_key($config, array_flip(['templateId', 'configurationVersion', 'upperLayoutVersion', 'appearanceVersion', 'name', 'size', 'quantity', 'selections']));
        $normalized['quantity'] = $quantity;
        $normalized['name'] = trim($name);
        if (isset($template['attachments'])) {
            $logoOnly = !empty($template['attachments']['logoOnly']);
            $a = $config['accessories'] ?? [
                'assetVersion' => $template['attachments']['version'], 'tongueLogoId' => 3100,
                'labelTreatmentId' => 3201, 'charmDesignId' => 3300, 'charmFinishId' => 3401,
            ];
            $versions = [$template['attachments']['version']];
            if ($template['id'] === 101) $versions[] = 'court-attachments-v1';
            if (!is_array($a) || !in_array($a['assetVersion'] ?? null, $versions, true)) throw new DomainException('Update the accessory configuration before checkout.');
            $fields = ['logo' => 'tongueLogoId', 'label' => 'labelTreatmentId'];
            if ($logoOnly) {
                if (($a['charmDesignId'] ?? null) !== 3300 || ($a['charmFinishId'] ?? null) !== 3401) throw new DomainException('Charms are unavailable for this template.');
            } else {
                $fields += ['charm' => 'charmDesignId', 'metal' => 'charmFinishId'];
            }
            foreach ($fields as $kind => $field) {
                $id = $kind === 'label' ? ($a['logoColorId'] ?? $a[$field] ?? null) : ($a[$field] ?? null);
                $choice = null;
                foreach ($catalog['accessoryOptions'] as $option) {
                    if ($option['enabled'] && $option['templateId'] === ($logoOnly ? 101 : $template['id']) && $option['kind'] === $kind && $option['id'] === $id) $choice = $option;
                }
                if (!$choice) throw new DomainException('Choose an available accessory.');
                $applicable = !((($kind === 'label' || ($logoOnly && $kind === 'logo')) && $a['tongueLogoId'] === 3100) || ($kind === 'metal' && $a['charmDesignId'] === 3300));
                if ($applicable) {
                    $accessories[] = $choice['name'];
                    $unit += $choice['surchargeCentavos'];
                    if ($choice['surchargeCentavos']) $upgrades[] = ['label' => $choice['name'], 'optionId' => $id, 'centavos' => $choice['surchargeCentavos']];
                }
            }
            $a['assetVersion'] = $template['attachments']['version'];
            $a['logoColorId'] = $a['logoColorId'] ?? $a['labelTreatmentId'];
            $a['labelTreatmentId'] = $a['logoColorId'];
            $a['attachmentType'] = $a['charmDesignId'] === 3300 ? 'none' : ($a['charmDesignId'] === 3302 ? 'lace' : 'eyelet');
            $normalized['accessories'] = $a;
        } elseif (!empty($config['accessories'])) {
            throw new DomainException('Accessories are unavailable for this template.');
        }
        return [
            'name' => trim($name), 'template_name' => $template['name'], 'template_id' => $template['id'],
            'template_slug' => $template['slug'], 'eu_size' => $size, 'quantity' => $quantity,
            'presentation_version' => $template['presentationVersion'] ?? 'pair-v2-surface-v2-attachments-v2',
            'configuration' => $normalized, 'components' => $snapshots, 'accessories' => $accessories,
            'pricing' => ['baseCentavos' => $template['basePriceCentavos'], 'upgrades' => $upgrades, 'unitCentavos' => $unit, 'lineCentavos' => $unit * $quantity],
        ];
    }
}
