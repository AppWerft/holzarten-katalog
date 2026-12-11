
<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Widget zur Darstellung aller Holzfundorte.
 * Die Daten kommen aus den Plugin-Options.
 */
class HOLZKATALOG_Fundortekarte
{
    public static function render($height = '300px')
    {
        self::enqueue_assets();

        echo '<div class="hk-fundortekarte" style="height:' . esc_attr($height) . '">';
        echo 'Fundortkarte';
        echo '</div>';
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
            '1.9.4',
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
    }
}
