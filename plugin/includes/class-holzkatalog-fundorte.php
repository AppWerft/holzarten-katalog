<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Fundorte
{
    private const FILE = 'fundorte.json';
   
    
    /**
     * Alle Fundorte laden.
     */
    public static function get_all()
{
    $data = HOLZKATALOG_Storage::read_json(self::FILE);

    if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
        return [];
    }

    $items = array_values($data['items']);

    $home_url = home_url();
    $home_host = wp_parse_url($home_url, PHP_URL_HOST);

    foreach ($items as &$item) {
        foreach ($item as &$value) {
            if (
                is_string($value) &&
                filter_var($value, FILTER_VALIDATE_URL)
            ) {
                $url_host = wp_parse_url($value, PHP_URL_HOST);

                if ($url_host === $home_host) {
                    $value = wp_make_link_relative($value);
                }
            }
        }
        unset($value);
    }
    unset($item);

    return $items;
}

    /**
     * Einzelnen Fundort anhand seiner ID laden.
     */
    public static function get($id)
    {
        foreach (self::get_all() as $item) {
            if ((string) ($item['id'] ?? '') === (string) $id) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Fundort neu anlegen oder aktualisieren.
     */
    public static function save($item)
    {
        if (!is_array($item) || empty($item['name'])) {
            return false;
        }

        $items = self::get_all();

        $id = !empty($item['id'])
            ? sanitize_text_field($item['id'])
            : wp_generate_uuid4();

        $fundort = [
            'id'          => $id,
            'name'        => sanitize_text_field($item['name']),
            'description' => sanitize_textarea_field($item['description'] ?? ''),
            'streetview'  => esc_url_raw($item['streetview'] ?? ''),
            'lat'         => is_numeric($item['lat'] ?? null) ? (float) $item['lat'] : null,
            'lng'         => is_numeric($item['lng'] ?? null) ? (float) $item['lng'] : null,
            'zoom'        => absint($item['zoom'] ?? 13),
            'ags'         => is_array($item['ags'] ?? null)
                ? array_values(array_unique(array_map(
            'sanitize_text_field',
            $item['ags']
        )))
        : [],
        ];

        $found = false;

        foreach ($items as $index => $existing) {
            if ((string) ($existing['id'] ?? '') === $id) {
                $items[$index] = $fundort;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $items[] = $fundort;
        }

        $path = HOLZKATALOG_Storage::directory() . self::FILE;

        return HOLZKATALOG_Storage::write_json(
            $path,
            ['items' => $items]
        ) ? $id : false;
    }

    /**
     * Fundort löschen.
     */
    public static function delete($id)
    {
        $items = self::get_all();

        $filtered = array_filter($items, function ($item) use ($id) {
            return (string) ($item['id'] ?? '') !== (string) $id;
        });

        if (count($filtered) === count($items)) {
            return false;
        }

        $path = HOLZKATALOG_Storage::directory() . self::FILE;

        return HOLZKATALOG_Storage::write_json(
            $path,
            ['items' => array_values($filtered)]
        );
    }
}
