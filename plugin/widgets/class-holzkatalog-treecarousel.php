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
        error_log('HK Tree Carousel: Klasse initialisiert');
        add_shortcode(
            'hk_baumkarussell',
            [$this, 'render']
        );
        error_log(
            'HK Tree Carousel: Shortcode registriert = '
                . (shortcode_exists('hk_baumkarussell') ? 'JA' : 'NEIN')
        );
    }

    /**
     * Baumkarussell ausgeben.
     */
    public function render($atts = [])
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

        // Assets laden.
        wp_enqueue_style(
            'hk-tree-carousel',
            HOLZKATALOG_PLUGIN_URL . 'assets/css/tree-carousel.css',
            [],
            HOLZKATALOG_VERSION
        );

        wp_enqueue_script(
            'hk-tree-carousel',
            HOLZKATALOG_PLUGIN_URL . 'assets/js/tree-carousel.js',
            [],
            HOLZKATALOG_VERSION,
            true
        );

        ob_start();
?>

        <div class="hk-tree-carousel"
            class="hk-tree-carousel hk-tree-carousel-<?php echo esc_attr($style); ?>
            data-style="<?php echo esc_attr($atts['style']); ?>"
            data-items="<?php echo esc_attr($atts['items']); ?>"
            data-arrows="<?php echo esc_attr($atts['arrows']); ?>">>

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

                        <div class="hk-tree-carousel-item">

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

<?php

        return ob_get_clean();
    }
}
