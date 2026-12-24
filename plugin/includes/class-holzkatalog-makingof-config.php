<?php

class HOLZKATALOG_MakingOf_Config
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
        //     add_action('admin_menu', [$this, 'add_menu']);

        add_action('admin_init', [$this, 'save_player_settings']);
        //   add_action('admin_post_hk_delete_making_of', [$this, 'handle_delete']);
        // Endpunkt für Playbuttongenerator:
        add_action(
            'wp_ajax_hk_widget_options',
            [$this, 'ajax_widget_options']
        );
    }



    public function add_menu() {}


    public function render()
    {


        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::COLORPICKER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::COLORPICKER,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        $player_settings = self::get_player_settings();

        // Gemeinsame Konfiguration
        $player_config = [
            'logoUrl'        => HOLZKATALOG_PLUGIN_PATH . 'assets/images/',
            'videoUrl'       => '',
            'posterUrl'      => '',
            'provider'       => 'self',
            'svgplaybutton'  => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
            'showPlayButton' => true,
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hk_widget_options'),
            'watermark' => HOLZKATALOG_OPTIONS::WATERMARKSETTINGS
        ];

        $edit_id = sanitize_text_field(
            wp_unslash($_GET['edit'] ?? '')
        );

        $is_new = ($_GET['action'] ?? '') === 'new';

        $player_module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER;

        $watermark_module_id = HOLZKATALOG_SCRIPT_HANDLES::WATERMARK_EDITOR;
        wp_enqueue_script_module(
            $watermark_module_id,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::WATERMARK_EDITOR,
            [],
            HOLZKATALOG_VERSION
        );


        wp_enqueue_script_module(
            $player_module_id,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
            [],
            HOLZKATALOG_VERSION
        );

        add_filter(
            'script_module_data_' . $player_module_id,
            static function (array $data) use ($player_config): array {
                error_log('MakingOf Modul-Datenfilter ausgeführt');

                return array_merge($data, $player_config);
            }
        );
        $editor_module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_EDITOR;
        wp_enqueue_script_module(
            $editor_module_id,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_EDITOR,
            [],
            HOLZKATALOG_VERSION
        );

        add_filter(
            'script_module_data_' . $editor_module_id,
            static function (array $data) use ($player_config): array {
                error_log('MakingOf Modul-Datenfilter ausgeführt');

                return array_merge($data, $player_config);
            }
        );




        include HOLZKATALOG_PLUGIN_DIR .
            'templates/backend/playbuttoneditor.php';
    }

    public function ajax_widget_options()
    {
        check_ajax_referer('hk_widget_options', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Keine Berechtigung.', 403);
        }

        $widget = sanitize_key(
            $_REQUEST['widget'] ?? ''
        );

        if ($widget !== 'playbutton') {
            wp_send_json_error('Unbekanntes Widget.');
        }

        // -----------------------------------------
        // GET: Einstellungen laden
        // -----------------------------------------

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {

            $defaults = [
                'size'              => 100,
                'background'        => '#222222',
                'backgroundOpacity' => 0.8,
                'iconRatio'         => 1.0,
                'iconColor'         => '#ffffff',
                'iconScale'         => 0.7,
                'cornerRadius'      => 5,
                'ringColor'         => '#ffffff',
                'ringWidth'         => 1,
            ];

            $options = wp_parse_args(
                get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
                $defaults
            );
            wp_send_json_success($options);
        }

        // -----------------------------------------
        // POST: Einstellungen speichern
        // -----------------------------------------

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            wp_send_json_error('Ungültige HTTP-Methode.', 405);
        }

        $settings = isset($_POST['options'])
            ? json_decode(wp_unslash($_POST['options']), true)
            : null;
        error_log('HK DECODED: ' . print_r($settings, true));
        if (!is_array($settings)) {
            wp_send_json_error('Ungültige Einstellungen.');
        }

        $options = [
            'size' => max(30, min(200, (int) ($settings['size'] ?? 100))),

            'background' => sanitize_text_field(
                $settings['background'] ?? ''
            ),

            'backgroundOpacity' => max(0, min(
                1,
                (float) ($settings['backgroundOpacity'] ?? 0.8)
            )),

            'iconRatio' => max(0.7, min(
                1.5,
                (float) ($settings['iconRatio'] ?? 1.0)
            )),

            'iconColor' => sanitize_text_field(
                $settings['iconColor'] ?? ''
            ),

            'iconScale' => max(0, min(
                1,
                (float) ($settings['iconScale'] ?? 0.7)
            )),

            'cornerRadius' => max(0, min(
                100,
                (int) ($settings['cornerRadius'] ?? 5)
            )),

            'ringColor' => sanitize_text_field(
                $settings['ringColor'] ?? '#ffffff'
            ),

            'ringWidth' => max(0, min(
                20,
                (int) ($settings['ringWidth'] ?? 1)
            )),
        ];

        // Farben prüfen
        foreach (['background', 'iconColor', 'ringColor'] as $color) {
            if (!preg_match(
                '/^(#[0-9a-fA-F]{3,8}|rgba?\(\s*[\d.,%\s]+\))$/',
                $options[$color]
            )) {
                wp_send_json_error('Ungültige Farbe: ' . $color);
            }
        }

        update_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, $options);

        wp_send_json_success($options);
    }


    public static function get_player_settings(): array
    {
        $playbuttons = [
            'wood'    => 'holz.svg',
            'classic' => 'red.svg',
            'minimal' => 'sw.svg',
        ];

        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::PLAYER_SETTINGS, []),
            [
                'playbutton'      => 'wood',
                'playbutton_size' => 60,
            ]
        );

        $design = $settings['playbutton'];

        if (!isset($playbuttons[$design])) {
            $design = 'wood';
        }

        return [
            'playbutton' => $design,
            'playbutton_size' => max(
                30,
                min(100, absint($settings['playbutton_size']))
            ),
            'playbuttonUrl' => HOLZKATALOG_PLUGIN_PATH
                . 'assets/images/playbuttons/'
                . $playbuttons[$design],
        ];
    }




    public static function save_player_settings()
    {
        if (($_POST['hk_action'] ?? '') !== 'hk_save_player_settings') {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer(
            'hk_save_player_settings',
            'hk_player_settings_nonce'
        );

        $allowed = ['wood', 'classic', 'minimal'];

        $posted = wp_unslash($_POST['hk_player_settings'] ?? []);

        $settings = [
            'playbutton' => in_array(
                $posted['playbutton'] ?? '',
                $allowed,
                true
            ) ? $posted['playbutton'] : 'wood',

            'playbutton_size' => max(
                30,
                min(100, absint($posted['playbutton_size'] ?? 60))
            ),
        ];

        update_option(HOLZKATALOG_OPTIONS::PLAYER_SETTINGS, $settings);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'hk_settings_making_of',
                    'settings_saved' => '1',
                ],
                admin_url('admin.php')
            )
        );
        exit;
    }
}
