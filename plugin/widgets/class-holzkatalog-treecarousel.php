<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Tree_Carousel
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

       
    }
public static function shortcode(array $atts): string
    {
        $atts = shortcode_atts([], $atts, 'hk_baumkarusell');
        return self::render();
    }
    /**
     * Baumkarussell ausgeben.
     */
    public static function render($atts = [])
    {
        $items = HOLZKATALOG_Catalog::get_all();

        $atts = shortcode_atts([
            'style' => 'default',
        ], $atts, 'hk_baumkarussell');

        $style = sanitize_html_class($atts['style']);


        // Nur aktive Holzarten mit Baumbild berücksichtigen.
        $trees = array_filter($items, function ($item) {
            return !empty($item['active'])
                && !empty($item['baumimage_file'])
                && !empty($item['name_de']);
        });

        if (empty($trees)) {
            return '';
        }
        $products = wc_get_products([
            'status' => 'publish',
            'limit'  => -1,
            'return' => 'objects',
        ]);
        // Assets laden.
        wp_enqueue_style(
            'hk-tree-carousel',
            HOLZKATALOG_PLUGIN_URL . 'assets/css/hk-tree-carousel.css',
            [],
            HOLZKATALOG_VERSION
        );

        wp_enqueue_script_module(
            'hk-tree-carousel',
            HOLZKATALOG_PLUGIN_URL . 'assets/js/hk-tree-carousel.js',
            [HOLZKATALOG_SCRIPT_HANDLES::JQUERY],
            HOLZKATALOG_VERSION,
            
        );

        ob_start();
?>
        <div class="hk-tree-carousel-wrapper">
            <div
                class="hk-tree-carousel hk-tree-carousel-<?php echo esc_attr($style); ?>"
                data-style="<?php echo esc_attr($style); ?>">

                <button
                    type="button"
                    class="hk-tree-carousel-button hk-tree-prev"
                    aria-label="Vorheriger Baum">
                    &#10094;
                </button>

                <div class="hk-tree-carousel-viewport">
                    <div class="hk-tree-carousel-track">

                        <?php foreach ($trees as $tree): ?>

                            <?php
                            $image_url = HOLZKATALOG_Storage::tree_image_url(
                                $tree['baumimage_file']
                            );
                            ?>

                            <div class="hk-tree-carousel-item"
                                data-treeid="<?php echo esc_attr($tree['id']); ?>"
                                data-treecode="<?php echo esc_attr($tree['code']); ?>">

                                <img
                                    src="<?php echo esc_url($image_url); ?>"
                                    alt="<?php echo esc_attr($tree['name_de']); ?>"
                                    loading="lazy">

                                <div class="hk-tree-carousel-name">
                                    <?php echo esc_html($tree['name_de']); ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>
                </div>

                <button
                    type="button"
                    class="hk-tree-carousel-button hk-tree-next"
                    aria-label="Nächster Baum">
                    &#10095;
                </button>

            </div>

        </div><!-- hk-tree-carousel -->
        <div class="hk-urn-carousel">
            <button type="button" class="hk-urn-prev">
                &#10094;
            </button>

            <div class="hk-urn-viewport">
                <div class="hk-urn-track">

                    <?php foreach ($products as $product): ?>
                        <?php
                        $tree_id = absint(
                            get_post_meta(
                                $product->get_id(),
                                '_hk_holzart_id',
                                true
                            )
                        );

                        $tree_code = get_term_meta(
                            $tree_id,
                            'hk_code',
                            true
                        );
                        error_log(
                            'Produkt: ' . $product->get_name() .
                                ' | Holz-ID: ' . $tree_id .
                                ' | Holzcode: ' . $tree_code
                        );
                        $taxonomy_terms = wp_get_object_terms(
                            $product->get_id(),
                            'pa_holzart',
                            ['fields' => 'ids']
                        );
                        $tree_terms = wp_get_object_terms(
                            $product->get_id(),
                            'pa_holzart',
                            ['fields' => 'ids']
                        );

                        $tree_id = (
                            !is_wp_error($tree_terms) && !empty($tree_terms)
                        ) ? absint($tree_terms[0]) : 0;

                        $tree_code = $tree_id
                            ? get_term_meta($tree_id, 'hk_code', true)
                            : '';
                        error_log(
                            sprintf(
                                'Urne %s: Meta-ID=%s, Taxonomie-ID=%s, Code=%s',
                                $product->get_name(),
                                $tree_id,
                                !is_wp_error($taxonomy_terms) && !empty($taxonomy_terms)
                                    ? $taxonomy_terms[0]
                                    : 'keine',
                                $tree_code
                            )
                        );


                        ?>

                        <div
                            class="hk-urn-product"
                            data-treeid="<?php echo esc_attr($tree_id); ?>"
                            data-treecode="<?php echo esc_attr($tree_code); ?>">

                            <a href="<?php echo esc_url($product->get_permalink()); ?>">
                                <?php echo $product->get_image('woocommerce_thumbnail'); ?>

                                <div class="hk-urn-name">
                                    <?php echo esc_html($product->get_name()); ?>
                                </div>

                                <div class="hk-urn-price">
                                    <?php echo wp_kses_post($product->get_price_html()); ?>
                                </div>
                            </a>

                        </div>
                    <?php endforeach; ?>

                </div>
            </div>

            <button type="button" class="hk-urn-next">
                &#10095;
            </button>

        </div>
        </div>

<?php

        return ob_get_clean();
    }
}
