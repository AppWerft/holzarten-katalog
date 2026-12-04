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
        echo "// Produkte gleicher Herkunft";
        self::render_collection(self::get_products_by_origin($product_id), array_merge(
            $settings['common'],
            $settings['origin']
        ));


        // Produkte gleicher Holzart
        echo "// Produkte gleicher Holzart";
        self::render_collection(self::get_products_by_wood($product_id), array_merge(
            $settings['common'],
            $settings['wood']
        ));
    }

    private static function render_collection($products, $settings)
    {
        echo '<pre>';
        print_r($settings);
        echo '</pre>';

        if (empty($products)) {
            error_log('no products in render_collection');
            return;
        }
        self::render_section($products, $settings);
    }

    private static function get_products_by_origin($product_id)
    {

        error_log('Produkt-ID: ' . $product_id);

        $origin_id = get_post_meta($product_id, '_hk_fundort_id', true);
        global $wpdb;

        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*)
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = %s
         AND pm.meta_value = %s
         AND p.post_type = 'product'
         AND p.post_status = 'publish'
         AND p.ID != %d",
                '_hk_fundort_id',
                $origin_id,
                $product_id
            )
        );

        error_log('Weitere Produkte mit diesem Fundort: ' . $count);
        error_log('Fundort-ID: ' . print_r($origin_id, true));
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
        return array_filter(
            array_map('wc_get_product', $query->posts)
        );
    }

    /**
     * Rendert eine Produktsektion.
     *
     * @param WC_Product[] $products
     * @param array{
     *     headline?: string,
     *     cols?: int,
     *     image?: int,
     *     image_size?: int,
     *     name?: int
     * } $settings
     */
    private static function render_section(array $products, array $settings): void
    {
        if (empty($products)) {
            return;
        }

        $headline  = $settings['headline'] ?? '';
        $cols      = (int) ($settings['cols'] ?? 3);
        $image     = !empty($settings['image']);
        $imageSize = (int) ($settings['image_size'] ?? 100);
        $name      = !empty($settings['name']);
?>

        <section class="hk-related-products">

            <?php if ($headline) : ?>
                <h2><?php echo esc_html($headline); ?></h2>
            <?php endif; ?>

            <div class="hk-related-grid hk-cols-<?php echo $cols; ?>">

                <?php foreach ($products as $related_product) : ?>
                    <article class="hk-related-item">

                        <?php if ($image) : ?>
                            <?php echo $related_product->get_image([$imageSize, $imageSize]); ?>
                        <?php endif; ?>

                        <?php if ($name) : ?>
                            <h3><?php echo esc_html($related_product->get_name()); ?></h3>
                        <?php endif; ?>

                    </article>
                <?php endforeach; ?>

            </div>
        </section>

<?php
    }
}
