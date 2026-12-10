<?php
if (!defined('ABSPATH')) {
    exit;
}

// Produkt wird vom äußeren Aufrufer bereitgestellt.

// Holzart des Produkts ermitteln
$terms = get_the_terms(
    $product->get_id(),
    HOLZKATALOG_ATTRIBUTES::PA_HOLZART
);

if (empty($terms) || is_wp_error($terms)) {
    return;
}

// Aktive Katalogeinträge laden
$items = array_filter(
    HOLZKATALOG_Catalog::get_all(),
    function ($item) {
        return !empty($item['active']);
    }
);

// Passenden Katalogeintrag anhand des WooCommerce-Term-Slugs finden
$wood = null;

foreach ($terms as $term) {
    foreach ($items as $item) {
        if (sanitize_title($item['name_de'] ?? '') === $term->slug) {
            $wood = $item;
            break 2;
        }
    }
}

if (!$wood) {
    return;
}

// Einstellungen für die Darstellung der Holzarten
$holz_settings = wp_parse_args(
    get_option(HOLZKATALOG_OPTIONS::HOLZARTEN_SETTINGS, []),
    [
        HOLZKATALOG_OPTIONS::DESCRIPTION => 0,
        HOLZKATALOG_OPTIONS::LAT         => 1,
        HOLZKATALOG_OPTIONS::GER         => 1,
        'text_order' => ['description', 'lat', 'ger'],
    ]
);

$text_order = $holz_settings['text_order'];

if (is_string($text_order)) {
    $text_order = explode(',', $text_order);
}

if (!is_array($text_order)) {
    $text_order = ['description', 'lat', 'ger'];
}

// Felder vorbereiten
$fields = [
    'description' => [
        'enabled' => !empty($holz_settings[HOLZKATALOG_OPTIONS::DESCRIPTION]),
        'content' => $wood['description'] ?? '',
        'class'   => 'hk-wood-description',
    ],
    'lat' => [
        'enabled' => !empty($holz_settings[HOLZKATALOG_OPTIONS::LAT]),
        'content' => $wood['name_latin'] ?? '',
        'class'   => 'hk-wood-latin',
    ],
    'ger' => [
        'enabled' => !empty($holz_settings[HOLZKATALOG_OPTIONS::GER]),
        'content' => $wood['name_de'] ?? '',
        'class'   => 'hk-wood-german',
    ],
];

foreach ($text_order as $key) {
    if (
        !isset($fields[$key]) ||
        !$fields[$key]['enabled'] ||
        $fields[$key]['content'] === ''
    ) {
        continue;
    }
?>
    <div class="<?php echo esc_attr($fields[$key]['class']); ?>">
        <?php
        if ($key === 'description') {
            
            HOLZKATALOG_Longtext::render(wp_kses_post($fields[$key]['content']), [
                'height' => '10em',
            ]);
           // echo wp_kses_post($fields[$key]['content']);
        } else {
            echo esc_html($fields[$key]['content']);
        }
        ?>
    </div>
<?php
}
