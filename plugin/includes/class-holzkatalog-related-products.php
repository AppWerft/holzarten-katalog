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
        $related_settings = wp_parse_args(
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
        print('<pre>' .print_r($related_settings).'</pre>');
        echo '$origin_id=' . $origin_id;
        // Produkte gleicher Holzart ausgeben
        $this->render_related_wood($product_id, $wood);

        // Produkte gleichen Fundortes ausgeben
        $this->render_related_origin($product_id, $origin_id);
        $commonsettings = null;
    }

    private function render_related_wood($product_id, $wood)
    {
        print_r($wood);
        echo '$product_id=' . $product_id . '<br>';
    }

    private function render_related_origin($product_id, $origin_id)
    {

        // Hier folgt die Produktsuche und Ausgabe
    }
}
