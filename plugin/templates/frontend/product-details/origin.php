
<?php
if (!defined('ABSPATH')) {
    exit;
}

// Zugeordneten Fundort laden
$fundort_id = $product->get_meta('_hk_fundort_id');

$fundort = $fundort_id
    ? HOLZKATALOG_Fundorte::get($fundort_id)
    : null;

// Einstellungen laden
$settings = wp_parse_args(
    get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
    [
        HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT  => 1,
        HOLZKATALOG_OPTIONS::ANZEIGEKARTE    => 1,
        HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT => 1,
        HOLZKATALOG_OPTIONS::DETAIL_ORDER => [
            'fundortbeschreibung',
            'karte',
            'holzbeschreibung',
        ],
    ]
);

// Reihenfolge absichern
$allowed_order = [
    'fundortbeschreibung',
    'karte'
];

$detail_order = $settings[HOLZKATALOG_OPTIONS::DETAIL_ORDER];

if (is_string($detail_order)) {
    $detail_order = explode(',', $detail_order);
}

if (!is_array($detail_order)) {
    $detail_order = $allowed_order;
}

$detail_order = array_values(array_filter(
    $detail_order,
    fn($key) => in_array($key, $allowed_order, true)
));

foreach ($allowed_order as $key) {
    if (!in_array($key, $detail_order, true)) {
        $detail_order[] = $key;
    }
}

// Ausgabefunktionen
$renderers = [

    // Fundortbeschreibung
    'fundortbeschreibung' => function () use ($settings, $fundort) {

        if (
            empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT]) ||
            !is_array($fundort)
        ) {
            return;
        }

        $description = $fundort['description'] ?? '';

        if ($description !== '')
            HOLZKATALOG_Longtext::render($description, [
                'height' => '10em',
            ]);
    },

    // Karte
    'karte' => function () use ($settings, $fundort, $renderer) {

        if (
            empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEKARTE]) ||
            !is_array($fundort)
        ) {
            return;
        }

        $lat  = $fundort['lat'] ?? '';
        $lng  = $fundort['lng'] ?? '';
        $zoom = absint($fundort['zoom'] ?? 6);

        if (
            $lat === '' ||
            $lng === '' ||
            !is_numeric($lat) ||
            !is_numeric($lng)
        ) {
            return;
        }
        error_log('Start wp_enqueue_scripts in origin.php');
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );
        error_log(HOLZKATALOG_JS::MAPMASKE);
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAPMASKE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAPMASKE,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET
            ],
            HOLZKATALOG_VERSION,
            true
        );
        error_log(HOLZKATALOG_JS::MAPPINGLAYER . ' eingebunden');
        wp_enqueue_script_module(
            HOLZKATALOG_SCRIPT_HANDLES::HK_ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            ],
            HOLZKATALOG_VERSION,
           
        );
        
        error_log(HOLZKATALOG_JS::HK_ORIGIN_MAP . ' eingebunden');
        wp_enqueue_script_module(
            HOLZKATALOG_SCRIPT_HANDLES::HK_ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            ],
            HOLZKATALOG_VERSION
            
        );

        echo wp_kses_post(
            $renderer->render_geomap($zoom ?: 6, false, $lat, $lng)
        );
    },
];

// Unterbereiche in der konfigurierten Reihenfolge ausgeben
foreach ($detail_order as $key) {
    $renderers[$key]();
}
