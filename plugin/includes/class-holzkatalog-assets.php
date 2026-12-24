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

        // Globale Konfiguration im Frontend und Backend ausgeben
        add_action(
            'wp_footer',
            [__CLASS__, 'render_global_config'],
            1
        );

        add_action(
            'admin_footer',
            [__CLASS__, 'render_global_config'],
            1
        );
    }

    /**
     * Globale JavaScript-Konfiguration ausgeben.
     */
    public static function render_global_config(): void
    {
        $config = [
            'assets' => [
                'pluginUrl' => HOLZKATALOG_PLUGIN_URL,
                'imageUrl'  => HOLZKATALOG_PLUGIN_URL . 'assets/images/',
            ],

            'ajax' => [
                'url'   => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('hk_nonce'),
            ],

            'player' => [
                'svgplaybutton' => get_option('hk_svgplaybutton'),
                'watermark'     => get_option('hk_watermark'),
            ],

            'map' => [
                'pingcolor'   => get_option('hk_pingcolor'),
                'maskenfarbe' => get_option('hk_maskenfarbe'),
            ],
        ];

        printf(
            '<div id="hk-global-config" data-config="%s"></div>',
            esc_attr(wp_json_encode($config))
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
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_CSS::LEAFLET,
            [],
            HOLZKATALOG_VERSION
        );

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::COLORPICKER,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::COLORPICKER,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        // Leaflet
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::LEAFLET,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        // D3 v5
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::D3,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::D3V5,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::GEOSETTINGS,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::ADMIN_GEOSETTINGS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::GEOSETTINGS,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS,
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
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::COLORPICKER,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::FRONTEND_HOLZARTEN,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_CSS::FRONTEND_HOLZARTEN,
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
    }

    /**
     * Frontend.
     */
    public static function enqueue_frontend()
    {
        // Katalog-CSS auf allen Frontend-Seiten
        wp_enqueue_style(
            'holzkat-frontend-holzarten',
            HOLZKATALOG_PLUGIN_PATH . 'assets/css/frontend-holzarten.css',
            [],
            HOLZKATALOG_VERSION
        );

        self::enqueue_leaflet();
    }
}