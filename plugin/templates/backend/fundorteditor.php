<?php
if (!defined('ABSPATH')) {
    exit;
}
function render_geomap($zoom = 6, $admin = true, $lat = '', $lng = '')
    {
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
            [
                HOLZKATALOG_OPTIONS::PINGCOLOR    => '#4285F4',
                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik',
                HOLZKATALOG_OPTIONS::HEIGHT  => 200,
                HOLZKATALOG_OPTIONS::WIDTH  => 100,
                HOLZKATALOG_OPTIONS::RADIUS  => 0,
                HOLZKATALOG_OPTIONS::POSITION => 'left',
                HOLZKATALOG_OPTIONS::ALLOW_ZOOM => 1,
                HOLZKATALOG_OPTIONS::ALLOW_PAN => 1,


            ]
        );
        $options = [
            HOLZKATALOG_OPTIONS::ADMIN => $admin ? 1 : 0,
            HOLZKATALOG_OPTIONS::PINGCOLOR    => $settings[HOLZKATALOG_OPTIONS::PINGCOLOR],
            HOLZKATALOG_OPTIONS::TILE_PROVIDER => $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER],
            HOLZKATALOG_OPTIONS::ZOOM  => $zoom,
            HOLZKATALOG_OPTIONS::HEIGHT  => (int) $settings[HOLZKATALOG_OPTIONS::HEIGHT],
            HOLZKATALOG_OPTIONS::WIDTH  => $settings[HOLZKATALOG_OPTIONS::WIDTH],
            HOLZKATALOG_OPTIONS::RADIUS => (int) $settings[HOLZKATALOG_OPTIONS::RADIUS],
            HOLZKATALOG_OPTIONS::POSITION  => $settings[HOLZKATALOG_OPTIONS::POSITION],
            HOLZKATALOG_OPTIONS::ALLOW_PAN  => $settings[HOLZKATALOG_OPTIONS::ALLOW_PAN],
            HOLZKATALOG_OPTIONS::ALLOW_ZOOM  => $settings[HOLZKATALOG_OPTIONS::ALLOW_ZOOM]
        ];
        $json = esc_attr(wp_json_encode($options));

        return '
        <div class="hk-origin-map-wrapper" id="hk-origin-map-wrapper">
            <div
                id="hk-origin-map"
                class="hk-origin-map"
                data-geo="' . esc_attr($lat . ',' . $lng) . '"
                data-options="' . $json . '"
            ></div>
        </div>
    ';
    }       
?>

<div class="wrap">
    <h1>
        Holzfundorte – Bearbeitung
    </h1>
</div>    

<?php
echo render_geomap();

