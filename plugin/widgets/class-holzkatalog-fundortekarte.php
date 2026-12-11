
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
    public static function render($height = '500px')
    {
        self::enqueue_assets();
        $fundorte = HOLZKATALOG_Fundorte::get_all();
        $mapsettings = get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []);
        echo '<div
                id="hk-fundortkarte"
                data-fundorte="' . esc_attr(wp_json_encode($fundorte)) . '"
                data-mapsettings="' . esc_attr(wp_json_encode($mapsettings)) . '"
                data-editUrl="' . esc_attr(admin_url('admin.php?page=hk_settings_fundorte')) . '"
                style="height:' . esc_attr($height) . '"
            >
            </div>';
        //    <style>.hk-tooltip-anchor {background: transparent;border: none;}</style>';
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
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::FUNDORTKARTE,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_FUNDORTKARTE,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::D3,
                HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER
            ],
            HOLZKATALOG_VERSION,
            true
        );
    }
}
