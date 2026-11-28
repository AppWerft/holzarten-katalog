<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_WC_Origin
{
    private static $instance = null;
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    private function __construct()
    {
        add_action(
            HOLZKATALOG_HOOKS::WC_PRODUCT_OPTIONS_GENERAL_PRODUCT_DATA,
            [$this, 'render_fields']
        );
        add_action(
            HOLZKATALOG_HOOKS::WC_ADMIN_PROCESS_PRODUCT_OBJECT,
            [$this, 'save_fields']
        );

        $settings = wp_parse_args(
            get_option('hk_map_settings', []),
            ['priority' => 35]
        );

        /*add_action(
            'admin_enqueue_scripts',
            [$this, 'enqueue_geosuche_assets']
        );*/

        // Frontend: Read-only-Karte
        add_action(
            HOLZKATALOG_HOOKS::WC_SINGLE_PRODUCT_SUMMARY,
            [$this, 'render_map'],
            absint($settings[HOLZKATALOG_OPTIONS::PRIORITY])
        );
        add_action(
            HOLZKATALOG_HOOKS::WC_ADMIN_PROCESS_PRODUCT_OBJECT, // Hook
            [$this, 'limit_wood_attribute'],
            20
        );
        add_action(
            HOLZKATALOG_HOOKS::WP_ADMIN_ENQUEUE_SCRIPTS,
            [$this, 'enqueue_admin_scripts']
        );
    }

    public function limit_wood_attribute($product)
    {
        $attributes = $product->get_attributes();
        if (!isset($attributes['pa_holzart'])) {
            return;
        }
        $attribute = $attributes['pa_holzart'];
        if (!$attribute->is_taxonomy()) {
            return;
        }
        $options = $attribute->get_options();
        if (count($options) > 1) {
            $attribute->set_options(array_slice($options, 0, 1));
            $attributes['pa_holzart'] = $attribute;
            $product->set_attributes($attributes);
        }
    }

    public static function register_zoomlevel_attribute()
    {
        if (!function_exists('wc_create_attribute')) {
            return;
        }
        if (!wc_attribute_taxonomy_id_by_name('zoomlevel')) {
            $result = wc_create_attribute([
                'name'         => 'Zoomlevel',
                'slug'         => 'zoomlevel',
                'type'         => 'select',
                'order_by'     => 'menu_order',
                'has_archives' => false,
            ]);
            if (is_wp_error($result)) {
                return;
            }

            delete_transient('wc_attribute_taxonomies');
        }

        // WooCommerce muss die Taxonomie zunächst registrieren.
        if (!taxonomy_exists('pa_zoomlevel')) {
            return;
        }

        for ($zoom = 1; $zoom <= 19; $zoom++) {
            if (!term_exists((string) $zoom, 'pa_zoomlevel')) {
                wp_insert_term((string) $zoom, 'pa_zoomlevel');
            }
        }
    }
    public static function register_zoomlevel_terms()
    {
        if (!taxonomy_exists('pa_zoomlevel')) {
            return;
        }

        for ($zoom = 1; $zoom <= 19; $zoom++) {
            if (!term_exists((string) $zoom, 'pa_zoomlevel')) {
                wp_insert_term(
                    (string) $zoom,
                    'pa_zoomlevel'
                );
            }
        }
    }
    /**
     * Karte auf der ProduktAdminseite anzeigen.
     */
    /*
    public function render_map_picker()
    {
        error_log('>>>>>> render_map_picker');
        global $post;
        if (!$post || $post->post_type !== 'product') {
            error_log('kein Produkt-Post');
            return;
        }

        $product_id = $post->ID;
        $product = wc_get_product($product_id);

        // Koordinaten auslesen.
        $lat = get_post_meta($product_id, '_hk_origin_lat', true);
        $lng = get_post_meta($product_id, '_hk_origin_lng', true);
        $zoom = get_post_meta($product_id, '_hk_origin_zoom', true);
        $zoom = $zoom !== '' ? (int) $zoom : 6;
        if ($lat === '' || $lng === '') {
            $product->update_meta_data('_hk_origin_zoom', 6);
            return;
        }
        $zoom_terms = wc_get_product_terms(
            $product_id,
            'pa_zoomlevel',
            ['fields' => 'names']
        );
        $zoom = !empty($zoom_terms)
            ? absint($zoom_terms[0])
            : 6;
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::GEOPOSITION_MAP,
            plugins_url(HOLZKATALOG_JS::GEOPOSITION_MAP, HOLZKATALOG_PLUGIN_FILE),
            [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
            '1.0.0',
            true
        );
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
            [
                HOLZKATALOG_OPTIONS::HEIGHT => 200,
                HOLZKATALOG_OPTIONS::WIDTH => 100,
                HOLZKATALOG_OPTIONS::POSITION => 'center',
            ]
        );

        $margin = match ($settings[HOLZKATALOG_OPTIONS::POSITION]) {
            'left'  => '0 auto 0 0',
            'right' => '0 0 0 auto',
            default => '0 auto',
        };

        $html = sprintf(
            '<div 
                data-geo="%s"
                data-tile-provider="%s"
                class="geopositions_map"
                style="height:%dpx;width:%d%%;margin:%s">
            </div>',
            esc_attr($lat . ',' . $lng),
            $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER],

            absint($settings[HOLZKATALOG_OPTIONS::HEIGHT]),
            absint($settings[HOLZKATALOG_OPTIONS::WIDTH]),
            esc_attr($margin)
        );
        error_log($html);
        print($html);
    }*/
    /**
     * Read-only-Karte auf der Produktseite anzeigen.
     */
    public function render_map()
    {
        global $product;
        if ($product instanceof WC_Product) {
            error_log('Produkt-ID: ' . $product->get_id());
            error_log('Produktname: ' . $product->get_name());
        } else {
            error_log('Globales $product ist nicht gesetzt!');
        }
        if (!$product instanceof WC_Product) {
            return;
        }
        $product_id = $product->get_id();
        $lat = get_post_meta($product_id, '_hk_origin_lat', true);
        $lng = get_post_meta($product_id, '_hk_origin_lng', true);
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
            [
                HOLZKATALOG_OPTIONS::HEIGHT => 200,
                HOLZKATALOG_OPTIONS::WIDTH => 100,
                HOLZKATALOG_OPTIONS::POSITION => 'center',
                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik'
            ]
        );

        $margin = match ($settings[HOLZKATALOG_OPTIONS::POSITION]) {
            'left'  => '0 auto 0 0',
            'right' => '0 0 0 auto',
            default => '0 auto',
        };
        $lat = get_post_meta($product_id, '_hk_origin_lat', true);
        $lng = get_post_meta($product_id, '_hk_origin_lng', true);
        $zoom = get_post_meta($product_id, '_hk_origin_zoom', true);

        if ($lat === '' || $lng === '') {
            return;
        }
        // Providerliste laden:
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );
        // JavaScript für die Karte laden
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::GEOPOSITION_MAP,
            plugins_url(
                HOLZKATALOG_JS::GEOPOSITION_MAP,
                HOLZKATALOG_PLUGIN_FILE
            ),
            [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
            '1.0.0',
            true
        );

        $html = sprintf(
            '<div
                data-geo="%s"
                data-zoom="%d"
                data-tile-provider="%s"
                class="geopositions_map"
                style="height:%dpx;width:%d%%;margin:%s">
            </div>',
            esc_attr($lat . ',' . $lng),
            absint($zoom),
            esc_attr($settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER]),
            absint($settings[HOLZKATALOG_OPTIONS::HEIGHT]),
            absint($settings[HOLZKATALOG_OPTIONS::WIDTH]),
            esc_attr($margin)
        );
        echo $html;
        error_log($html);
    }
    public function enqueue_admin_scripts($hook)
    {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $screen = get_current_screen();

        if (!$screen || $screen->post_type !== 'product') {
            return;
        }

        // Allgemeines Admin-CSS
        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::ADMIN,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::HK_ADMIN,
            [],
            HOLZKATALOG_VERSION
        );

        // Leaflet CSS
        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::LEAFLET,
            [],
            '1.9.4'
        );

        // Leaflet JavaScript
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET,
            [],
            '1.9.4',
            true
        );

        // Leaflet Providers
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );

        // Origin Picker für die Produktherkunft
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_ORIGIN_PICKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::PRODUKT_GEOSETTINGS,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            ],
            HOLZKATALOG_VERSION,
            true
        );

        // Allgemeines Admin-JavaScript
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::ADMIN,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ADMIN,
            [
                HOLZKATALOG_SCRIPT_HANDLES::JQUERY,
                HOLZKATALOG_SCRIPT_HANDLES::WC_ENHANCED_SELECT,
            ],
            HOLZKATALOG_VERSION,
            true
        );
        error_log(
            'POSITION_PICKER: ' .
                (wp_script_is(
                    HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_ORIGIN_PICKER,
                    'enqueued'
                ) ? 'enqueued' : 'NOT enqueued')
        );
    }

    public function enqueue_geosuche_assets($hook)
    {
        error_log('enqueue_geosuche_assets');
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $screen = get_current_screen();

        if (!$screen || $screen->post_type !== 'product') {
            return;
        }

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::LEAFLET,
            [],
            '1.9.4'
        );

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET,
            [],
            '1.9.4',
            true
        );

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
            HOLZKATALOG_VERSION,
            true
        );
        $handle = HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_ORIGIN_PICKER;
        wp_enqueue_script(
            $handle,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::POSITION_PICKER,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            ],
            HOLZKATALOG_VERSION,
            true
        );
        $scripts = wp_scripts();

        error_log('Handle: ' . $handle);
        error_log('Registered: ' . (wp_script_is($handle, 'registered') ? 'YES' : 'NO'));
        error_log('Enqueued: ' . (wp_script_is($handle, 'enqueued') ? 'YES' : 'NO'));
        error_log('Source: ' . ($scripts->registered[$handle]->src ?? 'MISSING'));
        error_log('Dependencies: ' . print_r($scripts->registered[$handle]->deps ?? [], true));
    }
    public function render_geosuche($zoom = 6)
    {
        error_log('render_geosuche');
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
            [
                HOLZKATALOG_OPTIONS::PINGCOLOR    => '#4285F4',
                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik',
                HOLZKATALOG_OPTIONS::HEIGHT  => 200,
                HOLZKATALOG_OPTIONS::WIDTH  => 100,
                HOLZKATALOG_OPTIONS::RADIUS  => 0,
                HOLZKATALOG_OPTIONS::POSITION => 'left'
            ]
        );
        $options = [
            HOLZKATALOG_OPTIONS::PINGCOLOR    => $settings[HOLZKATALOG_OPTIONS::PINGCOLOR],
            HOLZKATALOG_OPTIONS::TILE_PROVIDER => $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER],
            HOLZKATALOG_OPTIONS::ZOOM  => $zoom,
            HOLZKATALOG_OPTIONS::HEIGHT  => (int) $settings[HOLZKATALOG_OPTIONS::HEIGHT],
            HOLZKATALOG_OPTIONS::WIDTH  => $settings[HOLZKATALOG_OPTIONS::WIDTH],
            HOLZKATALOG_OPTIONS::RADIUS => (int) $settings[HOLZKATALOG_OPTIONS::RADIUS],
            HOLZKATALOG_OPTIONS::POSITION  => $settings[HOLZKATALOG_OPTIONS::POSITION]
        ];
        $json = esc_attr(wp_json_encode($options));
        error_log($json);
        return '
        <div id="hk-origin-map-wrapper">
            <div
                id="hk-origin-map"
                data-options="' . $json . '"
            ></div>
        </div>
    ';
    }
    /**
     * Herkunftskoordinaten im Produkteditor anzeigen.
     */
    public function render_fields()
    {
        echo '<div class="options_group">';
        $product_id = get_the_ID();
        $lat  = get_post_meta($product_id, '_hk_origin_lat', true);
        $lng  = get_post_meta($product_id, '_hk_origin_lng', true);
        $zoom = get_post_meta($product_id, '_hk_origin_zoom', true);
        if ($zoom === '') {
            $zoom = 6;
        }

        $zoom = (int) $zoom;

        woocommerce_wp_hidden_input([
            'id'    => '_hk_origin_lat',
            'value' => $lat,
        ]);

        woocommerce_wp_hidden_input([
            'id'    => '_hk_origin_lng',
            'value' => $lng,
        ]);

        woocommerce_wp_hidden_input([
            'id'    => '_hk_origin_zoom',
            'value' => $zoom
        ]);

        echo '</div>';

        echo wp_kses_post($this->render_geosuche($zoom));

        echo '<div style="margin-bottom:20px; display:flex; align-items:center; gap:10px;">';

        echo '<button
                    onclick="window.location.reload()"
                    type="button"
                    class="button"
                    id="hk-settings-cancel">
                    Abbrechen
                </button>';

        submit_button(
            __('Aktualisieren', 'holzarten-katalog'),
            'primary',
            'save',
            false,
            ['id' => 'hk-save-product-bottom']
        );

        echo '</div>';
    }

    /**
     * Herkunftskoordinaten speichern.
     */
    public function save_fields($product)
    {
        $coordinates = [
            '_hk_origin_lat' => ['min' => -90, 'max' => 90],
            '_hk_origin_lng' => ['min' => -180, 'max' => 180],
            '_hk_origin_zoom' => ['min' => 3, 'max' => 16],

        ];

        // Nonce-Prüfung.
        if (
            !isset($_POST['woocommerce_meta_nonce']) ||
            !check_admin_referer(
                'woocommerce_save_data',
                'woocommerce_meta_nonce'
            )
        ) {
            return;
        }
        if (isset($_POST['_hk_origin_zoom'])) {
            $zoom = filter_var(
                wp_unslash($_POST['_hk_origin_zoom']),
                FILTER_VALIDATE_INT
            );
            if ($zoom !== false && $zoom >= 0 && $zoom <= 19) {
                $product->update_meta_data('_hk_origin_zoom', $zoom);
            }
        }
        foreach ($coordinates as $key => $range) {
            if (!isset($_POST[$key])) {
                continue;
            }
            $value = sanitize_text_field(wp_unslash($_POST[$key]));
            if ($value === '' || !is_numeric($value)) {
                $product->delete_meta_data($key);
                continue;
            }
            $value = (float) $value;
            if ($value >= $range['min'] && $value <= $range['max']) {
                $product->update_meta_data($key, $value);
            }
        }
    }
}
