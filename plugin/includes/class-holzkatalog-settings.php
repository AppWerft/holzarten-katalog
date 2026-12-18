<?php

class HOLZKATALOG_Settings
{
    public static function init()
    {
        add_action('admin_menu', [self::class, 'add_menu']);
        add_action('admin_init', [self::class, 'register_settings']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_scripts']);
        add_action('wp_ajax_hk_preview_katalog', [self::class, 'ajax_preview_katalog']);
        add_action('admin_init', [self::class, 'save_fundort']);
        add_action('admin_post_hk_delete_item', [self::class, 'delete_fundort']);
        add_action(
            'wp_ajax_hk_save_multiimage_settings',
            [self::class, 'save_multiimage_settings']
        );
    }

    public static function add_menu()
    {
        // Einstellungen Holzfundorte
        add_submenu_page(
            'holzarten-katalog',             // Slug der übergeordneten Admin-Menüseite, unter der das Untermenü erscheint.
            'Holzfundorteanzeige',                   // Seitentitel: Wird im Browser bzw. als Titel der Admin-Seite verwendet.
            'Holzfundorteanzeige',                   // Menütext: Bezeichnung des Untermenüpunkts in der WordPress-Administration.
            'manage_options',                 // Erforderliche Berechtigung: Nur Benutzer mit dieser Fähigkeit dürfen die Seite aufrufen (standardmäßig Administratoren).
            'hk_settings_fundortanzeige',           // Eindeutiger Slug der Untermenüseite, über den WordPress sie intern identifiziert.
            [self::class, 'render_fundortanzeige'],  // Callback: Statische Methode render_fundorte() dieser Klasse, die den Seiteninhalt ausgibt.
            HOLZKATALOG_SUBMENU::HOLZFUNDORTE_ANZEIGE
        );
        add_submenu_page(
            'holzarten-katalog',
            'Fundortliste',
            'Fundortliste',
            'manage_options',
            'hk_settings_fundorte',
            [self::class, 'render_fundortliste'],
            HOLZKATALOG_SUBMENU::HOLZFUNDORTE_LISTE
        );
        // Einstellungen Holzarten
        add_submenu_page(
            'holzarten-katalog',
            'Holzartenanzeige',
            'Holzartenanzeige',
            'manage_options',
            'hk_settings_holzarten',
            [self::class, 'render_holzarten'],
            HOLZKATALOG_SUBMENU::HOLZARTEN_ANZEIGE
        );
        add_submenu_page(
            'holzarten-katalog',
            'Holzlistendarstellung',
            'Holzlistendarstellung',
            'manage_options',
            'hk_settings_katalog',
            [self::class, 'render_katalog'],
            HOLZKATALOG_SUBMENU::HOLZLISTEN_ANZEIGE
        );
        add_submenu_page(
            'holzarten-katalog',
            'Ähnliche Produkte',
            'Ähnliche Produkte',
            'manage_options',
            'hk_related',
            [self::class, 'render_related'],
            HOLZKATALOG_SUBMENU::ÄHNLICHEPRODUKTE
        );
        // Automatischen ersten Menüpunkt umbenennen
        global $submenu;
        if (isset($submenu['holzarten-katalog'][0])) {
            $submenu['holzarten-katalog'][0][0] = 'Holzartenliste';
        }
    }


    public static function enqueue_scripts($hook)
    {
        if ($hook === HOLZKATALOG_HOOKS::HOLZARTENKATALOG_RELATED) {
            wp_enqueue_style(
                HOLZKATALOG_STYLE_HANDLES::SETTING,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS,
                [],
                HOLZKATALOG_VERSION
            );
            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::RELATED,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_Js::RELATED,
                [],
                HOLZKATALOG_VERSION
            );
        }
        // Holzlistendarstellung
        if ($hook === HOLZKATALOG_HOOKS::HOLZARTENKATALOG_PAGE_HK_SETTING_KATALOG) {
            wp_enqueue_style(
                HOLZKATALOG_STYLE_HANDLES::FRONTEND_KATALOG,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::FRONTEND_KATALOG,
                [],
                HOLZKATALOG_VERSION
            );

            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::HOLZARTEN,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_HOLZARTEN_KATALOG,
                [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
                HOLZKATALOG_VERSION,
                true
            );
            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::ADMIN,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HOLZKATLOG_ADMIN_JS,
                [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
                HOLZKATALOG_VERSION,
                true
            );
        }

        // Holzarteneinstellungen (Menü: Holzarten)
        if ($hook === HOLZKATALOG_HOOKS::HOLZARTENKATALOG_PAGE_HK_SETTINGS_HOLZARTEN) {
            $js_file = HOLZKATALOG_PLUGIN_DIR
                . HOLZKATALOG_JS::ADMIN_HOLZARTEN_SETTINGS;
            $css_file = HOLZKATALOG_PLUGIN_DIR
                . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS;

            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::HOLZARTEN_SETTINGS,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_HOLZARTEN_SETTINGS,
                [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
                file_exists($js_file)
                    ? filemtime($js_file)
                    : HOLZKATALOG_VERSION,
                true
            );
            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::HOLZARTEN,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_HOLZARTEN_KATALOG,
                [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
                file_exists($js_file)
                    ? filemtime($js_file)
                    : HOLZKATALOG_VERSION,
                true
            );

            wp_enqueue_style(
                HOLZKATALOG_STYLE_HANDLES::SETTING,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS,
                [],
                HOLZKATALOG_VERSION
            );
        }

        // Holzfundorteinstellungen
        if ($hook === HOLZKATALOG_HOOKS::HOLZARTENKATALOG_PAGE_HK_SETTINGS_FUNDORTANZEIGE) {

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

            $js_file = HOLZKATALOG_PLUGIN_DIR
                . HOLZKATALOG_JS::ADMIN_GEOSETTINGS;

            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::GEOSETTINGS,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_GEOSETTINGS,
                [HOLZKATALOG_SCRIPT_HANDLES::LEAFLET, HOLZKATALOG_SCRIPT_HANDLES::LEAFLET_PROVIDERS],
                file_exists($js_file)
                    ? filemtime($js_file)
                    : HOLZKATALOG_VERSION,
                true
            );

            $css_file = HOLZKATALOG_PLUGIN_DIR
                . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS;

            wp_enqueue_style(
                HOLZKATALOG_STYLE_HANDLES::GEOSETTINGS,
                HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::ADMIN_HOLZARTEN_SETTINGS,
                [],
                file_exists($css_file)
                    ? filemtime($css_file)
                    : HOLZKATALOG_VERSION
            );
        }
    }
    public static function delete_fundort()
    {
        // Berechtigung prüfen
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        // ID aus URL lesen
        $id = isset($_GET['id'])
            ? sanitize_text_field(wp_unslash($_GET['id']))
            : '';

        if (!$id) {
            wp_die('Keine Fundort-ID angegeben.');
        }

        // Nonce prüfen
        check_admin_referer('holzkatalog_delete_item_' . $id);

        // Prüfen, ob noch Produkte zugeordnet sind
        /*$products = wc_get_products([
            'limit'     => 1,
            'return'    => 'ids',
            'meta_key'  => '_hk_fundort_id',
            'meta_value' => $id,
            'status'    => array_keys(wc_get_product_statuses()),
        ]);

        if (!empty($products)) {
            wp_die('Dieser Fundort kann nicht gelöscht werden, da ihm noch Produkte zugeordnet sind.');
        }
*/
        // Fundort löschen
        HOLZKATALOG_Fundorte::delete($id);

        // Zurück zur Fundortliste
        wp_safe_redirect(
            admin_url('admin.php?page=hk_settings_fundorte&deleted=1')
        );
        exit;
    }

    public static function render_geomap($zoom = 6, $admin = true, $lat = '', $lng = '')
    {
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []),
            [
                HOLZKATALOG_OPTIONS::PINGCOLOR    => '#4285F4',
                HOLZKATALOG_OPTIONS::MASKENFARBE => '#eeeeeeff',

                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik',
                HOLZKATALOG_OPTIONS::HEIGHT  => 200,
                HOLZKATALOG_OPTIONS::WIDTH  => 100,
                HOLZKATALOG_OPTIONS::RADIUS  => 0,
                HOLZKATALOG_OPTIONS::POSITION => 'left',
                HOLZKATALOG_OPTIONS::ALLOW_ZOOM => 1,
                HOLZKATALOG_OPTIONS::ALLOW_PAN => 1,
                HOLZKATALOG_OPTIONS::ONLYAREA => 1,
                HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT => 1,
                HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT => 1,
                HOLZKATALOG_OPTIONS::ANZEIGEKARTE => 1,

            ]
        );
        $options = [
            HOLZKATALOG_OPTIONS::ADMIN => $admin ? 1 : 0,
            HOLZKATALOG_OPTIONS::PINGCOLOR    => $settings[HOLZKATALOG_OPTIONS::PINGCOLOR],
            HOLZKATALOG_OPTIONS::MASKENFARBE  => $settings[HOLZKATALOG_OPTIONS::MASKENFARBE],

            HOLZKATALOG_OPTIONS::TILE_PROVIDER => $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER],
            HOLZKATALOG_OPTIONS::ZOOM  => $zoom,
            HOLZKATALOG_OPTIONS::HEIGHT  => (int) $settings[HOLZKATALOG_OPTIONS::HEIGHT],
            HOLZKATALOG_OPTIONS::WIDTH  => $settings[HOLZKATALOG_OPTIONS::WIDTH],
            HOLZKATALOG_OPTIONS::RADIUS => (int) $settings[HOLZKATALOG_OPTIONS::RADIUS],
            HOLZKATALOG_OPTIONS::POSITION  => $settings[HOLZKATALOG_OPTIONS::POSITION],
            HOLZKATALOG_OPTIONS::ALLOW_PAN  => $settings[HOLZKATALOG_OPTIONS::ALLOW_PAN],
            HOLZKATALOG_OPTIONS::ONLYAREA  => $settings[HOLZKATALOG_OPTIONS::ONLYAREA],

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



    /**Rendert Liste oder Editor der Fundorte */
    public static function render_fundortliste()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        $edit_id = isset($_GET['edit'])
            ? sanitize_text_field(wp_unslash($_GET['edit']))
            : '';

        $item = $edit_id
            ? HOLZKATALOG_Fundorte::get($edit_id)
            : null;

        $items = HOLZKATALOG_Fundorte::get_all();

        if ($item || isset($_GET['new'])) {
            $template = HOLZKATALOG_PLUGIN_DIR
                . 'templates/backend/fundorteditor.php';
        } else {
            $template = HOLZKATALOG_PLUGIN_DIR
                . 'templates/backend/fundortliste.php';
        }

        if (file_exists($template)) {
            include $template;
        }
    }

    public static function save_fundort()
    {
        if (
            ($_POST['hk_action'] ?? '') !== 'hk_save_fundort'
        ) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer('hk_save_fundort', 'hk_fundort_nonce');

        $item = [
            'id'          => isset($_POST['hk_fundort_id'])
                ? sanitize_text_field(wp_unslash($_POST['hk_fundort_id']))
                : '',
            'name'        => isset($_POST['hk_fundortname'])
                ? sanitize_text_field(wp_unslash($_POST['hk_fundortname']))
                : '',
            'description' => isset($_POST['hk_fundortbeschreibung'])
                ? sanitize_textarea_field(wp_unslash($_POST['hk_fundortbeschreibung']))
                : '',
            'lat'         => isset($_POST['hk_origin_lat'])
                ? wp_unslash($_POST['hk_origin_lat'])
                : '',
            'lng'         => isset($_POST['hk_origin_lng'])
                ? wp_unslash($_POST['hk_origin_lng'])
                : '',
            'zoom'        => isset($_POST['hk_origin_zoom'])
                ? wp_unslash($_POST['hk_origin_zoom'])
                : 13,
        ];

        $id = HOLZKATALOG_Fundorte::save($item);

        if (!$id) {
            wp_die('Der Fundort konnte nicht gespeichert werden.');
        }

        wp_safe_redirect(
            admin_url('admin.php?page=hk_settings_fundorte&saved=1')
        );
        exit;
    }

    public static function render_holzarten()
    {
        $template = HOLZKATALOG_PLUGIN_DIR . 'templates/backend/holzarten.php';
        if (file_exists($template)) {
            include $template;
        } else error_log($template . ' nicht gefunden');
    }

    public static function sanitize_katalog($input)
    {
        return [
            'sortierung' => in_array(
                $input[HOLZKATALOG_OPTIONS::SORTIERUNG] ?? '',
                ['name', 'latin'],
                true
            ) ? $input[HOLZKATALOG_OPTIONS::SORTIERUNG] : 'name',

            'bilder' => !empty($input[HOLZKATALOG_OPTIONS::BILDER]) ? 1 : 0,
            'card' => !empty($input[HOLZKATALOG_OPTIONS::CARD]) ? 1 : 0,
            'nurprodukte' => !empty($input[HOLZKATALOG_OPTIONS::NURPRODUKTE]) ? 1 : 0,
            'spalten' => max(1, min(6, absint($input[HOLZKATALOG_OPTIONS::SPALTEN] ?? 3))),

        ];
    }

    public static function ajax_preview_katalog()
    {
        check_ajax_referer('hk_katalog_preview', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(-1, 403);
        }

        $input = [];
        if (
            isset($_POST['hk_katalog_settings'])
            && is_array($_POST['hk_katalog_settings'])
        ) {
            $input = map_deep(
                wp_unslash($_POST['hk_katalog_settings']),
                'sanitize_text_field'
            );
        }

        $settings = self::sanitize_katalog($input);


        wp_send_json_success([
            'html' => HOLZKATALOG_Frontend::render_catalog($settings)
        ]);
    }

    public static function sanitize_holzarten($input)
    {


        return [
            'size' => max(
                10,
                min(500, absint($input[HOLZKATALOG_OPTIONS::SIZE] ?? 100))
            ),

            'round' => !empty($input[HOLZKATALOG_OPTIONS::ROUND]) ? 1 : 0,
            'lupe' => !empty($input[HOLZKATALOG_OPTIONS::LUPE]) ? 1 : 0,
            'description' => !empty($input[HOLZKATALOG_OPTIONS::DESCRIPTION]) ? 1 : 0,
            'lat' => !empty($input[HOLZKATALOG_OPTIONS::LAT]) ? 1 : 0,
            'ger' => !empty($input[HOLZKATALOG_OPTIONS::GER]) ? 1 : 0,
            'text_order' => array_values(array_intersect(
                array_map(
                    'sanitize_key',
                    explode(',', $input['text_order'] ?? '')
                ),
                ['description', 'lat', 'ger']
            )),
        ];
    }

    public static function register_settings()
    {
        register_setting(
            HOLZKATALOG_SETTINGSGROUP::FUNDORTE,
            HOLZKATALOG_OPTIONS::MAP_SETTINGS,
            [
                'sanitize_callback' => [self::class, 'sanitize_map']
            ]
        );

        register_setting(
            HOLZKATALOG_SETTINGSGROUP::HOLZARTEN,
            HOLZKATALOG_OPTIONS::HOLZARTEN_SETTINGS,
            [
                'sanitize_callback' => [self::class, 'sanitize_holzarten']
            ]
        );

        register_setting(
            HOLZKATALOG_SETTINGSGROUP::KATALOG,
            HOLZKATALOG_OPTIONS::KATALOG_SETTINGS,
            [
                'sanitize_callback' => [self::class, 'sanitize_katalog']
            ]
        );
        register_setting(
            HOLZKATALOG_SETTINGSGROUP::RELATED,
            HOLZKATALOG_OPTIONS::RELATED_SETTINGS,
            [
                'sanitize_callback' => [self::class, 'sanitize_related'],
            ]
        );
    }

    public static function sanitize_related($input)
    {
        $output = [];
        foreach (['origin', 'wood'] as $type) {
            $section = $input[$type] ?? [];
            $output[$type] = [
                'headline'   => sanitize_text_field(
                    $section['headline'] ?? ''
                ),
                'name'       => isset($section['name']) ? 1 : 0,
                'image'      => isset($section['image']) ? 1 : 0,
                'image_size' => absint($section['image_size'] ?? 100),
            ];

            // Bildgröße begrenzen
            $output[$type]['image_size'] = min(
                320,
                max(32, $output[$type]['image_size'])
            );
        }
        $output['common'] = [
            'cols' => min(6, max(1, absint($input['common']['cols'] ?? 3))),
            'card' => isset($input['common']['card']) ? 1 : 0,
            'radius' => min(10, absint($input['common']['radius'] ?? 0)),
        ];
        return $output;
    }

    public static function render_related()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $settings = get_option(
            HOLZKATALOG_OPTIONS::RELATED_SETTINGS,
            []
        );

