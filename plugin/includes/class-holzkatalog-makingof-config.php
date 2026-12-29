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
            'wp_ajax_hk_watermark_options',
            [$this, 'ajax_watermark_options']
        );
    }


    public function ajax_watermark_options()
    {
        check_ajax_referer('hk_widget_options', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Keine Berechtigung', 403);
        }

        $option_name = HOLZKATALOG_OPTIONS::WATERMARK;

        $defaults = [
            'url'     => HOLZKATALOG_PLUGIN_PATH . 'assets/images/mike.webp',
            'width'   => 15,
            'opacity' => 0.7,
            'x'       => 85,
            'y'       => 85,
            'horizontal' => 'right',
            'vertical'   => 'bottom',
        ];

        // GET: Konfiguration laden
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $options = wp_parse_args(
                get_option($option_name, []),
                $defaults
            );
            error_log('GETajax');
            error_log(print_r($options,true));
            wp_send_json_success($options);
        }

        // POST: Konfiguration speichern
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $options = json_decode(
                wp_unslash($_POST['options'] ?? ''),
                true
            );

            if (!is_array($options)) {
                wp_send_json_error('Ungültige JSON-Konfiguration', 400);
            }

            $options = [
                'url' => esc_url_raw(
                    $options['url'] ?? $defaults['url']
                ),
                'width' => round(max(
                    1,
                    min(50, (float) ($options['width'] ?? $defaults['width']))
                ), 2),
                'opacity' => round(max(
                    0,
                    min(1, (float) ($options['opacity'] ?? $defaults['opacity']))
                ), 2),
                'x' => round(max(
                    0,
                    min(100, (float) ($options['x'] ?? $defaults['x']))
                ), 2),
                'y' => round(max(
                    0,
                    min(100, (float) ($options['y'] ?? $defaults['y']))
                ), 2),
                'horizontal' => in_array(
                    $options['horizontal'] ?? 'center',
                    ['left', 'center', 'right'],
                    true
                ) ? $options['horizontal'] : 'center',

                'vertical' => in_array(
                    $options['vertical'] ?? 'center',
                    ['top', 'center', 'bottom'],
                    true
                ) ? $options['vertical'] : 'center',
            ];
            error_log('POSTajax=' . $option_name);
            error_log(print_r($options,true));
            update_option($option_name, $options);
            update_option(HOLZKATALOG_OPTIONS::WATERMARK, $options);
                 error_log(print_r(get_option($option_name),true));
            wp_send_json_success($options);
        }

        wp_send_json_error('Ungültige HTTP-Methode', 405);
    }
    public function add_menu() {}


    public function render()
    {

        $player_settings = self::get_player_settings();
        $watermark_config = self::get_watermark_config();

        // Gemeinsame Konfiguration
        $player_config = [
            'logoUrl'        => HOLZKATALOG_PLUGIN_PATH . 'assets/images/',
            'videoUrl'       => '',
            'posterUrl'      => '',
            'provider'       => 'self',
            'svgplaybutton'  => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
            'showPlayButton' => true,
            'ajaxUrl'        => admin_url('admin-ajax.php'),
            'nonce'          => wp_create_nonce('hk_widget_options'),
            'watermark'      => $watermark_config,
        ];
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::COLORPICKER,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::COLORPICKER,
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
            'watermark' => get_option(HOLZKATALOG_OPTIONS::WATERMARK, [])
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
        include HOLZKATALOG_PLUGIN_DIR .
            'templates/backend/watermarkeditor.php';
    }
    private static function get_watermark_defaults(): array
    {
        return [
            'url'     => HOLZKATALOG_PLUGIN_PATH . 'assets/images/mike.webp',
            'width'   => 15,
            'opacity' => 0.7,
            'x'       => 85,
            'y'       => 85,
        ];
    }

    private static function get_watermark_config(): array
    {
        return wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::WATERMARK, []),
            self::get_watermark_defaults()
        );
    }
    public function ajax_widget_options()
    {
        check_ajax_referer('hk_widget_options', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error('Keine Berechtigung', 403);
        }

        $widget = sanitize_key($_REQUEST['widget'] ?? '');

        $option_name = match ($widget) {
            'playbutton' => HOLZKATALOG_OPTIONS::PLAYBUTTON,
            'watermark'  => HOLZKATALOG_OPTIONS::WATERMARK,
            default      => null,
        };

        if (!$option_name) {
            wp_send_json_error('Unbekanntes Widget', 400);
        }

        // GET: Konfiguration laden
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $options = $widget === 'watermark'
                ? self::get_watermark_config()
                : get_option($option_name, []);

            wp_send_json_success($options);
        }

        // POST: Konfiguration speichern
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $options = json_decode(
                wp_unslash($_POST['options'] ?? ''),
                true
            );

            if (!is_array($options)) {
                wp_send_json_error('Ungültige JSON-Konfiguration', 400);
            }

            if ($widget === 'watermark') {
                $defaults = self::get_watermark_defaults();

                $options = [
                    'url' => esc_url_raw(
                        $options['url'] ?? $defaults['url']
                    ),
                    'width' => round(
                        max(
                            1,
                            min(50, (float) ($options['width'] ?? $defaults['width'])),
                            2
                        )
                    ),
                    'opacity' => round(
                        max(
                            0,
                            min(1, (float) ($options['opacity'] ?? $defaults['opacity'])),
                            2
                        )
                    ),
                    'x' => round(
                        max(
                            0,
                            min(100, (float) ($options['x'] ?? $defaults['x'])),
                            2
                        )
                    ),
                    'y' => round(
                        max(
                            0,
                            min(100, (float) ($options['y'] ?? $defaults['y'])),
                            2
                        )
                    ),
                ];
            }

            update_option($option_name, $options);

            wp_send_json_success($options);
        }

        wp_send_json_error('Ungültige HTTP-Methode', 405);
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
