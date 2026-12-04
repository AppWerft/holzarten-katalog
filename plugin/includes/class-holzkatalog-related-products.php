<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Ausgabe ähnlicher Produkte auf der Produktdetailseite
 */
class HOLZKATALOG_Related_Products
{
    private static $instance = null;

    private $settings = [];

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->settings = get_option('hk_related_settings', []);
        add_action(
            'woocommerce_after_single_product_summary',
            [$this, 'render'],
            15
        );
    }

    public function render()
    {
        global $product;

        if (!$product instanceof WC_Product) {
            error_log('$product ist kein WC_Product');
            return;
        }

        $product_id = $product->get_id();

        // Bestimmung der Holzart
        $wood = wp_get_post_terms(
            $product_id,
            'pa_holzart',
            ['fields' => 'ids']
        );

        // Bestimmung des Fundortes
        $origin_id = get_post_meta(
            $product_id,
            '_hk_fundort_id',
            true
        );
     //   error_log('Produkt-ID: ' . $product_id);
     //   error_log('Holzart-Term-IDs: ' . print_r($wood, true));
     //   error_log('Fundort-ID: ' . print_r($origin_id, true));
        $settings = wp_parse_args(
            get_option(HOLZKATALOG_OPTIONS::RELATED_SETTINGS, []),
            [
                'origin' => [
                    'headline'   => 'Weitere Produkte aus diesem Fundort',
                    'name'       => 1,
                    'image'      => 1,
                    'image_size' => 100,
                ],
                'wood' => [
                    'headline'   => 'Weitere Produkte aus dieser Holzart',
                    'name'       => 1,
                    'image'      => 1,
                    'image_size' => 100,
                ],
                'common' => [
                    'cols' => 3,
                    'card' => 0,
                ],
            ]
        );
        // Produkte gleicher Herkunft

        $products = self::get_products_by_origin($product_id);

        print_r($products);
        $section_settings = array_merge(
            $settings['common'],
            $settings['origin']
        );

        self::render_collection($products, $section_settings);


        // Produkte gleicher Holzart
        $products = self::get_products_by_wood($product_id);
        print_r($products);
        $section_settings = array_merge(
            $settings['common'],
            $settings['wood']
        );

        self::render_collection($products, $section_settings);
        $all_products = get_posts([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'numberposts'    => -1,
        ]);

        foreach ($all_products as $item) {
            error_log(
                'Produkt ' . $item->ID . ': ' .
                    print_r(
                        get_post_meta($item->ID, '_hk_fundort_id', true),
                        true
                    )
            );
        }
    }
    /*
    Array ( 
        [origin] => Array ( 
            [headline] => Weitere Urnen aus diesem Fundort 
            [name] => 1 
            [image] => 1 
            [image_size] => 189 ) 
        [wood] => Array ( 
            [headline] => Weitere Urnen aus diesem Holz 
            [name] => 1 
            [image] => 1 
            [image_size] => 189 ) 
        [common] => Array ( 
            [cols] => 6 
            [card] => 0 ) )
    */
    private static function render_collection($products, $settings)
    {
        if (empty($products)) {
            return;
        }
        $template = HOLZKATALOG_PLUGIN_DIR . 'templates/frontend/related-products.php';
        if (file_exists($template)) {
            include $template;
        }
    }
    private static function get_products_by_origin($product_id)
    {
        $origin_id = get_post_meta(
            $product_id,
            '_hk_fundort_id',
            true
        );

        if (!$origin_id) {
            return [];
        }

        $query = new WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'post__not_in'   => [$product_id],
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'     => '_hk_fundort_id',
                    'value'   => $origin_id,
                    'compare' => '=',
                ],
            ],
        ]);
       // error_log('Origin Query: ' . print_r($query->request, true));
       // error_log('Origin Treffer: ' . print_r($query->posts, true));
        return array_filter(
            array_map('wc_get_product', $query->posts)
        );
    }

    private static function get_products_by_wood($product_id)
    {
        $taxonomy = HOLZKATALOG_ATTRIBUTES::PA_HOLZART;

        $terms = get_the_terms($product_id, $taxonomy);

        if (empty($terms) || is_wp_error($terms)) {
            return [];
        }

        $term_ids = wp_list_pluck($terms, 'term_id');

        $query = new WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'post__not_in'   => [$product_id],
            'fields'         => 'ids',
            'tax_query'      => [
                [
                    'taxonomy' => $taxonomy,
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                    'operator' => 'IN',
                ],
            ],
        ]);
      //  error_log('Wood Query: ' . $query->request);
      //  error_log('Wood Treffer: ' . print_r($query->posts, true));
        return array_filter(
            array_map('wc_get_product', $query->posts)
        );
    }
}