?>
        <div class="wrap">
            <?php
            HOLZKATALOG_Adminheader::render(
                'Ähnliche Produkte (gleiches Holz oder Fundort)',
                'Anzeige auf Produktdetailseiten'
            );
            ?>

            <form method="post" action="options.php">
                <?php
                settings_fields('hk_related_group');
                include HOLZKATALOG_PLUGIN_DIR . 'templates/backend/related-products.php';
                ?>

            </form>
        </div>
<?php
    }

    public static function render_katalog()
    {
        $settings = wp_parse_args(
            get_option('hk_katalog_settings', []),
            [
                'sortierung' => 'name',
                'bilder'     => 1,
                'nurprodukte' => 0,
                'spalten'    => 3

            ]
        );
        $template = HOLZKATALOG_PLUGIN_DIR . 'templates/backend/holzartenkatalog.php';
        if (file_exists($template)) {
            include $template;
        }
    }

    public static function render_fundortanzeige()
    {
        $settings = array_replace_recursive(
            [
                'height'        => 200,
                'width'         => 100,
                'radius'        => 0,
                'multiimage'    => [
                    'fillColor'     => '#ffffff',
                    'fillOpacity'   => 0.8,
                    'strokeColor'   => '#ffffff',
                    'strokeOpacity' => 1,
                    'ringSize'      => 60,
                ],
                HOLZKATALOG_OPTIONS::POSITION => 'center',
                HOLZKATALOG_OPTIONS::PRIORITY      => 35,
                HOLZKATALOG_OPTIONS::TILE_PROVIDER => 'OpenStreetMap.Mapnik',
                'pingcolor'     => '#4285F4',
            ],
            get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, [])
        );
        $providers = self::get_map_providers();
        $selected  = $settings[HOLZKATALOG_OPTIONS::TILE_PROVIDER];
        $template =  HOLZKATALOG_PLUGIN_DIR . 'templates/backend/fundortanzeige.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    public static function activate()
    {
        if (get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS) === false) {
            add_option(
                HOLZKATALOG_OPTIONS::MAP_SETTINGS,
                self::sanitize_map([])
            );
        }
    }
    public static function save_multiimage_settings()
    {
        check_ajax_referer('hk_marker_settings', 'nonce');
        if (!current_user_can('manage_woocommerce')) {
            error_log('MULTIIMAGE: Keine Berechtigung');
            wp_send_json_error('Keine Berechtigung.', 403);
        }
        $settings = isset($_POST['settings'])
            ? json_decode(wp_unslash($_POST['settings']), true)
            : null;

        if (!is_array($settings)) {
            wp_send_json_error('Ungültige Einstellungen.');
        }

        // Nur erlaubte Werte übernehmen
        $multi = $settings['multiimage'] ?? [];
        $blind = $settings['nichtfundort'] ?? [];

        $multiimage = [
            'fillColor'     => sanitize_hex_color($multi['fillColor'] ?? ''),
            'fillOpacity'   => max(0, min(1, (float) ($multi['fillOpacity'] ?? 0.8))),
            'strokeColor'   => sanitize_hex_color($multi['strokeColor'] ?? ''),
            'strokeOpacity' => max(0, min(1, (float) ($multi['strokeOpacity'] ?? 1))),
            'ringSize'      => max(50, min(200, (int) ($multi['ringSize'] ?? 100))),
        ];

        $nichtfundort = [
            'fillColor' => sanitize_hex_color($blind['fillColor'] ?? ''),
            'opacity'   => max(0, min(1, (float) ($blind['opacity'] ?? 1))),
            'radius'    => max(5, min(50, (int) ($blind['radius'] ?? 10))),
            'weight'    => max(0, min(5, (int) ($blind['weight'] ?? 1))),
        ];

        if (
            !$multiimage['fillColor'] ||
            !$multiimage['strokeColor'] ||
            !$nichtfundort['fillColor']
        ) {
            wp_send_json_error('Ungültige Farbe.');
        }

        $map_settings = get_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, []);

        $map_settings['multiimage'] = $multiimage;
        $map_settings['nichtfundort'] = $nichtfundort;
        error_log(print_r($map_settings, true));
        update_option(HOLZKATALOG_OPTIONS::MAP_SETTINGS, $map_settings);

        wp_send_json_success($map_settings);
    }
    private static function get_map_providers(): array
    {
        return [
            'OpenTopoMap'          => 'OpenTopoMap – Gelände',
            'OpenStreetMap.Mapnik' => 'OpenStreetMap – Standard',
            'OpenStreetMap.DE'     => 'OpenStreetMap – Deutsch',
            'OpenStreetMap.HOT'    => 'OpenStreetMap – Humanitarian',
            'OpenStreetMap.France'    => 'OpenStreetMap – France',


            'Esri.WorldTopoMap'    => 'Esri – Topografisch',
            'Esri.WorldImagery'    => 'Esri – Satellit',
            'Esri.WorldStreetMap'  => 'Esri – Straßenkarte',
            'Stadia.AlidadeSatellite' => 'Stadia Alidade Satellite',
            'Stadia.AlidadeSmooth' => 'Stadia Alidade Smooth',
            'Stadia.AlidadeSmoothDark' => 'Stadia Alidade SmoothDark',
            'Stadia.StamenTonerDark' => 'Stadia Stamen TonerDark',
            'Stadia.StamenWatercolor' => 'Stadia Stamen Watercolor',
            'Stadia.StamenTerrain' => 'Stadia Stamen Terrain',
            'Stadia.StamenTerrainBackground' => 'Stadia Stamen TerrainBackground',
            'Thunderforest.Landscape' => 'Thunderforest Landscape'
        ];
    }




    public static function sanitize_map($input)
    {
        $input = is_array($input) ? $input : [];

        $providers = self::get_map_providers();

        // Kartenanbieter
        $provider = sanitize_text_field(
            $input[HOLZKATALOG_OPTIONS::TILE_PROVIDER] ?? ''
        );

        if (!array_key_exists($provider, $providers)) {
            $provider = 'OpenTopoMap    ';
        }

        // API-Key-Konfiguration
        $allowed_api_keys = [
            'key',
            'apikey',
            'apiKey',
            'accessToken',
            'subscriptionKey',
        ];

        $apikey_key = sanitize_text_field(
            $input[HOLZKATALOG_OPTIONS::APIKEY_KEY] ?? ''
        );

        $apikey_key = in_array($apikey_key, $allowed_api_keys, true)
            ? $apikey_key
            : '';

        $apikey = sanitize_text_field(
            trim($input[HOLZKATALOG_OPTIONS::APIKEY] ?? '')
        );

        if (!$apikey_key) {
            $apikey = '';
        }

        // Reihenfolge der Produktdetails
        $allowed_order = [
            'fundortbeschreibung',
            'karte',
            'holzbeschreibung',
        ];

        $raw_order = $input[HOLZKATALOG_OPTIONS::DETAIL_ORDER] ?? [];

        if (is_string($raw_order)) {
            $raw_order = explode(',', $raw_order);
        }

        if (!is_array($raw_order)) {
            $raw_order = [];
        }

        $detail_order = array_values(array_unique(array_filter(
            array_map('sanitize_key', $raw_order),
            fn($key) => in_array($key, $allowed_order, true)
        )));

        // Fehlende Einträge ergänzen
        foreach ($allowed_order as $key) {
            if (!in_array($key, $detail_order, true)) {
                $detail_order[] = $key;
            }
        }

        // MultiImageMarker-Einstellungen
        $multiimage = is_array($input['multiimage'] ?? null)
            ? $input['multiimage']
            : [];

        $multiimage_settings = [
            'fillColor' => sanitize_hex_color(
                $multiimage['fillColor'] ?? '#ffffff'
            ) ?: '#ffffff',

            'fillOpacity' => max(0, min(
                1,
                (float) ($multiimage['fillOpacity'] ?? 0.8)
            )),

            'strokeColor' => sanitize_hex_color(
                $multiimage['strokeColor'] ?? '#ffffff'
            ) ?: '#ffffff',

            'strokeOpacity' => max(0, min(
                1,
                (float) ($multiimage['strokeOpacity'] ?? 1)
            )),

            'ringSize' => max(50, min(
                200,
                absint($multiimage['ringSize'] ?? 60)
            )),
        ];

        return [
            HOLZKATALOG_OPTIONS::DETAIL_ORDER => $detail_order,

            HOLZKATALOG_OPTIONS::HEIGHT => max(
                100,
                min(800, absint($input[HOLZKATALOG_OPTIONS::HEIGHT] ?? 200))
            ),

            HOLZKATALOG_OPTIONS::WIDTH => max(
                20,
                min(100, absint($input[HOLZKATALOG_OPTIONS::WIDTH] ?? 100))
            ),

            HOLZKATALOG_OPTIONS::RADIUS => max(
                0,
                min(50, absint($input[HOLZKATALOG_OPTIONS::RADIUS] ?? 0))
            ),

            HOLZKATALOG_OPTIONS::READONLY =>
            !empty($input[HOLZKATALOG_OPTIONS::READONLY]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::POSITION => in_array(
                $input[HOLZKATALOG_OPTIONS::POSITION] ?? '',
                ['left', 'center', 'right'],
                true
            ) ? $input[HOLZKATALOG_OPTIONS::POSITION] : 'center',

            HOLZKATALOG_OPTIONS::PRIORITY => max(
                1,
                min(100, absint($input[HOLZKATALOG_OPTIONS::PRIORITY] ?? 35))
            ),

            HOLZKATALOG_OPTIONS::PINGCOLOR => sanitize_hex_color(
                $input[HOLZKATALOG_OPTIONS::PINGCOLOR] ?? '#4285F4'
            ) ?: '#4285F4',

            HOLZKATALOG_OPTIONS::MASKENFARBE => preg_match(
                '/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/',
                $input[HOLZKATALOG_OPTIONS::MASKENFARBE] ?? ''
            )
                ? $input[HOLZKATALOG_OPTIONS::MASKENFARBE]
                : '#ffffffaa',

            HOLZKATALOG_OPTIONS::TILE_PROVIDER => $provider,
            HOLZKATALOG_OPTIONS::APIKEY_KEY => $apikey_key,
            HOLZKATALOG_OPTIONS::APIKEY => $apikey,

            HOLZKATALOG_OPTIONS::ALLOW_ZOOM =>
            !empty($input[HOLZKATALOG_OPTIONS::ALLOW_ZOOM]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::ALLOW_PAN =>
            !empty($input[HOLZKATALOG_OPTIONS::ALLOW_PAN]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::ONLYAREA =>
            !empty($input[HOLZKATALOG_OPTIONS::ONLYAREA]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT =>
            !empty($input[HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT =>
            !empty($input[HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT]) ? 1 : 0,

            HOLZKATALOG_OPTIONS::ANZEIGEKARTE =>
            !empty($input[HOLZKATALOG_OPTIONS::ANZEIGEKARTE]) ? 1 : 0,

            'multiimage' => $multiimage_settings,
        ];
    }
}
