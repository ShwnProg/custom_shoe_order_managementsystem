<?php

final class CartCheckout
{
    public static function draft(string $payload): array
    {
        if (strlen($payload) > 5_000_000) {
            throw new DomainException('This cart is too large. Check out fewer designs at a time.');
        }
        $items = json_decode($payload, true);
        if (!is_array($items) || !array_is_list($items) || !$items || count($items) > 20) {
            throw new DomainException('Choose 1 to 20 cart items before checking out.');
        }

        $quantities = [];
        $designs = [];
        $receipt = [];
        foreach ($items as $item) {
            if (!is_array($item)) throw new DomainException('A cart item is invalid.');
            $key = $item['key'] ?? null;
            $quantity = $item['quantity'] ?? null;
            if (!is_string($key) || !preg_match('/^[a-zA-Z0-9-]{1,80}$/D', $key)
                || isset($receipt[$key]) || !is_int($quantity) || $quantity < 1 || $quantity > 99) {
                throw new DomainException('A cart item is invalid. Review the items and try again.');
            }
            $receipt[$key] = $quantity;
            if (($item['type'] ?? '') === 'custom_design') {
                $designs[$key] = self::studioDesign($item, $quantity);
                continue;
            }
            $variant = $item['variant'] ?? null;
            if (!is_int($variant) || $variant < 1) {
                throw new DomainException('Choose a color and size for each ready-to-wear shoe before checking out.');
            }
            $quantities[$variant] = ($quantities[$variant] ?? 0) + $quantity;
            if ($quantities[$variant] > 99) {
                throw new DomainException('The cart has too many pairs of the same size and color.');
            }
        }

        return [
            'key' => bin2hex(random_bytes(16)), 'quantities' => $quantities,
            'designs' => $designs, 'receipt' => $receipt,
        ];
    }

    public static function place(PDO $db, int $user, array $draft, array $input, ?int $deliveryFee): void
    {
        if (($input['checkout_key'] ?? null) !== $draft['key']) {
            throw new DomainException('This cart changed. Review the current checkout before submitting.');
        }
        $db->beginTransaction();
        try {
            if ($draft['quantities']) {
                (new ReadyPairOrders($db))->createLines($user, $draft['quantities'], (array) ($input['prices'] ?? []), $input, $deliveryFee);
            }
            $requests = new CustomDesignRequests($db);
            foreach ($draft['designs'] as $item => $design) {
                $design['shoe'] = StudioCatalog::snapshot($design['shoe']['configuration'], $design['shoe']['quantity']);
                $key = substr(hash('sha256', $draft['key'] . ':' . $item), 0, 32);
                $requests->submit($user, $key, $design);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    private static function studioDesign(array $item, int $quantity): array
    {
        $config = $item['configuration'] ?? null;
        if (!is_array($config)) throw new DomainException('This design configuration is invalid.');
        $shoe = StudioCatalog::snapshot($config, $quantity);

        $images = [];
        $preview = $item['preview'] ?? null;
        if (is_string($preview) && strlen($preview) <= 1_350_000
            && preg_match('~^data:image/(jpeg|png|webp);base64,~', $preview, $match)) {
            $content = base64_decode(substr($preview, strlen($match[0])), true);
            $info = $content ? @getimagesizefromstring($content) : false;
            if ($info && $info['mime'] === 'image/' . $match[1] && $info[0] <= 2000 && $info[1] <= 2000) {
                $images['reference'] = ['mime' => $info['mime'], 'content' => $content];
            }
        }

        if (!isset($images['reference'])) throw new DomainException('This design needs a valid preview. Open the editor and add the pair to your cart again.');
        return [
            'source' => 'studio', 'notes' => '', 'images' => $images,
            'shoe' => $shoe,
        ];
    }
}

