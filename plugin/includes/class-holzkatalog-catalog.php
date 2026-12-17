<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Catalog
{
    /**
     * Namensfelder aus dem JSON-Katalog für das Backend aufbereiten.
     */
    private static function format_names($value)
    {
        if (is_array($value)) {
            return implode(', ', array_filter(
                $value,
                function ($name) {
                    return is_string($name) && trim($name) !== '';
                }
            ));
        }

        return is_string($value) ? $value : '';
    }

    /**
     * Gesamten Katalog laden und Overrides anwenden.
     */
    public static function get_all()
    {
        $catalog = HOLZKATALOG_Storage::read_json('catalog.json');
        $overrides = HOLZKATALOG_Storage::read_json('overrides.json');

        $items = $catalog['items'] ?? [];
        $changes = $overrides['items'] ?? [];

        $result = [];

        foreach ($items as $item) {
            if (empty($item['id'])) {
                continue;
            }

            $id = $item['id'];

            if (
                isset($changes[$id]['deleted'])
                && $changes[$id]['deleted']
            ) {
                continue;
            }


            if (isset($changes[$id])) {
                $item = array_merge($item, $changes[$id]);
            }

            // ZIP-Datenmodell auf die Backend-Feldnamen abbilden.
            $item['name_de'] = self::format_names(
                $item['name_de'] ?? $item['german_names'] ?? []
            );

            $item['name_latin'] = self::format_names(
                $item['name_latin'] ?? $item['botanical_names'] ?? []
            );

            $item['code'] = self::format_names(
                $item['code'] ?? $item['codes'] ?? []
            );

            $result[$id] = $item;
        }

        // Manuell hinzugefügte Holzarten ergänzen.
        foreach ($changes as $id => $change) {
            if (
                !empty($change['custom'])
                && empty($change['deleted'])
            ) {
                $result[$id] = $change;
            }
        }

        return array_values($result);
    }

    /**
     * Einzelne Holzart anhand ihrer ID laden.
     */
    public static function get($id)
    {
        foreach (self::get_all() as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }


    /**
     * Holzart neu anlegen oder manuell bearbeiten.
     */
    public static function save($data, $id = null)
    {
        $overrides = HOLZKATALOG_Storage::read_json('overrides.json');

        if (!is_array($overrides)) {
            $overrides = ['items' => []];
        }

        if (
            !isset($overrides['items'])
            || !is_array($overrides['items'])
        ) {
            $overrides['items'] = [];
        }

        if (!$id) {
            $id = 'custom-' . wp_generate_uuid4();
        }

        $item = [
            'id' => sanitize_text_field($id),
            'name_de' => sanitize_text_field($data['name_de'] ?? ''),
            'name_latin' => sanitize_text_field($data['name_latin'] ?? ''),
            'code' => sanitize_text_field($data['code'] ?? ''),
            'description' => sanitize_textarea_field($data['description'] ?? ''),
            'active' => !empty($data['active']),
        ];

        // Vorhandenen Datensatz ermitteln.
        $current_item = self::get($id);

        // Holzbild: vorhandene Zuordnung erhalten.
        $existing_image = $overrides['items'][$id]['image_file']
            ?? ($current_item['image_file'] ?? '');

        if (array_key_exists('image_file', $data)) {
            if ($data['image_file'] !== '') {
                $item['image_file'] = sanitize_file_name($data['image_file']);
            } elseif ($existing_image !== '') {
                $item['image_file'] = $existing_image;
            }
        } elseif ($existing_image !== '') {
            $item['image_file'] = $existing_image;
        }

        // Baumbild: vorhandene Zuordnung erhalten.
        $existing_treeimage = $overrides['items'][$id]['baumimage_file']
            ?? ($current_item['baumimage_file'] ?? '');

        if (array_key_exists('baumimage_file', $data)) {
            if ($data['baumimage_file'] !== '') {
                $item['baumimage_file'] = sanitize_file_name($data['baumimage_file']);
            } elseif ($existing_treeimage !== '') {
                $item['baumimage_file'] = $existing_treeimage;
            }
        } elseif ($existing_treeimage !== '') {
            $item['baumimage_file'] = $existing_treeimage;
        }

        if ($item['name_de'] === '') {
            return new WP_Error(
                'missing_name',
                'Der deutsche Name darf nicht leer sein.'
            );
        }

        // Bei neuen Holzarten kennzeichnen wir den Datensatz.
        $catalog = HOLZKATALOG_Storage::read_json('catalog.json');
        $catalog_items = $catalog['items'] ?? [];

        $is_imported = false;

        foreach ($catalog_items as $catalog_item) {
            if (($catalog_item['id'] ?? '') === $id) {
                $is_imported = true;
                break;
            }
        }

        if (!$is_imported) {
            $item['custom'] = true;
        }

        $overrides['items'][$id] = $item;

        $path = HOLZKATALOG_Storage::directory() . 'overrides.json';

        if (!HOLZKATALOG_Storage::write_json($path, $overrides)) {
            return new WP_Error(
                'write_failed',
                'Die Holzart konnte nicht gespeichert werden.'
            );
        }

        return $id;
    }


    /**
     * Holzart löschen.
     *
     * Importierte Datensätze werden nur ausgeblendet.
     */
    public static function delete($id)
    {
        $overrides = HOLZKATALOG_Storage::read_json('overrides.json');

        if (!is_array($overrides)) {
            $overrides = ['items' => []];
        }

        if (
            !isset($overrides['items'])
            || !is_array($overrides['items'])
        ) {
            $overrides['items'] = [];
        }

        $catalog = HOLZKATALOG_Storage::read_json('catalog.json');
        $catalog_items = $catalog['items'] ?? [];

        $is_imported = false;

        foreach ($catalog_items as $item) {
            if (($item['id'] ?? '') === $id) {
                $is_imported = true;
                break;
            }
        }

        if ($is_imported) {
            $overrides['items'][$id] = [
                'id' => $id,
                'deleted' => true,
            ];
        } else {
            unset($overrides['items'][$id]);
        }

        $path = HOLZKATALOG_Storage::directory() . 'overrides.json';

        if (!HOLZKATALOG_Storage::write_json($path, $overrides)) {
            return new WP_Error(
                'write_failed',
                'Die Holzart konnte nicht gelöscht werden.'
            );
        }
        return true;
    }
    /**
     * Aktiv-Status einer Holzart ändern.
     */
    public static function set_active($id, $active)
    {
        $overrides = HOLZKATALOG_Storage::read_json('overrides.json');

        if (!is_array($overrides)) {
            $overrides = ['items' => []];
        }

        if (
            !isset($overrides['items'])
            || !is_array($overrides['items'])
        ) {
            $overrides['items'] = [];
        }

        $item = self::get($id);

        if (!is_array($item)) {
            return new WP_Error(
                'item_not_found',
                'Die Holzart wurde nicht gefunden.'
            );
        }

        $change = $overrides['items'][$id] ?? [];


        $change = array_merge($item, $change);
        $change['active'] = (bool) $active;

        $overrides['items'][$id] = $change;

        $path = HOLZKATALOG_Storage::directory() . 'overrides.json';

        if (!HOLZKATALOG_Storage::write_json($path, $overrides)) {
            return new WP_Error(
                'write_failed',
                'Der Status konnte nicht gespeichert werden.'
            );
        }

        if (class_exists('HOLZKATALOG_WooCommerce')) {
            HOLZKATALOG_WooCommerce::schedule_sync();
        }

        return true;
    }
}
