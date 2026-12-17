<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Widget zur Darstellung aller Holzfundorte.
 * Die Daten kommen aus den Plugin-Options.
 */
class HOLZKATALOG_Fundortkarte
{
    public static function shortcode(array $atts): string
    {
        $atts = shortcode_atts([
            'height' => '500px',
        ], $atts, 'hk_fundortkarte');

        return self::render($atts['height']);
    }

    public static function render($height = '720px')
    {
        self::enqueue_assets();

        ob_start();

        $fundorte = HOLZKATALOG_Fundorte::get_all();
        $fundorte = self::getProductsByFundorte($fundorte);

        $editurl = '';

        if (is_admin() && function_exists('get_current_screen')) {
            $screen = get_current_screen();

            if (
                $screen &&
                $screen->id === 'holzartenkatalog_page_hk_settings_fundorte'
            ) {
                $editurl = admin_url('admin.php?page=hk_settings_fundorte');
            }
        }
        $mapsettings = get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []);
        error_log(print_r($mapsettings,true));
        echo '<div
                id="hk-fundortkarte"
                data-fundorte="' . esc_attr(wp_json_encode($fundorte)) . '"
                data-mapsettings="' . esc_attr(wp_json_encode($mapsettings)) . '"
                
                data-editurl="' . esc_attr($editurl) . '"
                data-urne="' . esc_url(plugins_url('assets/images/urne.webp', HOLZKATALOG_PLUGIN_FILE)) . '"
                style="height:' . esc_attr($height) . '"
            ></div>';
        if (is_admin()) {
            echo '<p>
            Diese Karte mit den Links zu den an den Fundorten gefertigten Urnen
            kann mittels des Shortcodes <code>[hk_fundortkarte]</code>
            überall im Shop eingefügt werden.
        </p>';
        }
        return ob_get_clean();
    }

    public static function getProductsByFundorte($fundorte)
    {
        // Produkte aus WooCommerce laden
        $produkte = wc_get_products([
            'status' => 'publish',
            'limit'  => -1,
            'return' => 'objects',
        ]);
        // Produkte nach Fundort-ID gruppieren
        $produkte_nach_fundort = [];
        foreach ($produkte as $produkt) {
            $fundort_id = $produkt->get_meta('_hk_fundort_id');
            if (!$fundort_id) {
                continue;
            }
            $produkte_nach_fundort[$fundort_id][] = [
                'id'   => $produkt->get_id(),
                'name' => $produkt->get_name(),
                'url'  => get_permalink($produkt->get_id()),
                'image' => wp_get_attachment_image_url(
                    $produkt->get_image_id(),
                    'woocommerce_thumbnail'
                ),
            ];
        }
        // Produkte den Fundorten zuordnen
        foreach ($fundorte as &$fundort) {
            $id = $fundort['id'];
            $fundort['products'] = $produkte_nach_fundort[$id] ?? [];
        }
        unset($fundort);
        return $fundorte;
    }


    private static function enqueue_assets()
    {
        // Leaflet CSS
        wp_enqueue_style(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::LEAFLET,
            [],
            '1.9.4'
        );
        wp_enqueue_style(
            HOLZKATALOG_SCRIPT_HANDLES::FUNDORTKARTE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::HK_FUNDORTKARTE,
            [],
            '1.9.4'
        );

        // D3
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::D3,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::D3V5,
            [],
            HOLZKATALOG_VERSION,
            true
        );


        // Leaflet
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET,
            [],
            HOLZKATALOG_VERSION,
            true
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );
        // PingLayer
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::PINGLAYER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::D3,
            ],
            HOLZKATALOG_VERSION,
            true
        );

        // MultiImageMarker
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MULTIIMAGEMARKER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::D3,
            ],
            HOLZKATALOG_VERSION,
            true
        );

        // MultiImageMarker Editor nur im Backend
        if (is_admin()) {
            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER_EDITOR,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MULTIIMAGEMARKER_EDITOR,
                [
                    HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                    HOLZKATALOG_SCRIPT_HANDLES::D3,
                    HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER,
                ],
                HOLZKATALOG_VERSION,
                true
            );
        }


        $dependencies = [
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_SCRIPT_HANDLES::D3,
            HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER,
        ];

        if (is_admin()) {
            $dependencies[] =
                HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER_EDITOR;
        }
        // Fundortkarte
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::FUNDORTKARTE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_FUNDORTKARTE,
            $dependencies,
            HOLZKATALOG_VERSION,
            true
        );

        if (is_admin()) {
            wp_localize_script(
                HOLZKATALOG_SCRIPT_HANDLES::FUNDORTKARTE,
                'hkMarkerSettings',
                [
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce'   => wp_create_nonce('hk_marker_settings'),
                ]
            );
        }
    }
}
