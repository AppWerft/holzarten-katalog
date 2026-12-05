<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Admins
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
            HOLZKATALOG_HOOKS::WP_ADMIN_MENU,
            [$this, 'register_admin_menu']
        );

        add_action(
            HOLZKATALOG_HOOKS::WP_ADMIN_ENQUEUE_SCRIPTS,
            [$this, 'enqueue_admin_assets']
        );
        add_action(
            HOLZKATALOG_HOOKS::WC_AJAX_SAVE_ONLYACTIVE,
            [$this, 'save_only_active']
        );
        add_action(
            'admin_init',
            [$this, 'register_product_editor_settings']
        );
    }

    /**
     * CSS und JavaScript nur auf unserer Plugin-Seite laden.
     */
    public function enqueue_admin_assets($hook)
    {
        if (
            !in_array(
                $hook,
                [
                    HOLZKATALOG_HOOKSUFFIXES::TOPLEVEL_PAGE_HOLZARTENKATALOG,
                    HOLZKATALOG_HOOKSUFFIXES::HOLZARTENKATALOG_PAGE_IMPORTEXPORT,
                ],
                true
            )
        ) {
            return;
        }


        $css_file = HOLZKATALOG_PLUGIN_DIR . HOLZKATALOG_CSS::ADMIN;
        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::ADMIN,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_CSS::ADMIN,
            [],
            file_exists($css_file) ? filemtime($css_file) : '1.0.0'
        );

        $jsfile = HOLZKATALOG_PLUGIN_DIR . HOLZKATALOG_JS::ADMIN_HOLZARTEN_KATALOG;
        $jsurl = HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::ADMIN_HOLZARTEN_KATALOG;
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::HOLZARTEN,
            $jsurl,
            [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
            file_exists($jsfile) ? filemtime($jsfile) : HOLZKATALOG_VERSION,
            true
        );
        wp_localize_script(
            HOLZKATALOG_SCRIPT_HANDLES::ADMIN,
            'hkAdmin',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce(HOLZKATALOG_NONCES::TOGGLE_STATUS),
                'catalogNonce' => wp_create_nonce(HOLZKATALOG_NONCES::CAT_NONCE),
            ]
        );
    }

    /**
     * Admin-Menü registrieren.
     */
    public function register_admin_menu()
    {
        add_menu_page(
            'Holzarten-Katalog',
            'Holzartenkatalog',
            'manage_options',
            'holzarten-katalog',
            [$this, 'admin_page'],
            'dashicons-palmtree',
            56
        );
        add_submenu_page(
            'holzarten-katalog',
            'Import / Export',
            'Import / Export',
            'manage_options',
            'holzarten-import-export',
            [$this, 'import_export_page'],
            99
        );
        add_submenu_page(
            'holzarten-katalog',
            'Produkteditor',
            'Produkteditor',
            'manage_woocommerce',
            'hk_settings_product_editor',
            [self::class, 'render_product_editor_settings']
        );
       
    }

    public static function render_product_editor_settings(): void
    {
        $settings = get_option('hk_product_editor_settings', []);

        $sections = [
            'general'        => 'Allgemein',
            'inventory'      => 'Lagerbestand',
            'shipping'       => 'Versand',
            'linked_product' => 'Verknüpfte Produkte',
            'attributes'     => 'Attribute',
            'advanced'       => 'Erweitert',
        ];
?>
        <div class="wrap">
            <h1>WooCommerce-Produkteditor</h1>
            <p>Hier kannst Du den WooCommerce-Produkteditor auf die notwendigen Blöcke beschränken. Das erhöht die Bedienfreundlichkeit.</p>
            <form method="post" action="options.php">
                <?php settings_fields('hk_product_editor_group'); ?>

                <?php foreach ($sections as $key => $label) : ?>
                    <p>
                        <label>
                            <input
                                type="checkbox"
                                name="hk_product_editor_settings[<?php echo esc_attr($key); ?>]"
                                value="1"
                                <?php checked(!empty($settings[$key])); ?>>
                            <?php echo esc_html($label); ?>
                        </label>
                    </p>
                <?php endforeach; ?>

                <?php submit_button(); ?>
            </form>
        </div>
    <?php
    }


    /**
     * Fundortverwaltung anzeigen.
     */
    public function fundorte_page()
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
            include HOLZKATALOG_PLUGIN_DIR . 'templates/backend/fundorteditor.php';
        } else {
            include HOLZKATALOG_PLUGIN_DIR . 'templates/backend/fundortliste.php';
        }
    }
    /**
     * Import- und Exportseite anzeigen.
     */
    public function import_export_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        echo '<div class="wrap">';
        echo '
            <div class="hk-import-export-header">
                <img
                    src="' . esc_url(HOLZKATALOG_URL . 'assets/images/exportimport.webp')
            . '" 
                    width="72"
                    height="72"
                    alt="ExportImport"
                >
                <h1>Holzarten – Import / Export</h1>
            </div>
            <p>
                Hier können erfasste Datenbestände, einschließlich der Holzbilder,
                zwischen zwei WordPress-Instanzen kopiert werden.
            </p>
        ';

        $this->render_importexport_form();

        echo '</div>';
    }
    /**
     * Admin-Seite darstellen.
     */
    public function admin_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
        $edit_id = isset($_GET['edit']) ? sanitize_text_field(wp_unslash($_GET['edit'])) : '';

        $item = $edit_id ? HOLZKATALOG_Catalog::get($edit_id) : null;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

        $items = HOLZKATALOG_Catalog::get_all();

        if ($search !== '') {
            $items = array_filter($items, function ($entry) use ($search) {
                $text = implode(' ', [
                    $entry['name_de'] ?? '',
                    $entry['name_latin'] ?? '',
                    $entry['code'] ?? '',
                ]);

                return stripos($text, $search) !== false;
            });
        }

    ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">
                Holzarten-Katalog
            </h1>

            <hr class="wp-header-end">

            <?php

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
            if (isset($_GET['saved'])) {
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p>Die Holzart wurde gespeichert.</p>';
                echo '</div>';
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
            if (isset($_GET['deleted'])) {
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p>Die Holzart wurde gelöscht.</p>';
                echo '</div>';
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET
            if (isset($_GET['error'])) {
                echo '<div class="notice notice-error">';
                echo '<p>Die Aktion konnte nicht ausgeführt werden.</p>';
                echo '</div>';
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
            if (isset($_GET['imported'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
                $count = absint(wp_unslash($_GET['imported']));
                echo '<div class="notice notice-success is-dismissible">';
                echo '<p>' . esc_html(
                    $count . ' Holzarten wurden erfolgreich importiert.'
                ) . '</p>';
                echo '</div>';
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
            if (isset($_GET['import_error'])) {
                $errors = [
                    'upload'           => 'Keine gültige ZIP-Datei hochgeladen.',
                    'type'             => 'Es wurde keine ZIP-Datei ausgewählt.',
                    'zip_missing'      => 'Die PHP-Erweiterung ZipArchive ist nicht verfügbar.',
                    'archive_missing'  => 'Die ZIP-Datei wurde nicht gefunden oder ist nicht lesbar.',
                    'zip_open'         => 'Das ZIP-Archiv konnte nicht geöffnet werden.',
                    'catalog_missing'  => 'Im Archiv fehlt catalog.json.',
                    'catalog_invalid'  => 'Die catalog.json ist ungültig.',
                    'json_invalid'     => 'Eine JSON-Datei im Archiv ist ungültig.',
                    'directory'        => 'Das Datenverzeichnis konnte nicht angelegt werden.',
                    'backup_directory' => 'Das Backup-Verzeichnis konnte nicht angelegt werden.',
                    'backup_file'      => 'Eine Katalogdatei konnte nicht gesichert werden.',
                    'backup_images'    => 'Das Bilder-Backup-Verzeichnis konnte nicht angelegt werden.',
                    'backup_scan'      => 'Das Bilderverzeichnis konnte nicht gelesen werden.',
                    'backup_image'     => 'Ein vorhandenes Bild konnte nicht gesichert werden.',
                    'write_json'       => 'Eine JSON-Datei konnte nicht gespeichert werden.',
                    'image_write'      => 'Ein geprüftes Bild konnte nicht gespeichert werden.',
                    'zip_entries'      => 'Das Archiv enthält keine Dateien oder zu viele Einträge.',
                    'zip_entry_invalid' => 'Ein Archiveintrag ist ungültig.',
                    'zip_duplicate'    => 'Das Archiv enthält doppelte Dateinamen.',
                    'zip_symlink'      => 'Das Archiv enthält einen nicht erlaubten symbolischen Link.',
                    'zip_too_large'    => 'Das Archiv oder ein Eintrag ist zu groß.',
                    'json_too_large'   => 'Eine JSON-Datei im Archiv ist zu groß.',
                    'zip_read'         => 'Eine Datei im Archiv konnte nicht gelesen werden.',
                    'zip_path'         => 'Das Archiv enthält einen nicht erlaubten Dateipfad.',
                    'image_name'       => 'Das Archiv enthält einen ungültigen Bilddateinamen.',
                    'image_empty'      => 'Das Archiv enthält eine leere Bilddatei.',
                    'image_read'       => 'Ein Bild im Archiv konnte nicht gelesen werden.',
                    'image_validation_unavailable' => 'Die Bildprüfung ist auf diesem Server nicht verfügbar.',
                    'image_type'       => 'Eine Datei ist kein gültiges JPEG-, PNG- oder WebP-Bild.',
                    'catalog_item_invalid' => 'Der Katalog enthält einen ungültigen Eintrag.',
                    'catalog_image_reference' => 'Der Katalog enthält einen ungültigen Bilddateinamen.',
                    'import_failed'    => 'Der Import konnte nicht abgeschlossen werden.',
                ];

                $error = sanitize_key(
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET
                    wp_unslash($_GET['import_error'])
                );

                echo '<div class="notice notice-error">';
                echo '<p>Der Import ist fehlgeschlagen. ';

                if (isset($errors[$error])) {
                    echo esc_html($errors[$error]);
                }

                echo '</p></div>';
            }
            ?>

            <?php

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET dient hier nur der Navigation, nicht der Verarbeitung einer Aktion.
            if ($item || isset($_GET['new'])) $this->render_holzeditor($item);
            else $this->render_holzliste($items, $search);
            ?>
        </div>
    <?php
    }
    /**
     * Eingabeformular darstellen.
     */
    private function render_holzeditor($item)
    {
        $is_edit = is_array($item);
        $image_file = $item['image_file'] ?? '';
        $image_url = HOLZKATALOG_Storage::image_url($image_file);

        // EN-13556-Autocomplete vorbereiten
        $json_file = HOLZKATALOG_PLUGIN_DIR . 'data/en13556.json';
        $suggestions = $this->get_en13556_suggestions(
            $json_file,
            $item['id'] ?? ''
        );
        wp_localize_script(
            HOLZKATALOG_SCRIPT_HANDLES::HOLZARTEN,
            'hkEn13556',
            [
                'suggestions' => $suggestions,
            ]
        );

        $template = HOLZKATALOG_PLUGIN_DIR . 'templates/backend/holzeditor.php';

        if (file_exists($template)) {
            include $template;
        }
    }

    private function render_importexport_form()
    {
    ?>
        <div class="hk-import-export-grid">

            <div class="hk-import-export-box">
                <h2>Export – Datensicherung und Klonen</h2>

                <p class="description">
                    Erstellt einen vollständigen Export des Holzartenkatalogs
                    einschließlich der Holzbilder.
                </p>

                <form method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>">

                    <input type="hidden"
                        name="action"
                        value="holzkatalog_export_catalog">

                    <?php
                    wp_nonce_field(
                        'holzkatalog_export_catalog',
                        'hk_export_nonce'
                    );

                    submit_button(
                        'Holzartenkatalog exportieren',
                        'secondary',
                        'submit',
                        false
                    );
                    ?>
                </form>
            </div>

            <div class="hk-import-export-box">
                <h2>Import – Holzartenkatalog</h2>

                <p class="description">
                    Importiert einen vollständigen Export mit Bäumen
                    und ihren Holzbildern (*.zip).
                </p>

                <form method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                    enctype="multipart/form-data">

                    <input type="hidden"
                        name="action"
                        value="holzkatalog_import_catalog">

                    <?php wp_nonce_field('holzkatalog_import_catalog'); ?>

                    <input type="file"
                        name="catalog_zip"
                        accept=".zip,application/zip"
                        required>

                    <?php
                    submit_button(
                        'Holzartenkatalog importieren',
                        'secondary',
                        'submit',
                        false
                    );
                    ?>
                </form>
            </div>

        </div>
<?php
    }


    /**
     * Tabelle mit allen Holzarten darstellen.
     */
    private function render_holzliste($items, $search)
    {
        $templatekopf = HOLZKATALOG_PLUGIN_DIR . 'templates/backend/holzliste_kopf.php';
        if (file_exists($templatekopf)) {
            include $templatekopf;
        }
        $templatetable = HOLZKATALOG_PLUGIN_DIR . 'templates/backend/holzliste.php';
        if (file_exists($templatetable)) {
            include $templatetable;
        }
    }
    /**
     * Filterzustand "Nur aktive" speichern.
     */
    public function save_only_active()
    {
        check_ajax_referer('hk_catalog_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Keine Berechtigung', 403);
        }

        $only_active = isset($_POST['only_active'])
            && sanitize_text_field(
                wp_unslash($_POST['only_active'])
            ) === '1';

        update_user_meta(
            get_current_user_id(),
            '_hk_only_active',
            $only_active ? '1' : '0'
        );

        wp_send_json_success([
            'only_active' => $only_active,
        ]);
    }


    private function get_en13556_suggestions($json_file, $current_id = '')
    {
        if (!file_exists($json_file)) {
            error_log('EN13556-Datei nicht gefunden: ' . $json_file);
            return [];
        }
        $json = file_get_contents($json_file);
        $source = json_decode($json, true);
        if (!is_array($source)) {
            error_log('EN13556-JSON ist ungültig.');
            return [];
        }
        // Bereits vorhandene botanische Namen ermitteln.
        $existing_names = [];
        foreach (HOLZKATALOG_Catalog::get_all() as $item) {
            // Den gerade bearbeiteten Datensatz nicht herausfiltern.
            if (
                $current_id !== ''
                && (string) ($item['id'] ?? '') === (string) $current_id
            ) {
                continue;
            }
            $name = trim($item['name_latin'] ?? '');
            if ($name !== '') {
                $key = mb_strtolower($name);
                $existing_names[$key] = true;
            }
        }
        // JSON in einzelne Code-/Namenspaare auflösen.
        $suggestions = [];
        foreach ($source as $code => $names) {
            foreach ((array) $names as $name) {
                $name = trim($name);
                if ($name === '') {
                    continue;
                }
                $key = mb_strtolower($name);
                // Bereits vorhandene Arten nicht erneut anbieten.
                if (isset($existing_names[$key])) {
                    continue;
                }
                $suggestions[] = [
                    'code' => (string) $code,
                    'name' => $name,
                ];
            }
        }
        return $suggestions;
    }
}
