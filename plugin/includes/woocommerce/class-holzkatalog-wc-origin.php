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

    /*public static function register_zoomlevel_attribute()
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
    }*/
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


    public function render_productdetails()
    {
        global $product;

        if (!($product instanceof WC_Product)) {
            return;
        }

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

        // Zugeordneten Fundort laden
        $fundort_id = $product->get_meta('_hk_fundort_id');
        $fundort = $fundort_id
            ? HOLZKATALOG_Fundorte::get($fundort_id)
            : null;

        // Reihenfolge absichern
        $allowed_order = [
            'fundortbeschreibung',
            'karte',
            'holzbeschreibung',
        ];

        $detail_order = array_values(array_filter(
            $settings[HOLZKATALOG_OPTIONS::DETAIL_ORDER],
            fn($key) => in_array($key, $allowed_order, true)
        ));

        foreach ($allowed_order as $key) {
            if (!in_array($key, $detail_order, true)) {
                $detail_order[] = $key;
            }
        }
        /*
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

                if ($description !== '') {
                    echo '<div class="hk-fundort-description">';
                    echo wpautop(wp_kses_post($description));
                    echo '</div>';
                }
            },

            // Fundortkarte
            'karte' => function () use ($settings, $fundort) {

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
            },

            // Holzbeschreibung
            'holzbeschreibung' => function () use ($settings) {

                if (!empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT])) {
                    $this->render_holzbeschreibung($settings);
                }
            },
        ];

        // Ausgabe in der gespeicherten Reihenfolge
        foreach ($detail_order as $key) {
            $renderers[$key]();
        }*/
    }


    /**
     * Holzartbeschreibung auf der Produktseite anzeigen.
     */
    /**
     * Holzartbeschreibung aus dem JSON-Katalog anzeigen.
     */
    /* public function render_holzbeschreibung($settings)
    {
        global $product;

        if (!($product instanceof WC_Product)) {
            return;
        }

        $terms = get_the_terms(
            $product->get_id(),
            HOLZKATALOG_ATTRIBUTES::PA_HOLZART
        );

        if (empty($terms) || is_wp_error($terms)) {
            return;
        }

        $holzart_name = $terms[0]->name;

        // Holzart im JSON-Katalog anhand des deutschen Namens suchen.
        $holzarten = HOLZKATALOG_Catalog::get_all();

        foreach ($holzarten as $holzart) {

            if (
                trim($holzart['name_de'] ?? '') === trim($holzart_name)
            ) {
                $description = $holzart['description'] ?? '';

                if ($description !== '') {
                    echo '<div class="hk-holzart-description">';
                    echo wpautop(wp_kses_post($description));
                    echo '</div>';
                }

                return;
            }
        }
    }*/

    public function enqueue_admin_scripts($hook)
    {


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

        // D3V4
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::D3,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::D3V5,
            [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET],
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
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::ZIP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ZIP,
            [],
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
        error_log(HOLZKATALOG_JS::MAPPINGLAYER. ' eingebunden' );
        wp_enqueue_script_module(
            HOLZKATALOG_SCRIPT_HANDLES::ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [
                HOLZKATALOG_SCRIPT_HANDLES::LEAFLET,
                HOLZKATALOG_SCRIPT_HANDLES::HOLZCAT_PINGLAYER,
            ],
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
        // JS für Verwaltung der Fundorte, also mit Ortssuche
        // rendert in 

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
        if (
            !in_array($hook, ['post.php', 'post-new.php'], true) ||
            get_post_type() !== 'product'
        ) {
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

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::HK_ORIGIN_MAP,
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
                HOLZKATALOG_OPTIONS::MASKENFARBE    => '#ffffffaa',
                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik',
                HOLZKATALOG_OPTIONS::HEIGHT  => 200,
                HOLZKATALOG_OPTIONS::WIDTH  => 100,
                HOLZKATALOG_OPTIONS::RADIUS  => 0,
                HOLZKATALOG_OPTIONS::POSITION => 'left',
                HOLZKATALOG_OPTIONS::ALLOW_ZOOM => 1,
                HOLZKATALOG_OPTIONS::ALLOW_PAN => 1,
                HOLZKATALOG_OPTIONS::GEOJSON => HOLZKATALOG_JS::GEOJSONENDPOINTGEMEINDEN
            ]
        );
        $options = [
            HOLZKATALOG_OPTIONS::ADMIN => $admin ? 1 : 0,
            HOLZKATALOG_OPTIONS::PINGCOLOR    => $settings[HOLZKATALOG_OPTIONS::PINGCOLOR],
            HOLZKATALOG_OPTIONS::MASKENFARBE    =>  $settings[HOLZKATALOG_OPTIONS::MASKENFARBE],
            HOLZKATALOG_OPTIONS::TILE_PROVIDER => $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER],
            HOLZKATALOG_OPTIONS::ZOOM  => $zoom,
            HOLZKATALOG_OPTIONS::HEIGHT  => (int) $settings[HOLZKATALOG_OPTIONS::HEIGHT],
            HOLZKATALOG_OPTIONS::WIDTH  => $settings[HOLZKATALOG_OPTIONS::WIDTH],
            HOLZKATALOG_OPTIONS::RADIUS => (int) $settings[HOLZKATALOG_OPTIONS::RADIUS],
            HOLZKATALOG_OPTIONS::POSITION  => $settings[HOLZKATALOG_OPTIONS::POSITION],
            HOLZKATALOG_OPTIONS::ALLOW_PAN  => $settings[HOLZKATALOG_OPTIONS::ALLOW_PAN],
            HOLZKATALOG_OPTIONS::ALLOW_ZOOM  => $settings[HOLZKATALOG_OPTIONS::ALLOW_ZOOM],
            HOLZKATALOG_OPTIONS::GEOJSON => HOLZKATALOG_JS::GEOJSONENDPOINTGEMEINDEN
       
            ];
        $json = esc_attr(wp_json_encode($options));
        error_log('///////////////////////////////////');
        error_log($json);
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

        // Fundort speichern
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

        // Holzart als WooCommerce-Taxonomie speichern
        $holzart_id = isset($_POST['_hk_holzart_id'])
            ? absint(wp_unslash($_POST['_hk_holzart_id']))
            : 0;

        if ($holzart_id) {
            $term = get_term($holzart_id, 'pa_holzart');

            if ($term && !is_wp_error($term)) {
                $attribute = $product->get_attributes();

                if (!isset($attribute['pa_holzart'])) {
                    $attribute['pa_holzart'] = new WC_Product_Attribute();
                }

                $attribute['pa_holzart']->set_id(1);
                $attribute['pa_holzart']->set_name('pa_holzart');
                $attribute['pa_holzart']->set_options([$holzart_id]);
                $attribute['pa_holzart']->set_visible(true);

                $product->set_attributes($attribute);
            }
        } else {
            $attribute = $product->get_attributes();
            unset($attribute['pa_holzart']);
            $product->set_attributes($attribute);
        }
        // Alte produktbezogene Koordinaten entfernen
        $product->delete_meta_data('_hk_origin_lat');
        $product->delete_meta_data('_hk_origin_lng');
        $product->delete_meta_data('_hk_origin_zoom');
    }
}
