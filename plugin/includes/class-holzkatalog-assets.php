<?php

if (!defined('ABSPATH')) {
    exit;
}
class HOLZKATALOG_Assets
{
    public static function init()
    {
        add_action(
            'admin_enqueue_scripts',
            [__CLASS__, 'enqueue_admin']
        );
        add_action(
            'wp_enqueue_scripts',
            [__CLASS__, 'enqueue_frontend']
        );
    }

    /**
     * Leaflet, D3 und PingLayer zentral laden.
     */
    private static function enqueue_leaflet()
    {
        // Leaflet CSS
        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::LEAFLET,
            [],
            HOLZKATALOG_VERSION,
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::COLORPICKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::COLORPICKER,
            [],
            HOLZKATALOG_VERSION,
            true
        );
        // Leaflet ZIP
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::ZIP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ZIP,
            [],
            HOLZKATALOG_VERSION,
            true
        );
        // Leaflet Turf
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::TURF,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::TURF,
            [],
            HOLZKATALOG_VERSION,
            true
        );
        // leaflet
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET,
            [],
            HOLZKATALOG_VERSION,
            true
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAPMASKE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAPMASKE,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::ZIP,
                HOLZKATALOG_SCRIPT_HANDLES::TURF,
            ],
            HOLZKATALOG_VERSION,
            true
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MULTIIMAGEMARKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MULTIIMAGEMARKER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::D3,
                
            ],
            HOLZKATALOG_VERSION,
            true
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAPPINGLAYER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAPPINGLAYER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::ZIP,
                HOLZKATALOG_SCRIPT_HANDLES::TURF,
            ],
            HOLZKATALOG_VERSION,
            true
        );
        // D3 v5
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::D3,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::D3V5,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        // PingLayer
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::PINGLAYER,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET, HOLZKATALOG_SCRIPT_HANDLES::D3],
            HOLZKATALOG_VERSION,
            true
        );

        // Tile Provider
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );

       

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::GEOSETTINGS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_GEOSETTINGS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET, HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS],

            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::GEOSETTINGS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS,
            [],
            HOLZKATALOG_VERSION
        );
    }

    /**
     * Backend.
     */
    public static function enqueue_admin(string $hook)
    {
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::COLORPICKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::COLORPICKER,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::FRONTEND_HOLZARTEN,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::FRONTEND_HOLZARTEN,
            [],
            HOLZKATALOG_VERSION
        );

        $is_product_editor =
            in_array($hook, ['post.php', 'post-new.php'], true)
            && get_post_type() === 'product';

        if (!$is_product_editor) {
            return;
        }

        self::enqueue_leaflet();
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAPPINGLAYER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAPPINGLAYER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET
            ],
            HOLZKATALOG_VERSION,
            true
        );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAPMASKE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAPMASKE,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET
            ],
            HOLZKATALOG_VERSION,
            true
        );
        error_log(HOLZKATALOG_JS::MAPPINGLAYER. ' eingebunden' );
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            ],
            HOLZKATALOG_VERSION,
            true
        );
        error_log(HOLZKATALOG_JS::HK_ORIGIN_MAP. ' eingebunden' );
    }

    /**
     * Frontend.
     */
    public static function enqueue_frontend()
    {
        // Katalog-CSS auf allen Frontend-Seiten
        wp_enqueue_style(
            'holzkat-frontend-holzarten',
            HOLZKATALOG_PLUGIN_URL . 'assets/css/frontend-holzarten.css',
            [],
            HOLZKATALOG_VERSION
        );
        // Leaflet nur auf Produktseiten

        self::enqueue_leaflet();
    }
}
