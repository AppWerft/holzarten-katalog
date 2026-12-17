<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Actions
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
            'admin_post_holzkatalog_save_item',
            [$this, 'handle_save']
        );

        add_action(
            'admin_post_holzkatalog_delete_item',
            [$this, 'handle_delete']
        );

        add_action(
            'admin_post_holzkatalog_import_catalog',
            [$this, 'handle_import']
        );

        add_action(
            'admin_post_holzkatalog_export_catalog',
            [$this, 'handle_export']
        );

        add_action(
            'wp_ajax_holzkatalog_toggle_status',
            [$this, 'ajax_toggle_status']
        );
    }

    /**
     * Prüfen, ob ein Bild noch von einer Holzart verwendet wird.
     * Falls nicht, wird die Datei gelöscht.
     */
    private function delete_image_if_unused($filename)
    {
        if (empty($filename)) {
            return;
        }
        $filename = basename($filename);
        foreach (HOLZKATALOG_Catalog::get_all() as $item) {
            if (($item['image_file'] ?? '') === $filename) {
                return;
            }
        }
        $directory = trailingslashit(HOLZKATALOG_Storage::directory())
            . 'images/';
        $path = $directory . $filename;
        if (is_file($path)) {
            wp_delete_file($path);
        }
    }

    /**
     * Holzart speichern und Holz- sowie Baumbilddateien verarbeiten.
     */
    public function handle_save()
    {





        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer('holzkatalog_save_item');

        $id = isset($_POST['id'])
            ? sanitize_text_field(wp_unslash($_POST['id']))
            : '';

        $existing = $id
            ? HOLZKATALOG_Catalog::get($id)
            : null;

        $old_image_file = is_array($existing)
            ? ($existing['image_file'] ?? '')
            : '';

        $old_baumimage_file = is_array($existing)
            ? ($existing['baumimage_file'] ?? '')
            : '';

        // Vorhandene Bilder zunächst beibehalten.
        $image_file = $old_image_file;
        $baumimage_file = $old_baumimage_file;

        // Neu angelegte Bilddateien für eventuelle Bereinigung merken.
        $new_image_path = '';
        $new_baumimage_path = '';

        // Löschanforderungen prüfen.
        $delete_image = isset($_POST['delete_image'])
            && $_POST['delete_image'] === '1';

        $delete_baumimage = isset($_POST['delete_baumimage'])
            && $_POST['delete_baumimage'] === '1';

        /**
         * Upload verarbeiten und als WebP speichern.
         */

error_log('HK TREE DEBUG: handle_save gestartet');
error_log('HK TREE DEBUG: POST id = ' . ($id ?: '(neu)'));
error_log('HK TREE DEBUG: FILES keys = ' . implode(', ', array_keys($_FILES)));
error_log('HK TREE DEBUG: baumimage_file vorhanden = '
    . (isset($_FILES['baumimage_file']) ? 'ja' : 'nein'));

        $process_image_upload = function ($field, $directory, $name) {

            if (
                !isset($_FILES[$field]['error'])
                || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
            ) {
                return '';
            }

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload-Array wird strukturell validiert und der Dateityp geprüft.
            $file = isset($_FILES[$field]) && is_array($_FILES[$field])
                ? $_FILES[$field]
                : [];

            if (
                !isset(
                    $file['error'],
                    $file['tmp_name'],
                    $file['name'],
                    $file['size']
                )
                || !is_string($file['tmp_name'])
                || !is_string($file['name'])
                || !is_numeric($file['size'])
                || (int) $file['error'] !== UPLOAD_ERR_OK
                || !is_uploaded_file($file['tmp_name'])
            ) {
                wp_die('Ungültige Bilddatei.');
            }

            $file['name'] = sanitize_file_name($file['name']);

            $allowed_types = [
                'jpg|jpeg' => 'image/jpeg',
                'png'      => 'image/png',
                'webp'     => 'image/webp',
            ];

            $checked = wp_check_filetype_and_ext(
                $file['tmp_name'],
                $file['name'],
                $allowed_types
            );

            if (empty($checked['type'])) {
                wp_die(
                    'Ungültiger Bildtyp. Erlaubt sind JPG, PNG und WebP.'
                );
            }

            if (!wp_mkdir_p($directory)) {
                wp_die('Das Bildverzeichnis konnte nicht angelegt werden.');
            }

            $base_name = sanitize_title($name);

            if ($base_name === '') {
                $base_name = 'holzart';
            }

            $filename = wp_unique_filename(
                $directory,
                $base_name . '.webp'
            );

            $image_path = $directory . $filename;

            $editor = wp_get_image_editor($file['tmp_name']);

            if (is_wp_error($editor)) {
                wp_die(
                    esc_html(
                        'Das Bild konnte nicht verarbeitet werden: '
                            . $editor->get_error_message()
                    )
                );
            }

            $size = $editor->get_size();

            $width = $size['width'];
            $height = $size['height'];

            $min_dimension = min($width, $height);

            if ($min_dimension > 512) {

                $factor = 512 / $min_dimension;

                $result = $editor->resize(
                    (int) round($width * $factor),
                    (int) round($height * $factor),
                    false
                );

                if (is_wp_error($result)) {
                    wp_die(
                        esc_html(
                            'Das Bild konnte nicht verkleinert werden: '
                                . $result->get_error_message()
                        )
                    );
                }
            }

            $result = $editor->save(
                $image_path,
                'image/webp'
            );

            if (is_wp_error($result)) {
                wp_die(
                    esc_html(
                        'Das Bild konnte nicht als WebP gespeichert werden: '
                            . $result->get_error_message()
                    )
                );
            }

            return [
                'filename' => $filename,
                'path'     => $image_path,
            ];
        };

        // Holzbild verarbeiten.
        $wood_upload = $process_image_upload(
            'image_file',
            HOLZKATALOG_Storage::wood_image_directory(),
            wp_unslash($_POST['name_de'] ?? 'holzart')
        );

        if (is_array($wood_upload)) {
            $image_file = $wood_upload['filename'];
            $new_image_path = $wood_upload['path'];
        } elseif ($delete_image) {
            $image_file = '';
        }

        // Baumbild verarbeiten.
        $tree_upload = $process_image_upload(
            'baumimage_file',
            HOLZKATALOG_Storage::tree_image_directory(),
            wp_unslash($_POST['name_de'] ?? 'holzart') . '-baum'
        );

        if (is_array($tree_upload)) {
            $baumimage_file = $tree_upload['filename'];
            $new_baumimage_path = $tree_upload['path'];
        } elseif ($delete_baumimage) {
            $baumimage_file = '';
        }

        // Katalogdaten zusammenstellen.
        $data = [
            'name_de' => sanitize_text_field(
                wp_unslash($_POST['name_de'] ?? '')
            ),

            'name_latin' => sanitize_text_field(
                wp_unslash($_POST['name_latin'] ?? '')
            ),

            'code' => sanitize_text_field(
                wp_unslash($_POST['code'] ?? '')
            ),

            'description' => sanitize_textarea_field(
                wp_unslash($_POST['description'] ?? '')
            ),

            'image_file' => $image_file,

            'baumimage_file' => $baumimage_file,

            'active' => !empty($_POST['active']),
        ];

        $result = HOLZKATALOG_Catalog::save(
            $data,
            $id ?: null
        );

        $url = admin_url('admin.php?page=holzarten-katalog');

        if (is_wp_error($result) || $result === false) {

            // Neu hochgeladene Bilder bei fehlgeschlagenem Speichern entfernen.
            foreach ([$new_image_path, $new_baumimage_path] as $path) {
                if ($path !== '' && is_file($path)) {
                    wp_delete_file($path);
                }
            }

            wp_safe_redirect(
                add_query_arg('error', '1', $url)
            );
            exit;
        }

        // Alte Bilder nur löschen, wenn sie nicht mehr verwendet werden.
        if (
            $old_image_file !== ''
            && $old_image_file !== $image_file
        ) {
            $this->delete_image_if_unused($old_image_file);
        }

        if (
            $old_baumimage_file !== ''
            && $old_baumimage_file !== $baumimage_file
        ) {
            $this->delete_treeimage_if_unused($old_baumimage_file);
        }

        wp_safe_redirect(
            add_query_arg('saved', '1', $url)
        );
        exit;
    }

    /**
     * Gesamten Holzartenkatalog als ZIP exportieren.
     */
    public function handle_export()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer(
            'holzkatalog_export_catalog',
            'hk_export_nonce'
        );

        if (!class_exists('ZipArchive')) {
            wp_die('Die PHP-Erweiterung ZipArchive ist nicht verfügbar.');
        }

        $base = trailingslashit(HOLZKATALOG_Storage::directory());

        $temp_file = tempnam(sys_get_temp_dir(), 'hk-export-');

        if ($temp_file === false) {
            wp_die('Temporäre Exportdatei konnte nicht erstellt werden.');
        }

        $zip = new ZipArchive();

        $opened = $zip->open(
            $temp_file,
            ZipArchive::CREATE | ZipArchive::OVERWRITE
        );

        if ($opened !== true) {
            wp_delete_file($temp_file);
            wp_die('ZIP-Archiv konnte nicht erstellt werden.');
        }

        // JSON-Dateien hinzufügen.
        $json_files = [
            'catalog.json',
            'overrides.json',
            'images.json',
        ];

        foreach ($json_files as $filename) {
            $path = $base . $filename;

            if (!file_exists($path) || !is_readable($path)) {
                $zip->close();
                wp_delete_file($temp_file);

                wp_die(
                    'Datei fehlt oder ist nicht lesbar: '
                        . esc_html($filename)
                );
            }

            if (!$zip->addFile($path, $filename)) {
                $zip->close();
                wp_delete_file($temp_file);

                wp_die(
                    'Datei konnte nicht ins ZIP aufgenommen werden: '
                        . esc_html($filename)
                );
            }
        }

        // Sämtliche Bilder hinzufügen.
        $image_dir = $base . 'images/';

        if (is_dir($image_dir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $image_dir,
                    FilesystemIterator::SKIP_DOTS
                )
            );

            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->isLink()) {
                    continue;
                }

                $path = $file->getPathname();

                $relative_path = 'images/' . str_replace(
                    DIRECTORY_SEPARATOR,
                    '/',
                    substr($path, strlen($image_dir))
                );

                if (!$zip->addFile($path, $relative_path)) {
                    $zip->close();
                    wp_delete_file($temp_file);

                    wp_die('Bild konnte nicht ins ZIP aufgenommen werden.');
                }
            }
        }
        $zip->close();

        // Download ausliefern.
        $download_name = 'holzarten-export-' . gmdate('Y-m-d-His') . '.zip';

        $filesize = filesize($temp_file);

        if ($filesize === false) {
            wp_delete_file($temp_file);
            wp_die('Exportdateigröße konnte nicht ermittelt werden.');
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        nocache_headers();

        require_once ABSPATH . 'wp-admin/includes/file.php';

        global $wp_filesystem;

        if (!WP_Filesystem()) {
            wp_delete_file($temp_file);
            wp_die('WordPress Filesystem konnte nicht initialisiert werden.');
        }

        $content = $wp_filesystem->get_contents($temp_file);

        if ($content === false) {
            wp_delete_file($temp_file);
            wp_die('ZIP-Datei konnte nicht gelesen werden.');
        }

        // Download ausliefern.
        nocache_headers();

        header('Content-Type: application/zip');
        header(
            'Content-Disposition: attachment; filename="'
                . $download_name
                . '"'
        );
        header('Content-Length: ' . strlen($content));

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $content;

        wp_delete_file($temp_file);
        exit;
    }



    /**
     * Aktiv-Status per AJAX ändern.
     */
    public function ajax_toggle_status()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error([
                'message' => 'Keine Berechtigung.',
            ], 403);
        }

        check_ajax_referer('holzkatalog_toggle_status', 'nonce');

        $id = isset($_POST['id'])
            ? sanitize_text_field(wp_unslash($_POST['id']))
            : '';

        $active = isset($_POST['active'])
            && $_POST['active'] === '1';

        if ($id === '') {
            wp_send_json_error([
                'message' => 'Ungültige Holzarten-ID.',
            ]);
        }

        $result = HOLZKATALOG_Catalog::set_active($id, $active);

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => $result->get_error_message(),
            ]);
        }

        if ($result !== true) {
            wp_send_json_error([
                'message' => 'Der Status konnte nicht geändert werden.',
            ]);
        }

        wp_send_json_success([
            'active' => $active,
        ]);
    }
    /**
     * Holzart löschen.
     */
    public function handle_delete()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only GET parameter; no data is modified.                                
        $id = isset($_GET['id'])
            ? sanitize_text_field(wp_unslash($_GET['id']))
            : '';

        if ($id === '') {
            wp_die('Ungültige Holzarten-ID.');
        }

        check_admin_referer('holzkatalog_delete_item_' . $id);

        $item = HOLZKATALOG_Catalog::get($id);

        $result = HOLZKATALOG_Catalog::delete($id);

        $url = admin_url('admin.php?page=holzarten-katalog');

        if (is_wp_error($result) || !$result) {
            wp_safe_redirect(
                add_query_arg('error', '1', $url)
            );
            exit;
        }

        // Bild erst nach erfolgreichem Löschen des Katalogeintrags prüfen.
        if (is_array($item)) {
            $this->delete_image_if_unused(
                $item['image_file'] ?? ''
            );
        }

        /*
         * Die WooCommerce-Synchronisierung wird bereits zentral
         * in HOLZKATALOG_Catalog::delete() vorgemerkt.
         */

        wp_safe_redirect(
            add_query_arg('deleted', '1', $url)
        );
        exit;
    }

    /**
     * ZIP-Archiv mit dem Holzartenkatalog importieren.
     */
    public function handle_import()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        if (
            !check_admin_referer(
                'holzkatalog_import_catalog',
                '_wpnonce',
                false
            )
        ) {
            wp_die('Import abgebrochen: Ungültige Sicherheitsprüfung.');
        }

        $url = admin_url('admin.php?page=holzarten-katalog');

        $file = [];

        if (
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload-Array wird anschließend strukturell validiert
            isset($_FILES['catalog_zip'])
            && is_array($_FILES['catalog_zip'])
        ) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload-Array wird anschließend strukturell validiert
            $file = $_FILES['catalog_zip'];
        }

        // Upload-Daten prüfen.
        if (
            !isset(
                $file['error'],
                $file['name'],
                $file['tmp_name'],
                $file['size']
            )
            || !is_string($file['name'])
            || !is_string($file['tmp_name'])
            || $file['tmp_name'] === ''
            || !isset($file['size'])
            || !is_int($file['size'])
            || $file['size'] < 1
            || $file['size'] > (50 * MB_IN_BYTES)
            || !isset($file['error'])
            || !is_int($file['error'])
            || $file['error'] !== UPLOAD_ERR_OK
            || !is_uploaded_file($file['tmp_name'])
        ) {
            wp_safe_redirect(
                add_query_arg('import_error', 'upload', $url)
            );
            exit;
        }


        // Dateinamen bereinigen.
        $file['name'] = sanitize_file_name($file['name']);

        // Dateiendung prüfen.
        if (
            strtolower(pathinfo($file['name'], PATHINFO_EXTENSION))
            !== 'zip'
        ) {
            wp_safe_redirect(
                add_query_arg('import_error', 'type', $url)
            );
            exit;
        }

        // Gemeinsame Importfunktion der Speicherklasse aufrufen.
        $result = HOLZKATALOG_Storage::import_archive(
            $file['tmp_name'],
            true
        );

        if (is_wp_error($result)) {
            wp_safe_redirect(
                add_query_arg(
                    'import_error',
                    sanitize_key($result->get_error_code()),
                    $url
                )
            );
            exit;
        }

        if ($result !== true) {
            wp_safe_redirect(
                add_query_arg('import_error', 'import_failed', $url)
            );
            exit;
        }

        $count = count(HOLZKATALOG_Catalog::get_all());

        wp_safe_redirect(
            add_query_arg('imported', $count, $url)
        );
        exit;
    }
}
