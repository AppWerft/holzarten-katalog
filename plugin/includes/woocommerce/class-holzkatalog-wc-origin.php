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

        // Frontend: Read-only-Karte
        add_action(
            HOLZKATALOG_HOOKS::WC_SINGLE_PRODUCT_SUMMARY,
            [$this, 'render_productdetails'],
            absint($settings[HOLZKATALOG_OPTIONS::PRIORITY] ?? 35)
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
        if (!isset($attributes[HOLZKATALOG_ATTRIBUTES::PA_HOLZART])) {
            return;
        }
        $attribute = $attributes[HOLZKATALOG_ATTRIBUTES::PA_HOLZART];
        if (!$attribute->is_taxonomy()) {
            return;
        }
        $options = $attribute->get_options();
        if (count($options) > 1) {
            $attribute->set_options(array_slice($options, 0, 1));
            $attributes[HOLZKATALOG_ATTRIBUTES::PA_HOLZART] = $attribute;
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
     * Fundortkarte auf der öffentlichen Produktseite anzeigen.
     */
    public function render_productdetails()
    {
        global $product;

        if (!($product instanceof WC_Product)) {
            return;
        }

        $settings = get_option(
            HOLZKATALOG_OPTIONS::MAP_SETTINGS,
            []
        );

        // --------------------------------------------------
        // Fundortbeschreibung und Karte
        // --------------------------------------------------

        $fundort_id = $product->get_meta('_hk_fundort_id');

        if ($fundort_id) {
            $fundort = HOLZKATALOG_Fundorte::get($fundort_id);

            if (is_array($fundort)) {

                // Fundortbeschreibung
                if (!empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT])) {
                    $description = $fundort['description'] ?? '';

                    if ($description !== '') {
                        echo '<div class="hk-fundort-description">';
                        echo wpautop(wp_kses_post($description));
                        echo '</div>';
                    }
                }

                // Fundortkarte
                if (!empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEKARTE])) {
                    $lat  = $fundort['lat'] ?? '';
                    $lng  = $fundort['lng'] ?? '';
                    $zoom = absint($fundort['zoom'] ?? 6);

                    if (
                        $lat !== '' &&
                        $lng !== '' &&
                        is_numeric($lat) &&
                        is_numeric($lng)
                    ) {
                        wp_enqueue_script(
                            HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
                            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::LEAFLET_PROVIDERS,
                            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
                            HOLZKATALOG_VERSION,
                            true
                        );

                        wp_enqueue_script(
                            HOLZKATALOG_SCRIPT_HANDLES::ORIGIN_MAP,
                            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
                            [
                                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
                            ],
                            HOLZKATALOG_VERSION,
                            true
                        );

                        echo wp_kses_post(
                            $this->render_geomap(
                                $zoom ?: 6,
                                false,
                                $lat,
                                $lng
                            )
                        );
                    }
                }
            }
        }

        // --------------------------------------------------
        // Holzartbeschreibung – unabhängig vom Fundort
        // --------------------------------------------------

        if (!empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT])) {

            $terms = get_the_terms(
                $product->get_id(),
                HOLZKATALOG_ATTRIBUTES::PA_HOLZART
            );

            $holzbeschreibung = '';

            if (!empty($terms) && !is_wp_error($terms)) {
                $holzbeschreibung = $terms[0]->description;
            }

            echo wp_kses_post($holzbeschreibung);
            $terms = wp_get_post_terms(
                $product->get_id(),
                HOLZKATALOG_ATTRIBUTES::PA_HOLZART
            );

            if (!is_wp_error($terms) && !empty($terms)) {
                $term_id = $terms[0]->term_id;
                $term_name = $terms[0]->name;
                $term_slug = $terms[0]->slug;

                echo '<pre>';
                print_r($terms[0]);
                echo '</pre>';
            }

            if ($holzart_id !== '') {
                $holzart = HOLZKATALOG_Catalog::get($holzart_id);

                if (is_array($holzart)) {
                    $description = $holzart['description'] ?? '';

                    if ($description !== '') {
                        echo '<div class="hk-holzart-description">';
                        echo wpautop(wp_kses_post($description));
                        echo '</div>';
                    }
                }
                print('<pre>$holzart kein array</pre>');
            }
            print('<pre>keine holzart_id</pre>');
        } else print('keine Holzbeschreibung');
    }


    public function enqueue_admin_scripts($hook)
    {

        error_log('Admin Hook: ' . $hook);
        if (
            $hook !== HOLZKATALOG_HOOKS::HOLZARTENKATALOG_PAGE_HK_SETTINGS_FUNDORTE ||
            (!isset($_GET['new']) && !isset($_GET['edit']))
        ) {
            return;
        }

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::ADMIN,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::HK_ADMIN,
            [],
            HOLZKATALOG_VERSION
        );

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
        // JS für Verwaltung der Fundorte, also mit Ortssuche
        // rendert in 
        error_log(' JS für Verwaltung der Fundorte, also mit Ortssuche');
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            ],
            HOLZKATALOG_VERSION,
            true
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
        $handle = HOLZKATALOG_SCRIPT_HANDLES::HK_ORIGIN_MAP;
        wp_enqueue_script(
            $handle,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS,
            ],
            HOLZKATALOG_VERSION,
            true
        );
    }

    public function render_geomap($zoom = 6, $admin = true, $lat = '', $lng = '')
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
    /**
     * Herkunftskoordinaten im Produkteditor anzeigen.
     */
    /**
     * Fundort im Produkteditor auswählen.
     */
    public function render_fields()
    {
        global $post;
        $product_id = $post ? $post->ID : get_the_ID();
        $selected_id = get_post_meta(
            $product_id,
            '_hk_fundort_id',
            true
        );
        $fundorte = HOLZKATALOG_Fundorte::get_all();
        $options = [
            '' => '— keine Fundortangabe —',
        ];
        foreach ($fundorte as $fundort) {
            if (empty($fundort['id'])) {
                continue;
            }
            $options[$fundort['id']] = $fundort['name'] ?? $fundort['id'];
        }

        echo '<div class="options_group">';

        woocommerce_wp_select([
            'id'          => '_hk_fundort_id',
            'label'       => 'Holzfundort',
            'description' => 'Wähle den Herkunftsort des Holzes aus.',
            'desc_tip'    => true,
            'options'     => $options,
            'value'       => $selected_id,
        ]);

        echo '</div>';
    }

    /**
     * Herkunftskoordinaten speichern.
     */
    /**
     * Ausgewählten Fundort speichern.
     */
    public function save_fields($product)
    {
        if (
            !isset($_POST['woocommerce_meta_nonce']) ||
            !check_admin_referer(
                'woocommerce_save_data',
                'woocommerce_meta_nonce'
            )
        ) {
            return;
        }

        $fundort_id = isset($_POST['_hk_fundort_id'])
            ? sanitize_text_field(
                wp_unslash($_POST['_hk_fundort_id'])
            )
            : '';

        if ($fundort_id !== '') {
            $fundort = HOLZKATALOG_Fundorte::get($fundort_id);

            if (is_array($fundort)) {
                $product->update_meta_data(
                    '_hk_fundort_id',
                    $fundort_id
                );
            } else {
                $product->delete_meta_data('_hk_fundort_id');
            }
        } else {
            $product->delete_meta_data('_hk_fundort_id');
        }

        // Alte produktbezogene Koordinaten entfernen.
        $product->delete_meta_data('_hk_origin_lat');
        $product->delete_meta_data('_hk_origin_lng');
        $product->delete_meta_data('_hk_origin_zoom');
    }
}
