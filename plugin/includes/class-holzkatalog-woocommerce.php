<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_WooCommerce
{
    /**
     * Globales WooCommerce-Attribut.
     */
    private const ATTRIBUTE_NAME = 'Holzart';
    private const ATTRIBUTE_SLUG = 'holzart';

    /**
     * Singleton.
     */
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
        error_log('HOLZKATALOG_WooCommerce::construct');
        add_action(
            'woocommerce_after_register_taxonomy',
            function () {
                error_log(
                    'HK: Nach Taxonomie-Registrierung: ' .
                        (taxonomy_exists('pa_holzart') ? 'JA' : 'NEIN')
                );
            }
        );
        // Erst nach Initialisierung von WooCommerce starten.
        add_action(
            'woocommerce_init',
            [$this, 'register_attribute']
        );

        // Synchronisierung im Admin-Menü.
        add_action(
            'admin_post_hk_sync_woocommerce',
            [$this, 'handle_sync']
        );

        // Bildinformationen für Variationen bereitstellen.
        add_filter(
            'woocommerce_available_variation',
            [$this, 'add_variation_image_data'],
            10,
            3
        );
        add_action(
            'woocommerce_after_register_taxonomy',
            [$this, 'maybe_sync_pending'],
            20
        );
        // Holzart-Auswahl im Produkteditor
        add_action(
            'woocommerce_product_options_general_product_data',
            [$this, 'add_holzart_field']
        );

        // Holzart-Zuordnung speichern
        add_action(
            'woocommerce_admin_process_product_object',
            [$this, 'save_holzart_field']
        );
        add_action(
            'woocommerce_product_options_general_product_data',
            [HOLZKATALOG_MakingOf::class, 'add_making_of_field']
        );

        add_action(
            'woocommerce_admin_process_product_object',
            [HOLZKATALOG_MakingOf::class, 'save_making_of_field']
        );
    }
    /**
     * Synchronisierung für den nächsten Admin-Aufruf vormerken.
     */
    public static function schedule_sync()
    {
        update_option('hk_wc_sync_pending', 1, false);
    }

    /**
     * Vorgemerkte Synchronisierung ausführen.
     */
    public function maybe_sync_pending()
    {

        error_log(
            'HK: maybe_sync_pending aufgerufen; pending=' .
                (get_option('hk_wc_sync_pending') ? 'JA' : 'NEIN')
        );

        if (!get_option('hk_wc_sync_pending')) {
            return;
        }
        if (!get_option('hk_wc_sync_pending')) {
            return;
        }

        if (!class_exists('WooCommerce')) {
            return;
        }


        // WooCommerce muss die Taxonomie bereits registriert haben.
        if (!taxonomy_exists('pa_holzart')) {
            return;
        }

        $result = $this->sync_attributes();

        // Auftrag nur bei erfolgreicher Synchronisierung löschen.
        if (is_array($result)) {
            delete_option('hk_wc_sync_pending');
        }
    }

    /**
     * Globales Produktattribut anlegen.
     */
    public function register_attribute()
    {
        error_log(
            'HK: register_attribute() BACKTRACE: ' .
                wp_debug_backtrace_summary()
        );

        if (!function_exists('wc_create_attribute')) {
            error_log('HK: wc_create_attribute() nicht verfügbar');
            return;
        }

        $attributes = wc_get_attribute_taxonomies();

        error_log(
            'HK: Attribute vor Registrierung: ' .
                print_r($attributes, true)
        );

        $attribute_id = wc_attribute_taxonomy_id_by_name(
            self::ATTRIBUTE_SLUG
        );
        error_log('HK: Attribut-ID: ' . $attribute_id);
        error_log('HK: Anzahl gefundener Attribute: ' . count(wc_get_attribute_taxonomies()));
        if (!$attribute_id) {
            $result = wc_create_attribute([
                'name'         => self::ATTRIBUTE_NAME,
                'slug'         => self::ATTRIBUTE_SLUG,
                'type'         => 'select',
                'order_by'     => 'menu_order',
                'has_archives' => false,
            ]);

            if (is_wp_error($result)) {
                error_log(
                    'HK: Attributfehler: ' .
                        $result->get_error_message()
                );
                return;
            }

            error_log('HK: Attribut angelegt, ID: ' . $result);

            delete_transient('wc_attribute_taxonomies');
        }
    }


    /**
     * Holzarten-Bild in die Mediathek übernehmen
     * und als WooCommerce-Term-Bild speichern.
     */
    private function sync_term_image($term_id, $image_file)
    {
        if (empty($image_file)) {
            return;
        }
        $filename = basename($image_file);
        // Quelldatei im Holzarten-Verzeichnis.
        $source = trailingslashit(
            HOLZKATALOG_Storage::directory()
        ) . 'images/' . $filename;

        if (!file_exists($source)) {
            return;
        }

        // Prüfen, ob dieses Bild bereits importiert wurde.
        $attachments = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_hk_source_image_file',
            'meta_value'     => $filename,
        ]);

        if (!empty($attachments)) {

            $attachment_id = (int) $attachments[0];
        } else {

            // Dateityp prüfen.
            $filetype = wp_check_filetype($filename);

            if (
                empty($filetype['type']) ||
                strpos($filetype['type'], 'image/') !== 0
            ) {
                return;
            }

            // Mediathek-Eintrag erstellen.
            $attachment_id = wp_insert_attachment(
                [
                    'post_mime_type' => $filetype['type'],
                    'post_title'     => pathinfo(
                        $filename,
                        PATHINFO_FILENAME
                    ),
                    'post_status'    => 'inherit',
                ],
                $source
            );

            if (is_wp_error($attachment_id)) {
                return;
            }

            $size = getimagesize($source);

            wp_update_attachment_metadata(
                $attachment_id,
                [
                    'width'  => $size[0],
                    'height' => $size[1],
                    'file'   => _wp_relative_upload_path($source),
                ]
            );
            // Ursprungsdatei merken, um Duplikate zu vermeiden.
            update_post_meta(
                $attachment_id,
                '_hk_source_image_file',
                $filename
            );
        }

        // WooCommerce-Term-Bild zuweisen.
        update_term_meta(
            $term_id,
            'thumbnail_id',
            $attachment_id
        );
    }

    /**
     * Holzarten aus dem Katalog synchronisieren.
     */
    public function sync_attributes()
    {
        if (!function_exists('wc_get_attribute_taxonomies')) {
            return new WP_Error(
                'woocommerce_missing',
                'WooCommerce ist nicht verfügbar.'
            );
        }

        $attribute_id = wc_attribute_taxonomy_id_by_name(
            self::ATTRIBUTE_SLUG
        );

        if (!$attribute_id) {
            $this->register_attribute();

            $attribute_id = wc_attribute_taxonomy_id_by_name(
                self::ATTRIBUTE_SLUG
            );
        }

        if (!$attribute_id) {
            return new WP_Error(
                'attribute_missing',
                'Das WooCommerce-Attribut konnte nicht angelegt werden.'
            );
        }

        $taxonomy = wc_attribute_taxonomy_name(
            self::ATTRIBUTE_SLUG
        );

        if (!taxonomy_exists($taxonomy)) {
            return new WP_Error(
                'taxonomy_missing',
                'Die Holzarten-Taxonomie ist noch nicht verfügbar. Bitte die Synchronisierung erneut starten.'
            );
        }

        $items = HOLZKATALOG_Catalog::get_all();

        $created = 0;
        $updated = 0;

        foreach ($items as $item) {

            if (empty($item['active'])) {
                continue;
            }

            $name = trim($item['name_de'] ?? '');

            if ($name === '') {
                continue;
            }

            $slug = sanitize_title($name);

            $term = get_term_by('slug', $slug, $taxonomy);

            if (!$term) {

                $result = wp_insert_term(
                    $name,
                    $taxonomy,
                    ['slug' => $slug]
                );

                if (is_wp_error($result)) {
                    error_log(
                        'HK: Fehler beim Anlegen von "' . $name . '": ' .
                            $result->get_error_message()
                    );
                    continue;
                }

                $term_id = $result['term_id'];
                $created++;
            } else {

                $term_id = $term->term_id;

                if ($term->name !== $name) {
                    wp_update_term(
                        $term_id,
                        $taxonomy,
                        ['name' => $name]
                    );
                }

                $updated++;
            }

            // Term-Metadaten aktualisieren.
            update_term_meta(
                $term_id,
                'hk_name_latein',
                $item['name_latein'] ?? ''
            );

            update_term_meta(
                $term_id,
                'hk_code',
                $item['code'] ?? ''
            );

            update_term_meta(
                $term_id,
                'hk_image_file',
                $item['image_file'] ?? ''
            );
            // Bild in die Mediathek übernehmen und zuweisen.
            $this->sync_term_image(
                $term_id,
                $item['image_file'] ?? ''
            );
        }

        return [
            'created' => $created,
            'updated' => $updated,
        ];
    }

    /**
     * Holzarten-Bild eines Produkts ausgeben.
     */
    public static function get_product_holzart_image($product_id)
    {
        $product = wc_get_product($product_id);

        if (!$product) {
            return '';
        }

        $terms = get_the_terms(
            $product_id,
            'pa_holzart'
        );

        if (empty($terms) || is_wp_error($terms)) {
            return '';
        }

        $term = reset($terms);

        $image_id = get_term_meta(
            $term->term_id,
            'thumbnail_id',
            true
        );

        if (!$image_id) {
            return '';
        }

        return wp_get_attachment_image(
            $image_id,
            'medium',
            false,
            [
                'class' => 'hk-holzart-image',
                'alt'   => $term->name,
            ]
        );
    }


    /**
     * Synchronisierung über Admin-Aktion starten.
     */
    public function handle_sync()

    {
        error_log('HK: handle_sync() gestartet');

        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }

        check_admin_referer(
            'hk_sync_woocommerce',
            'hk_sync_nonce'
        );

        $result = $this->sync_attributes();

        error_log('HK: sync_attributes Ergebnis: ' . print_r($result, true));

        if (is_wp_error($result)) {
            error_log('HK: Synchronisierungsfehler: ' . $result->get_error_message());
            wp_die(esc_html($result->get_error_message()));
        }

        // Rest unverändert
        if (!current_user_can('manage_options')) {
            wp_die('Keine Berechtigung.');
        }
        check_admin_referer(
            'hk_sync_woocommerce',
            'hk_sync_nonce'
        );
        $result = $this->sync_attributes();
        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()));
        }
        $url = admin_url(
            'admin.php?page=holzarten-katalog'
        );

        wp_safe_redirect(
            add_query_arg([
                'wc_synced'  => 1,
                'wc_created' => $result['created'],
                'wc_updated' => $result['updated'],
            ], $url)
        );

        exit;
    }

    /**
     * Bildinformationen an WooCommerce-Variationen übergeben.
     */
    public function add_variation_image_data(
        $variation_data,
        $product,
        $variation
    ) {
        $attributes = $variation->get_attributes();

        $holzart_slug = $attributes['pa_' . self::ATTRIBUTE_SLUG] ?? '';

        if ($holzart_slug === '') {
            return $variation_data;
        }

        $taxonomy = wc_attribute_taxonomy_name(
            self::ATTRIBUTE_SLUG
        );

        $term = get_term_by(
            'slug',
            $holzart_slug,
            $taxonomy
        );

        if (!$term || is_wp_error($term)) {
            return $variation_data;
        }

        $items = HOLZKATALOG_Catalog::get_all();

        foreach ($items as $item) {

            if (
                sanitize_title($item['name_de'] ?? '')
                !== $term->slug
            ) {
                continue;
            }

            $image_file = $item['image_file'] ?? '';

            if ($image_file !== '') {

                $upload = wp_upload_dir();

                $image_url = trailingslashit(
                    $upload['baseurl']
                ) . 'holzarten-daten/images/'
                    . rawurlencode(basename($image_file));

                $variation_data['hk_image_url'] = esc_url(
                    $image_url
                );
            }

            break;
        }

        return $variation_data;
    }
    /**
     * Holzart-Auswahl im WooCommerce-Produkteditor.
     */
    public function add_holzart_field(): void
    {
        global $post;

        if (!$post || !isset($post->ID)) {
            return;
        }

        $terms = get_terms([
            'taxonomy'   => 'pa_holzart',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);

        if (is_wp_error($terms)) {
            return;
        }

        $options = [
            '' => 'Holzart auswählen',
        ];

        foreach ($terms as $term) {
            $options[$term->term_id] = $term->name;
        }

        $selected = wp_get_object_terms(
            $post->ID,
            'pa_holzart',
            ['fields' => 'ids']
        );

        woocommerce_wp_select([
            'id'          => '_hk_holzart_id',
            'label'       => 'Holzart',
            'description' => 'Holzart dieser Urne auswählen.',
            'desc_tip'    => true,
            'options'     => $options,
            'value'       => (
                !is_wp_error($selected) && !empty($selected)
            ) ? $selected[0] : '',
        ]);
    }
    /**
     * Holzart-Zuordnung speichern.
     */
    public function save_holzart_field(WC_Product $product): void
    {
        $holzart_id = isset($_POST['_hk_holzart_id'])
            ? absint(wp_unslash($_POST['_hk_holzart_id']))
            : 0;

        if ($holzart_id) {
            $term = get_term($holzart_id, 'pa_holzart');

            if ($term && !is_wp_error($term)) {
                wp_set_object_terms(
                    $product->get_id(),
                    [$holzart_id],
                    'pa_holzart',
                    false
                );
                return;
            }
        }

        wp_set_object_terms(
            $product->get_id(),
            [],
            'pa_holzart',
            false
        );
    }
}
