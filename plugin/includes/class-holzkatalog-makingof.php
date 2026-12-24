<?php

class HOLZKATALOG_MakingOf
{
    private $settings = [];
    private $playbutton = HOLZKATALOG_PLUGIN_PATH . 'assets/images/holz-playbutton.svg';

    private const FILE = 'making-of.json';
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
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'save']);
        add_action('admin_init', [$this, 'save_player_settings']);
        add_action('admin_post_hk_delete_making_of', [$this, 'handle_delete']);
        // Endpunkt für Playbuttongenerator:
        add_action(
            'wp_ajax_hk_widget_options',
            [$this, 'ajax_widget_options']
        );
    }

    public function handle_delete()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        $id = sanitize_text_field($_GET['id'] ?? '');

        if (!$id) {
            wp_die('Keine Video-ID angegeben.');
        }

        check_admin_referer('hk_delete_making_of_' . $id);

        if (!self::delete($id)) {
            wp_die('Das Video konnte nicht gelöscht werden.');
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'hk_kataloge',
                    'tab'  => 'videos',
                    'deleted' => 1,
                ],
                admin_url('admin.php')
            ) . '#videos'
        );
        exit;
    }

    public function add_menu() {}


    public function render()
    {
        error_log('|||| HOLZKATALO_MakingOf::render');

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
            'watermark' => HOLZKATALOG_OPTIONS::WATERMARKSETTINGS
        ];

        $edit_id = sanitize_text_field(
            wp_unslash($_GET['edit'] ?? '')
        );

        $is_new = ($_GET['action'] ?? '') === 'new';

        $editor_module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_EDITOR;
        $player_module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER;

        if ($edit_id !== '' || $is_new) {

            // Editor-JavaScript für Buttonkonfiguartion 
            wp_enqueue_script_module(
                HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_EDITOR,
                HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_EDITOR,
                [],
                HOLZKATALOG_VERSION,

            );
            $hkMakingOf = [
                'watermark' => HOLZKATALOG_OPTIONS::WATERMARKSETTINGS,
                'svgplaybutton' => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
                'ajaxUrl'       => admin_url('admin-ajax.php'),
                'nonce'         => wp_create_nonce('hk_widget_options'),
            ];
            wp_localize_script(
                HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_EDITOR,
                'hkMakingOf',
                $hkMakingOf
            );

            // Player-Modul für die Videovorschau
            wp_enqueue_script_module(
                $player_module_id,
                HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
                [],
                HOLZKATALOG_VERSION
            );
            $item = $edit_id !== '' ? self::get($edit_id) : [];

            if ($edit_id !== '' && !$item) {
                wp_die('Das Making-of-Video wurde nicht gefunden.');
            }

            // Videospezifische Konfiguration ergänzen
            $player_config['videoUrl'] =
                $this->secure_url($item['url'] ?? '');

            $player_config['posterUrl'] =
                $this->secure_url($item['thumbnail'] ?? '');

            $player_config['provider'] =
                $item['provider'] ?? 'self';

            $player_config['showPlayButton'] =
                !empty($item['show_play_button']);
            // für Generator unter Liste

            add_filter(
                'script_module_data_' . $player_module_id,
                static function (array $data) use ($player_config): array {
                    error_log('MakingOf Modul-Datenfilter ausgeführt');
                    return array_merge($data, $player_config);
                }
            );
            add_filter( // kommt nicht in JS an
                // hier liegt ein Problem!!
                'script_module_data_' . $editor_module_id,
                static function (array $data) use ($player_config): array {
                    $data = array_merge($data, $player_config);
                    error_log('MakingOf Modul-Daten: ' . wp_json_encode($data));
                    return $data;
                }
            );
            error_log('//////  script_module_data_' . $editor_module_id);
            include HOLZKATALOG_PLUGIN_DIR .
                'templates/backend/making-of-editor.php';

            //include HOLZKATALOG_PLUGIN_DIR .
            //   'templates/backend/playbuttoneditor.php';
        } else {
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

            $items = self::get_all();

            include HOLZKATALOG_PLUGIN_DIR .
                'templates/backend/making-of-liste.php';

            /*  include HOLZKATALOG_PLUGIN_DIR .
                'templates/backend/player-settings.php';
*/
            include HOLZKATALOG_PLUGIN_DIR .
                'templates/backend/playbuttoneditor.php';
        }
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

        if (!in_array($widget, ['playbutton', 'watermark'], true)) {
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


    private function secure_url(?string $url): string
    {
        if (empty($url)) {
            return '';
        }
        return set_url_scheme($url, 'https');
    }
    public static function get_embed_url(string $provider, string $url): string
    {
        $parts = wp_parse_url($url);
        if (!$parts || empty($parts['host'])) {
            return '';
        }

        $host = strtolower($parts['host']);
        if ($provider === 'rumble') {
            // Beispiel: https://rumble.com/v7jg9qk-ep.-344-brian-cole-jr.-andrew-tate-jacky-liang-nidal-hasan-zohran-mamdani-j.html?e9s=a_hpft_c%2Csrc_v1_rsr%2Csrc_v3_hp&pri=3N72E0e5klufShH2xZempnOal48
            if (preg_match(
                '~rumble\.com/(?:v|embed/)([a-zA-Z0-9]+)~i',
                $url,
                $matches
            )) {
                return 'https://rumble.com/embed/' . $matches[1] . '/';
            }

            return '';
        }
        // YouTube
        if ($provider === 'youtube') {
            $id = '';

            if ($host === 'youtu.be') {
                $id = trim($parts['path'] ?? '', '/');
            } elseif (in_array($host, [
                'youtube.com',
                'www.youtube.com',
                'm.youtube.com',
                'youtube-nocookie.com',
            ], true)) {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? '';

                if (!$id && !empty($parts['path'])) {
                    preg_match(
                        '~/(?:embed|shorts|live|v)/([^/]+)~',
                        $parts['path'],
                        $match
                    );
                    $id = $match[1] ?? '';
                }
            }

            return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id)
                ? 'https://www.youtube-nocookie.com/embed/' . $id
                : '';
        }

        // Odysee
        if ($provider === 'odysee') {
            if (!in_array($host, ['odysee.com', 'www.odysee.com'], true)) {
                return '';
            }

            $path = trim(rawurldecode($parts['path'] ?? ''), '/');

            if (!$path) {
                return '';
            }

            if (str_starts_with($path, '$/embed/')) {
                return 'https://odysee.com/' . $path;
            }

            return 'https://odysee.com/$/embed/' . $path;
        }

        return '';
    }
    private static function get_file(): string
    {
        $upload_dir = wp_upload_dir();
        $dir = $upload_dir['basedir'] . '/holzarten-daten';

        if (!file_exists($dir)) {
            wp_mkdir_p($dir);
        }

        return $dir . '/' . self::FILE;
    }
    public static function get_video_by_id($id)
    {
        if (empty($id)) {
            return null;
        }

        foreach (self::get_all() as $item) {
            if ((string) ($item['id'] ?? '') === (string) $id) {
                return $item;
            }
        }

        return null;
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

    public static function get_all(): array
    {

        $file = self::get_file();

        if (!file_exists($file)) {
            return [];
        }

        $data = json_decode(file_get_contents($file), true);

        if (!is_array($data)) {
            return [];
        }

        $normalized = [];

        foreach ($data as $item) {
            if (empty($item['id'])) {
                continue;
            }

            $id = (string) $item['id'];

            $normalized[$id] = $item;
        }

        return $normalized;
    }


    public static function get($id): ?array
    {
        foreach (self::get_all() as $item) {
            if ((string) ($item['id'] ?? '') === (string) $id) {
                return $item;
            }
        }

        return null;
    }
    private static function handle_video_upload(): string|false|null
    {
        if (
            empty($_FILES['hk_making_of_file']['name'])
            || ($_FILES['hk_making_of_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        $file = $_FILES['hk_making_of_file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $allowed_mimes = [
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
        ];

        $check = wp_check_filetype_and_ext(
            $file['tmp_name'],
            $file['name'],
            $allowed_mimes
        );

        if (empty($check['ext']) || empty($check['type'])) {
            return false;
        }

        if (!in_array($check['type'], $allowed_mimes, true)) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $upload = wp_handle_upload($file, [
            'test_form' => false,
            'mimes' => $allowed_mimes,
        ]);

        if (isset($upload['error'])) {
            return false;
        }

        return $upload['url'];
    }

    public static function add_making_of_field()
    {
        $options = [
            '' => '– Kein Video ausgewählt –',
        ];

        $items = self::get_all();

        foreach ($items as $item) {
            if (!empty($item['id'])) {
                $options[$item['id']] = $item['title'] ?? 'Unbenanntes Video';
            }
        }
        global $post;
        $product = wc_get_product($post->ID ?? 0);

        woocommerce_wp_select([
            'id'          => '_hk_making_of_id',
            'label'       => 'Making-of-Video',
            'description' => 'Video auswählen, das diesem Produkt zugeordnet werden soll.',
            'desc_tip'    => true,
            'options'     => $options,
            'value'       => $product ? $product->get_meta('_hk_making_of_id') : '',
        ]);
    }

    public static function save_making_of_field($product)
    {
        $id = sanitize_text_field(
            wp_unslash($_POST['_hk_making_of_id'] ?? '')
        );

        if ($id === '') {
            $product->delete_meta_data('_hk_making_of_id');
            return;
        }

        // Prüfen, ob das Video tatsächlich existiert
        if (HOLZKATALOG_MakingOf::get($id)) {
            $product->update_meta_data('_hk_making_of_id', $id);
        } else {
            $product->delete_meta_data('_hk_making_of_id');
        }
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



    public static function save()
    {
        if (($_POST['hk_action'] ?? '') !== 'hk_save_making_of') {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer('hk_save_making_of', 'hk_making_of_nonce');

        $id = sanitize_text_field(
            wp_unslash($_POST['hk_making_of_id'] ?? '')
        );

        // Vorhandenen Datensatz laden
        $existing = $id ? self::get($id) : null;

        $provider = sanitize_key(
            wp_unslash($_POST['hk_making_of_provider'] ?? 'self')
        );

        if (!in_array($provider, ['self', 'youtube', 'rumble', 'odysee'], true)) {
            wp_die('Ungültiger Videoanbieter.');
        }

        // Gemeinsame Daten
        $item = [
            'id'          => $id,
            'title'       => sanitize_text_field(
                wp_unslash($_POST['hk_making_of_title'] ?? '')
            ),
            'description' => sanitize_textarea_field(
                wp_unslash($_POST['hk_making_of_description'] ?? '')
            ),
            'provider'    => $provider,
            'url'         => '',
            'thumbnail'   => $existing['thumbnail'] ?? '',
            // Playbutton über dem Vorschaubild anzeigen
            'show_play_button' => !empty($_POST['hk_making_of_show_play_button']) ? 1 : 0,
            'video_width'  => absint($existing['video_width'] ?? 0),
            'video_height' => absint($existing['video_height'] ?? 0),
            'video_ratio'  => (float) ($existing['video_ratio'] ?? 0),
        ];

        // Anbieterabhängige Verarbeitung
        if ($provider === 'self') {

            // Thumbnail hochladen, falls eine neue Datei ausgewählt wurde
            if (isset($_FILES['hk_making_of_thumbnail'])) {

                $file = $_FILES['hk_making_of_thumbnail'];

                if ($file['error'] !== UPLOAD_ERR_NO_FILE) {

                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        wp_die('Fehler beim Hochladen des Vorschaubildes.');
                    }

                    require_once ABSPATH . 'wp-admin/includes/file.php';

                    $thumbnail_upload = wp_handle_upload(
                        $file,
                        [
                            'test_form' => false,
                            'mimes' => [
                                'jpg|jpeg' => 'image/jpeg',
                                'png'      => 'image/png',
                                'webp'     => 'image/webp',
                            ],
                        ]
                    );

                    if (!empty($thumbnail_upload['error'])) {
                        wp_die(
                            'Das Vorschaubild konnte nicht hochgeladen werden: ' .
                                esc_html($thumbnail_upload['error'])
                        );
                    }

                    if (!empty($thumbnail_upload['url'])) {
                        $item['thumbnail'] = esc_url_raw(
                            $thumbnail_upload['url']
                        );
                    }
                }
            }

            // Neue Videodatei hochladen
            $upload = self::handle_video_upload();

            if ($upload === false) {
                wp_die(
                    'Die Videodatei ist ungültig oder konnte nicht hochgeladen werden.'
                );
            }

            // Neue Datei oder vorhandene Datei übernehmen
            $item['url'] = $upload ?? ($existing['url'] ?? '');

            // Videodimensionen bei neuem Upload übernehmen
            // Videodimensionen übernehmen
            if (
                !empty($_POST['hk_video_width']) &&
                !empty($_POST['hk_video_height'])
            ) {
                $item['video_width'] = absint(
                    $_POST['hk_video_width']
                );

                $item['video_height'] = absint(
                    $_POST['hk_video_height']
                );

                $item['video_ratio'] = (float) (
                    $_POST['hk_video_ratio'] ?? 0
                );
            }
            if (empty($item['url'])) {
                wp_die('Bitte eine Videodatei auswählen.');
            }
        } else {

            // Bei externen Videos kein eigenes Thumbnail verwenden
            $item['thumbnail'] = '';

            $url = esc_url_raw(
                wp_unslash($_POST['hk_making_of_url'] ?? '')
            );

            if (empty($url) || !wp_http_validate_url($url)) {
                wp_die('Bitte eine gültige Video-URL angeben.');
            }

            $item['url'] = $url;
        }

        // Datensatz speichern
        $saved_id = self::save_item($item);

        if (!$saved_id) {
            wp_die('Das Video konnte nicht gespeichert werden.');
        }

        wp_safe_redirect(
            add_query_arg(
                [
                    'page'  => 'hk_kataloge',
                    'tab'   => 'videos',
                    'saved' => 1,
                ],
                admin_url('admin.php')
            ) . '#videos'
        );
        exit;
    }


    private static function save_item(array $item): string|false
    {
        $items = self::get_all();

        $id = $item['id'] ?: wp_generate_uuid4();
        $item['id'] = $id;

        // Bestehende Daten anhand ihrer tatsächlichen ID
        // normalisieren und Dubletten dieser ID entfernen.
        $normalized = [];

        foreach ($items as $existing) {
            if (empty($existing['id'])) {
                continue;
            }

            $existing_id = (string) $existing['id'];

            // Den zu aktualisierenden Datensatz nicht übernehmen.
            if ($existing_id === $id) {
                continue;
            }

            // Bereits vorhandene Dubletten vermeiden.
            $normalized[$existing_id] = $existing;
        }

        // Neuen bzw. aktualisierten Datensatz einsetzen.
        $normalized[$id] = $item;

        $file = self::get_file();

        $result = file_put_contents(
            $file,
            wp_json_encode(
                $normalized,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            LOCK_EX
        );

        return $result !== false ? $id : false;
    }


    public static function delete($id): bool
    {
        $items = self::get_all();
        $id = (string) $id;

        if (!isset($items[$id])) {
            return false;
        }

        unset($items[$id]);

        return file_put_contents(
            self::get_file(),
            wp_json_encode(
                $items,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            LOCK_EX
        ) !== false;
    }
}
