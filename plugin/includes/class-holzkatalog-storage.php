<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Storage
{
    private const WOOD_IMAGE_DIR = 'holzbilder/';
    private const TREE_IMAGE_DIR = 'baumbilder/';
    public static function wood_image_directory()
    {
        return self::directory() . 'data/' . self::WOOD_IMAGE_DIR;
    }

    public static function tree_image_directory()
    {
        return self::directory() . 'data/' . self::TREE_IMAGE_DIR;
    }
    public static function directory()
    {
        $upload = wp_upload_dir();
        return trailingslashit($upload['basedir'])
            . 'holzarten-daten/';
    }
    public static function write_json($path, $data, $filesystem = null)
    {
        if ($filesystem === null) {
            $filesystem = self::get_filesystem();
        }

        if (is_wp_error($filesystem)) {
            return false;
        }

        $json = wp_json_encode(
            $data,
            JSON_PRETTY_PRINT
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            return false;
        }

        $temp = $path . '.tmp-' . wp_generate_password(8, false, false);

        if (!$filesystem->put_contents($temp, $json, FS_CHMOD_FILE)) {
            return false;
        }

        if (!$filesystem->move($temp, $path, true)) {
            $filesystem->delete($temp);
            return false;
        }

        return true;
    }
    /**
     * WordPress-Dateisystem initialisieren.
     */
    private static function get_filesystem()
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';

        global $wp_filesystem;

        if (!WP_Filesystem()) {
            return new WP_Error(
                'filesystem_unavailable',
                'Das WordPress-Dateisystem konnte nicht initialisiert werden.'
            );
        }

        return $wp_filesystem;
    }
    /**
     * Lädt das Gemeinde-GeoJSON-Archiv von GitHub herunter.
     */
    public static function download_gemeinden_json()
    {
        $target = self::directory() . 'data/gemeinden.json';

        // Vorhandene Datei nicht überschreiben.
        if (file_exists($target) && filesize($target) > 0) {
            return true;
        }

        if (!wp_mkdir_p(self::directory())) {
            return new WP_Error(
                'data/gemeinden_directory',
                'Das Datenverzeichnis konnte nicht angelegt werden.'
            );
        }

        $url = 'https://github.com/AppWerft/holzarten-katalog/raw/refs/heads/main/gemeinden.json';

        $response = wp_remote_get($url, [
            'timeout'     => 60,
            'redirection' => 5,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        if (wp_remote_retrieve_response_code($response) !== 200) {
            return new WP_Error(
                'gemeinden_download',
                'Das Gemeinde-Archiv konnte nicht heruntergeladen werden.'
            );
        }

        $body = wp_remote_retrieve_body($response);

        if (empty($body)) {
            return new WP_Error(
                'gemeinden_empty',
                'Das heruntergeladene Gemeinde-Archiv ist leer.'
            );
        }

        // ZIP-Datei zunächst temporär speichern.
        $temp = $target . '.tmp';

        if (file_put_contents($temp, $body) === false) {
            return new WP_Error(
                'gemeinden_write',
                'Das Gemeinde-Archiv konnte nicht gespeichert werden.'
            );
        }

        // Archiv auf Gültigkeit prüfen.
        if (!class_exists('ZipArchive')) {
            @unlink($temp);

            return new WP_Error(
                'zip_missing',
                'Die PHP-Erweiterung ZipArchive fehlt.'
            );
        }

        $zip = new ZipArchive();
        $result = $zip->open($temp);

        if ($result !== true) {
            @unlink($temp);

            return new WP_Error(
                'gemeinden_invalid_zip',
                'Das heruntergeladene Archiv ist ungültig.'
            );
        }

        $zip->close();

        if (!rename($temp, $target)) {
            @unlink($temp);

            return new WP_Error(
                'gemeinden_rename',
                'Das Gemeinde-Archiv konnte nicht übernommen werden.'
            );
        }

        return true;
    }
    /**
     * Initialisierung bei der Plugin-Aktivierung.
     *
     * Der mitgelieferte Katalog wird nur importiert,
     * wenn noch kein gefüllter Katalog vorhanden ist.
     */
    public static function activate()
    {
        $base = self::directory();

        // Bildverzeichnisse innerhalb von data/
        wp_mkdir_p($base . 'data/' . self::WOOD_IMAGE_DIR);
        wp_mkdir_p($base . 'data/' . self::TREE_IMAGE_DIR);

        // Backup-Verzeichnis
        wp_mkdir_p($base . 'backups/');

        // Vorhandenen Katalog prüfen.
        $catalog = self::read_json('catalog.json');

        // Nur bei leerem Katalog den Initialbestand importieren.
        if (
            !is_array($catalog)
            || empty($catalog['items'])
        ) {
            $source = HOLZKATALOG_PLUGIN_DIR . 'data/';
            $result = self::import_defaults($source);

            if (is_wp_error($result)) {
                wp_die(
                    esc_html(
                        'Holzarten-Katalog: Die Standarddaten konnten nicht importiert werden. '
                            . $result->get_error_message()
                    )
                );
            }
        }

        // Standard-Holzbilder unabhängig vom Katalog importieren.
        $result = self::import_default_images(
            HOLZKATALOG_PLUGIN_DIR . 'data/images/'
        );

        if (is_wp_error($result)) {
            error_log(
                'Holzkatalog Bilderimport: '
                    . $result->get_error_message()
            );
        }

        // Fehlende Zusatzdateien anlegen.
        $files = [
            'overrides.json' => ['items' => []],
            'images.json'    => ['items' => []],
            'fundorte.json'  => ['items' => []]
        ];

        foreach ($files as $filename => $default) {
            $path = $base . $filename;

            if (!file_exists($path)) {
                self::write_json($path, $default);
            }
        }

        // Gemeinde-GeoJSON bereitstellen.
        $result = self::download_gemeinden_json();

        if (is_wp_error($result)) {
            error_log(
                'Holzkatalog Gemeinde-Archiv: '
                    . $result->get_error_message()
            );
        }


        // Waldgebiete bereitstellen.
        $result = self::download_waldgebiete_zip();

        if (is_wp_error($result)) {
            error_log(
                'Holzkatalog Waldgebiete: '
                    . $result->get_error_message()
            );
        }
    }
    /**
     * Lädt die Waldgebiete von GitHub und installiert
     * die einzelnen AGS-GeoJSON-Dateien.
     *
     * Die Installation erfolgt nur einmal.
     *
     * @return true|WP_Error
     */

    public static function download_waldgebiete_zip()
    {
        $base = self::directory();

        $target = $base . 'data/waldgebiete-deutschland/';
        $marker = $target . '.installed';

        // Bereits installiert?
        if (file_exists($marker)) {
            return true;
        }

        wp_mkdir_p($target);

        // ZIP aus dem aktuellen main-Branch laden.
        $url = 'https://raw.githubusercontent.com/AppWerft/holzarten-katalog/main/waldgebiete-deutschland.zip';

        $zip_file = download_url($url, 300);

        if (is_wp_error($zip_file)) {
            return $zip_file;
        }

        if (!class_exists('ZipArchive')) {
            @unlink($zip_file);

            return new WP_Error(
                'zip_unavailable',
                'Die PHP-Erweiterung ZipArchive ist nicht verfügbar.'
            );
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zip_file);

        if ($opened !== true) {
            @unlink($zip_file);

            return new WP_Error(
                'zip_open_failed',
                'Das Waldgebiete-Archiv konnte nicht geöffnet werden.'
            );
        }

        // Temporäres Installationsverzeichnis.
        $temp = trailingslashit(get_temp_dir())
            . 'hk-wald-' . wp_generate_password(12, false, false) . '/';

        wp_mkdir_p($temp);

        $count = 0;
        $errors = [];

        // Nur gültige AGS-Dateien übernehmen.
        for ($i = 0; $i < $zip->numFiles; $i++) {

            $entry = $zip->getNameIndex($i);

            if (!$entry) {
                continue;
            }

            // Nur Dateinamen auswerten.
            $filename = basename(str_replace('\\', '/', $entry));

            if (!preg_match('/^\d{8}\.geojson$/D', $filename)) {
                continue;
            }

            // Zieldatei direkt mit .json-Endung anlegen.
            $new_filename = preg_replace('/\.geojson$/i', '.json', $filename);

            $input = $zip->getStream($entry);

            if (!$input) {
                $errors[] = $filename;
                continue;
            }

            $output = fopen($temp . $new_filename, 'wb');

            if (!$output) {
                fclose($input);
                $errors[] = $filename;
                continue;
            }

            $copied = stream_copy_to_stream($input, $output);

            fclose($input);
            fclose($output);

            if ($copied === false) {
                @unlink($temp . $new_filename);
                $errors[] = $filename;
                continue;
            }
            $count++;
        }

        $zip->close();
        @unlink($zip_file);

        // Keine oder unvollständig lesbare Daten?
        if ($count === 0 || !empty($errors)) {

            foreach (glob($temp . '*') ?: [] as $file) {
                @unlink($file);
            }

            @rmdir($temp);

            return new WP_Error(
                'wald_import_failed',
                sprintf(
                    'Waldgebiete konnten nicht vollständig installiert werden. Gefunden: %d, Fehler: %d.',
                    $count,
                    count($errors)
                )
            );
        }

        // Dateien ins endgültige Verzeichnis verschieben.
        foreach (glob($temp . '*.json') ?: [] as $file) {
            $filename = basename($file);
            $destination = $target . $filename;

            if (!copy($file, $destination)) {
                $errors[] = $filename;
                continue;
            }

            @unlink($file);
        }

        @rmdir($temp);

        if (!empty($errors)) {
            return new WP_Error(
                'wald_move_failed',
                'Einige Waldgebietsdateien konnten nicht verschoben werden.'
            );
        }
        // GeoJSON-Dateien in JSON umbenennen.
        foreach (glob($target . '*.geojson') ?: [] as $file) {

            $new_file = substr($file, 0, -8) . '.json';

            if (!rename($file, $new_file)) {
                return new WP_Error(
                    'wald_rename_failed',
                    'Datei konnte nicht umbenannt werden: ' . basename($file)
                );
            }
        }
        // Installation markieren.
        file_put_contents(
            $marker,
            wp_json_encode([
                'installed' => current_time('mysql'),
                'files'     => $count
            ])
        );

        return true;
    }

    /**
     * Importiert den mitgelieferten Initialbestand aus dem Plugin-Verzeichnis.
     */
    public static function import_defaults($source)
    {
        $source = trailingslashit($source);
        $target = self::directory();

        if (!is_dir($source)) {
            return new WP_Error(
                'defaults_directory',
                'Das Datenverzeichnis wurde nicht gefunden: ' . $source
            );
        }

        // JSON-Dateien übernehmen.
        foreach (['catalog.json', 'overrides.json', 'images.json'] as $filename) {
            $source_file = $source . $filename;
            $target_file = $target . $filename;

            if (file_exists($source_file)) {
                if (!copy($source_file, $target_file)) {
                    return new WP_Error(
                        'defaults_copy',
                        'Die Datei konnte nicht importiert werden: ' . $filename
                    );
                }
            }
        }

        // Bilder übernehmen.
        // Mitgelieferte Holzbilder übernehmen.
        $source_images = $source . 'images/';
        $target_images = $target . 'data/' . self::WOOD_IMAGE_DIR;

        if (is_dir($source_images)) {
            wp_mkdir_p($target_images);

            $files = scandir($source_images);

            if ($files === false) {
                return new WP_Error(
                    'defaults_images',
                    'Das Bilderverzeichnis konnte nicht gelesen werden.'
                );
            }

            foreach ($files as $filename) {
                if ($filename === '.' || $filename === '..') {
                    continue;
                }

                $source_file = $source_images . $filename;
                $target_file = $target_images . $filename;

                if (is_file($source_file) && !file_exists($target_file)) {
                    if (!copy($source_file, $target_file)) {
                        return new WP_Error(
                            'defaults_image_copy',
                            'Ein Bild konnte nicht importiert werden: ' . $filename
                        );
                    }
                }
            }
        }
        return true;
    }
    /**
     * Übernimmt mitgelieferte Holzbilder.
     * Vorhandene Bilder werden nicht überschrieben.
     */
    public static function import_default_images($source)
    {
        $source = trailingslashit($source);
        $target = self::wood_image_directory();

        if (!is_dir($source)) {
            return new WP_Error(
                'defaults_images_directory',
                'Das Bilderverzeichnis wurde nicht gefunden: ' . $source
            );
        }

        if (!wp_mkdir_p($target)) {
            return new WP_Error(
                'defaults_images_target',
                'Das Zielverzeichnis konnte nicht angelegt werden.'
            );
        }

        $files = scandir($source);

        if ($files === false) {
            return new WP_Error(
                'defaults_images',
                'Das Bilderverzeichnis konnte nicht gelesen werden.'
            );
        }

        foreach ($files as $filename) {
            if ($filename === '.' || $filename === '..') {
                continue;
            }

            $source_file = $source . $filename;
            $target_file = $target . $filename;

            if (
                is_file($source_file)
                && !file_exists($target_file)
            ) {
                if (!copy($source_file, $target_file)) {
                    return new WP_Error(
                        'defaults_image_copy',
                        'Ein Bild konnte nicht importiert werden: ' . $filename
                    );
                }
            }
        }

        return true;
    }
    /**
     * URL eines Holzbildes zurückgeben.
     */
    public static function image_url($filename)
    {
        if (empty($filename)) {
            return '';
        }

        $upload = wp_upload_dir();

        return trailingslashit($upload['baseurl'])
            . 'holzarten-daten/data/' . self::WOOD_IMAGE_DIR
            . rawurlencode($filename);
    }
    public static function tree_image_url($filename)
    {
        if (empty($filename)) {
            return '';
        }

        $upload = wp_upload_dir();

        return trailingslashit($upload['baseurl'])
            . 'holzarten-daten/data/' . self::TREE_IMAGE_DIR
            . rawurlencode($filename);
    }


    public static function import_archive(
        $archive_path,
        $preserve_manual = true
    ) {
        // Grenzen gegen übergroße Archive und ZIP-Bomben.
        $max_archive_size = 50 * MB_IN_BYTES;
        $max_total_size   = 100 * MB_IN_BYTES;
        $max_entry_size   = 20 * MB_IN_BYTES;
        $max_json_size    = 10 * MB_IN_BYTES;
        $max_entries      = 1000;

        if (!class_exists('ZipArchive')) {
            return new WP_Error(
                'zip_missing',
                'Die PHP-Erweiterung ZipArchive ist nicht verfügbar.'
            );
        }

        if (
            !is_file($archive_path)
            || !is_readable($archive_path)
            || filesize($archive_path) === false
            || filesize($archive_path) > $max_archive_size
        ) {
            return new WP_Error(
                'archive_missing',
                'Die ZIP-Datei fehlt, ist nicht lesbar oder überschreitet die zulässige Größe.'
            );
        }

        $zip = new ZipArchive();
        $opened = $zip->open($archive_path);

        if ($opened !== true) {
            return new WP_Error(
                'zip_open',
                'Das ZIP-Archiv konnte nicht geöffnet werden.'
            );
        }

        if ($zip->numFiles < 1 || $zip->numFiles > $max_entries) {
            $zip->close();

            return new WP_Error(
                'zip_entries',
                'Das ZIP-Archiv enthält keine Dateien oder zu viele Einträge.'
            );
        }

        /*
     * Zuerst das komplette Archiv prüfen und alle erlaubten Inhalte
     * einlesen. Vor Abschluss dieser Prüfung wird nichts gespeichert.
     */
        $allowed_json = [
            'catalog.json',
            'overrides.json',
            'images.json',
        ];

        $image_directories = [
            'images/'     => self::WOOD_IMAGE_DIR,
            'holzbilder/' => self::WOOD_IMAGE_DIR,
            'baumbilder/' => self::TREE_IMAGE_DIR,
        ];

        $json_data = [];
        $images = [];
        $seen_names = [];
        $total_size = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $filename = $zip->getNameIndex($i);

            if (
                $stat === false
                || $filename === false
                || !isset($stat['size'])
                || !is_int($stat['size'])
                || $stat['size'] < 0
            ) {
                $zip->close();

                return new WP_Error(
                    'zip_entry_invalid',
                    'Ein Eintrag im ZIP-Archiv ist ungültig.'
                );
            }

            // Doppelte Namen können Dateien im Archiv gezielt überschreiben.
            $normalized_name = strtolower($filename);

            if (isset($seen_names[$normalized_name])) {
                $zip->close();

                return new WP_Error(
                    'zip_duplicate',
                    'Das ZIP-Archiv enthält doppelte Dateinamen.'
                );
            }

            $seen_names[$normalized_name] = true;

            // Symlinks im ZIP-Archiv grundsätzlich ablehnen.
            if (method_exists($zip, 'getExternalAttributesIndex')) {
                $opsys = 0;
                $attributes = 0;

                if ($zip->getExternalAttributesIndex(
                    $i,
                    $opsys,
                    $attributes
                )) {
                    $file_type = ($attributes >> 16) & 0170000;

                    if ($file_type === 0120000) {
                        $zip->close();

                        return new WP_Error(
                            'zip_symlink',
                            'Das ZIP-Archiv enthält einen nicht erlaubten symbolischen Link.'
                        );
                    }
                }
            }

            $total_size += $stat['size'];

            if (
                $stat['size'] > $max_entry_size
                || $total_size > $max_total_size
            ) {
                $zip->close();

                return new WP_Error(
                    'zip_too_large',
                    'Das ZIP-Archiv oder ein einzelner Eintrag ist zu groß.'
                );
            }

            // Verzeichnis-Einträge nur für erlaubte Bildverzeichnisse.
            if (substr($filename, -1) === '/') {
                if (!isset($image_directories[$filename])) {
                    $zip->close();

                    return new WP_Error(
                        'zip_path',
                        'Das ZIP-Archiv enthält einen nicht erlaubten Verzeichnispfad.'
                    );
                }

                continue;
            }

            // JSON-Dateien prüfen und einlesen.
            if (in_array($filename, $allowed_json, true)) {
                if ($stat['size'] > $max_json_size) {
                    $zip->close();

                    return new WP_Error(
                        'json_too_large',
                        'Eine JSON-Datei im ZIP-Archiv ist zu groß.'
                    );
                }

                $content = $zip->getFromIndex($i);

                if ($content === false) {
                    $zip->close();

                    return new WP_Error(
                        'zip_read',
                        'Eine Datei im ZIP-Archiv konnte nicht gelesen werden.'
                    );
                }

                $data = json_decode($content, true);

                if (
                    json_last_error() !== JSON_ERROR_NONE
                    || !is_array($data)
                ) {
                    $zip->close();

                    return new WP_Error(
                        'json_invalid',
                        'Die Datei ' . $filename . ' im ZIP-Archiv ist ungültig.'
                    );
                }

                $json_data[$filename] = self::sanitize_import_data($data);
                continue;
            }

            // Bilder ausschließlich direkt in erlaubten Verzeichnissen erlauben.
            if (
                !preg_match(
                    '#^(images|holzbilder|baumbilder)/([^/]+)$#',
                    $filename,
                    $matches
                )
            ) {
                $zip->close();

                return new WP_Error(
                    'zip_path',
                    'Das ZIP-Archiv enthält einen nicht erlaubten Dateipfad.'
                );
            }

            $archive_dir = $matches[1] . '/';
            $image_name = $matches[2];
            $target_dir = $image_directories[$archive_dir];

            if (
                $image_name === ''
                || basename($image_name) !== $image_name
                || !preg_match(
                    '/^[A-Za-z0-9][A-Za-z0-9._-]{0,179}\.(?:jpe?g|png|webp)$/i',
                    $image_name
                )
            ) {
                $zip->close();

                return new WP_Error(
                    'image_name',
                    'Das Archiv enthält einen ungültigen Bilddateinamen.'
                );
            }

            if ($stat['size'] < 1) {
                $zip->close();

                return new WP_Error(
                    'image_empty',
                    'Das Archiv enthält eine leere Bilddatei.'
                );
            }

            $content = $zip->getFromIndex($i);

            if ($content === false) {
                $zip->close();

                return new WP_Error(
                    'image_read',
                    'Ein Bild im ZIP-Archiv konnte nicht gelesen werden.'
                );
            }

            if (!function_exists('getimagesizefromstring')) {
                $zip->close();

                return new WP_Error(
                    'image_validation_unavailable',
                    'Die Bildprüfung ist auf diesem Server nicht verfügbar.'
                );
            }

            $image_info = getimagesizefromstring($content);
            $extension = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));

            $allowed_mimes = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];

            if (
                $image_info === false
                || empty($image_info['mime'])
                || empty($image_info[0])
                || empty($image_info[1])
                || ($image_info[0] * $image_info[1]) > 40000000
                || !isset($allowed_mimes[$extension])
                || $image_info['mime'] !== $allowed_mimes[$extension]
            ) {
                $zip->close();

                return new WP_Error(
                    'image_type',
                    'Eine Datei ist kein gültiges JPEG-, PNG- oder WebP-Bild: '
                        . $image_name
                );
            }

            // Nach Bildverzeichnis getrennt sammeln.
            $images[$target_dir][$image_name] = $content;
        }

        $zip->close();

        // Die Katalogdatei ist zwingend erforderlich.
        if (
            !isset($json_data['catalog.json'])
            || !isset($json_data['catalog.json']['items'])
            || !is_array($json_data['catalog.json']['items'])
        ) {
            return new WP_Error(
                'catalog_invalid',
                'Die catalog.json fehlt oder hat eine falsche Struktur.'
            );
        }

        $catalog = $json_data['catalog.json'];

        // Alle Einträge müssen Arrays sein.
        foreach ($catalog['items'] as $item) {
            if (!is_array($item)) {
                return new WP_Error(
                    'catalog_item_invalid',
                    'Der Katalog enthält einen ungültigen Eintrag.'
                );
            }
        }

        // Bildreferenzen aller JSON-Dateien prüfen.
        foreach ($json_data as $json_file => $data) {
            $reference_error = self::validate_import_image_references($data);

            if (is_wp_error($reference_error)) {
                return $reference_error;
            }
        }

        // Vorhandene manuelle Felder anhand der ID sichern.
        if ($preserve_manual) {
            $existing_items = HOLZKATALOG_Catalog::get_all();
            $existing_by_id = [];

            foreach ($existing_items as $item) {
                if (!empty($item['id'])) {
                    $existing_by_id[$item['id']] = $item;
                }
            }

            foreach ($catalog['items'] as &$item) {
                if (
                    empty($item['id'])
                    || !isset($existing_by_id[$item['id']])
                ) {
                    continue;
                }

                $old = $existing_by_id[$item['id']];

                foreach (
                    ['image_file', 'baumimage_file', 'description', 'active']
                    as $field
                ) {
                    if (array_key_exists($field, $old)) {
                        $item[$field] = $old[$field];
                    }
                }
            }

            unset($item);

            // Beim manuellen Import werden Zusatzdateien nicht überschrieben.
            $json_data = [
                'catalog.json' => $catalog,
            ];
        }

        $base = self::directory();

        // Zielverzeichnisse sicherstellen.
        if (
            !wp_mkdir_p($base . 'data/' . self::WOOD_IMAGE_DIR)
            || !wp_mkdir_p($base . 'data/' . self::TREE_IMAGE_DIR)
            || !wp_mkdir_p($base . 'backups/')
        ) {
            return new WP_Error(
                'directory',
                'Das Datenverzeichnis konnte nicht angelegt werden.'
            );
        }

        // Vorhandene Daten vor einem manuellen Import sichern.
        if ($preserve_manual) {
            $backup = self::create_backup($base);

            if (is_wp_error($backup)) {
                return $backup;
            }
        }

        $filesystem = self::get_filesystem();

        if (is_wp_error($filesystem)) {
            return $filesystem;
        }

        // Erst nach vollständiger Archivprüfung werden Daten geschrieben.
        foreach ($json_data as $filename => $data) {
            if (!self::write_json($base . $filename, $data, $filesystem)) {
                return new WP_Error(
                    'write_json',
                    'Die Datei ' . $filename . ' konnte nicht gespeichert werden.'
                );
            }
        }

        // Bilder getrennt in den jeweiligen Verzeichnissen speichern.
        foreach ($images as $image_dir => $image_files) {
            foreach ($image_files as $image_name => $content) {
                $image_path = $base . 'data/' . $image_dir . $image_name;

                if (!$filesystem->put_contents(
                    $image_path,
                    $content,
                    FS_CHMOD_FILE
                )) {
                    return new WP_Error(
                        'image_write',
                        'Ein geprüftes Bild konnte nicht gespeichert werden: '
                            . $image_name
                    );
                }
            }
        }

        return true;
    }


    /**
     * Prüft Bildreferenzen in allen importierten JSON-Daten.
     */
    private static function validate_import_image_references($data)
    {
        if (!is_array($data)) {
            return true;
        }

        foreach ($data as $key => $value) {
            if (
                in_array($key, ['image_file', 'baumimage_file'], true)
                && $value !== ''
                && $value !== null
            ) {
                if (
                    !is_string($value)
                    || basename($value) !== $value
                    || !preg_match(
                        '/^[A-Za-z0-9][A-Za-z0-9._-]{0,179}\.(?:jpe?g|png|webp)$/i',
                        $value
                    )
                ) {
                    return new WP_Error(
                        'catalog_image_reference',
                        'Der Katalog enthält einen ungültigen Bilddateinamen.'
                    );
                }
            }

            $result = self::validate_import_image_references($value);

            if (is_wp_error($result)) {
                return $result;
            }
        }

        return true;
    }

    /**
     * Bereinigt rekursiv alle Textwerte aus importierten JSON-Dateien.
     */
    private static function sanitize_import_data($data, $key = '')
    {
        if (is_array($data)) {
            $clean = [];

            foreach ($data as $child_key => $value) {
                $clean[$child_key] = self::sanitize_import_data(
                    $value,
                    is_string($child_key) ? $child_key : ''
                );
            }

            return $clean;
        }

        if (!is_string($data)) {
            return $data;
        }

        $url_fields = [
            'image_source_url',
            'image_license_url',
            'url',
        ];

        if (in_array($key, $url_fields, true)) {
            return esc_url_raw($data);
        }

        $textarea_fields = [
            'description',
            'characteristics',
            'uses',
        ];

        if (in_array($key, $textarea_fields, true)) {
            return sanitize_textarea_field($data);
        }

        return sanitize_text_field($data);
    }



    /**
     * Sichert die vorhandenen Katalogdateien und Bilder.
     */
    private static function create_backup($base)
    {
        $backup_root = $base . 'backups/';

        $backup_name = 'import-' . gmdate('Ymd-His');
        $backup_dir = $backup_root . $backup_name . '/';

        $counter = 1;

        while (file_exists($backup_dir)) {
            $backup_dir = $backup_root
                . $backup_name . '-' . $counter . '/';

            $counter++;
        }

        if (!wp_mkdir_p($backup_dir)) {
            return new WP_Error(
                'backup_directory',
                'Das Backup-Verzeichnis konnte nicht angelegt werden.'
            );
        }

        // Vorhandene JSON-Dateien sichern.
        foreach (
            ['catalog.json', 'overrides.json', 'images.json']
            as $filename
        ) {
            $source = $base . $filename;

            if (
                file_exists($source)
                && !copy($source, $backup_dir . $filename)
            ) {
                return new WP_Error(
                    'backup_file',
                    'Die Datei ' . $filename . ' konnte nicht gesichert werden.'
                );
            }
        }

        // Beide Bildverzeichnisse sichern.
        $image_directories = [
            self::WOOD_IMAGE_DIR,
            self::TREE_IMAGE_DIR,
        ];

        foreach ($image_directories as $directory) {
            $image_dir = $base . 'data/' . $directory;

            if (!is_dir($image_dir)) {
                continue;
            }

            $backup_images = $backup_dir . 'data/' . $directory;

            if (!wp_mkdir_p($backup_images)) {
                return new WP_Error(
                    'backup_images',
                    'Das Backup-Verzeichnis für Bilder konnte nicht angelegt werden: '
                        . $directory
                );
            }

            $files = scandir($image_dir);

            if ($files === false) {
                return new WP_Error(
                    'backup_scan',
                    'Das Bilderverzeichnis konnte nicht gelesen werden: '
                        . $directory
                );
            }

            foreach ($files as $filename) {
                if ($filename === '.' || $filename === '..') {
                    continue;
                }

                $source = $image_dir . $filename;

                if (
                    is_file($source)
                    && !copy($source, $backup_images . $filename)
                ) {
                    return new WP_Error(
                        'backup_image',
                        'Ein vorhandenes Bild konnte nicht gesichert werden: '
                            . $filename
                    );
                }
            }
        }

        return true;
    }


    public static function read_json($filename)
    {
        $path = self::directory() . $filename;

        if (!file_exists($path)) {
            return null;
        }

        $json = file_get_contents($path);
        $data = json_decode($json, true);

        return json_last_error() === JSON_ERROR_NONE
            ? $data
            : null;
    }
}
