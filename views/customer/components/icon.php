<?php

/** Font Awesome Free icons. The CDN and shared sizing are loaded by layouts/components/icons.php. */
function customer_icon(string $name, string $class = ''): string
{
    if ($name === 'dashboard') {
        $classes = trim('system-icon system-icon--svg ' . $class);
        return '<svg class="' . htmlspecialchars($classes, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<rect x="3.5" y="3.5" width="7" height="7" rx="1.2"/>'
            . '<rect x="13.5" y="3.5" width="7" height="7" rx="1.2"/>'
            . '<rect x="3.5" y="13.5" width="7" height="7" rx="1.2"/>'
            . '<rect x="13.5" y="13.5" width="7" height="7" rx="1.2"/>'
            . '</svg>';
    }
    $icons = [
        'grid' => 'table-cells-large',
        'dashboard' => 'chart-pie',
        'bag' => 'bag-shopping',
        'orders' => 'clipboard-list',
        'studio' => 'cube',
        'request' => 'pen-ruler',
        'ready' => 'box',
        'payments' => 'credit-card',
        'production' => 'hammer',
        'fulfillment' => 'truck',
        'products' => 'shoe-prints',
        'templates' => 'swatchbook',
        'reports' => 'chart-column',
        'audit' => 'clock-rotate-left',
        'clock' => 'clock',
        'info' => 'circle-info',
        'staff' => 'id-badge',
        'cart' => 'cart-shopping',
        'heart' => 'heart',
        'user' => 'user',
        'bell' => 'bell',
        'search' => 'magnifying-glass',
        'arrow' => 'arrow-right',
        'plus' => 'plus',
        'edit' => 'pen-to-square',
        'chevron' => 'chevron-right',
        'filter' => 'sliders',
        'lock' => 'lock',
        'settings' => 'gear',
        'check' => 'check',
        'location' => 'location-dot',
        'shield' => 'lock', // Compatibility alias for older shared views.
        'logout' => 'right-from-bracket',
        'x' => 'xmark',
        'menu' => 'bars',
        'save' => 'floppy-disk',
        'download' => 'download',
        'eye' => 'eye',
        'customize' => 'pen-ruler',
        'bookmark' => 'bookmark',
        'tracking' => 'box-open',
        'inventory' => 'box',
        'upload' => 'arrow-up-from-bracket',
        'trash' => 'trash-can',
        'check-double' => 'check-double',
    ];
    $icon = $icons[$name] ?? 'circle-question';
    $style = in_array($name, ['heart', 'user', 'bell', 'save', 'bookmark', 'trash', 'staff'], true) ? 'fa-regular' : 'fa-solid';
    $classes = trim('system-icon ' . $style . ' fa-' . $icon . ' ' . $class);
    return '<i class="' . htmlspecialchars($classes, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true"></i>';
}
