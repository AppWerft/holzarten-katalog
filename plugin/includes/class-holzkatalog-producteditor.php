<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Product_Editor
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
            'admin_init',
            [$this, 'register_product_editor_settings']
        );

        add_action(
            'admin_menu',
            [$this, 'register_admin_menu'],
            20
        );
        add_filter(
            'woocommerce_product_data_tabs',
            [$this, 'filter_product_data_tabs'],
            99
        );
        add_action(
            'add_meta_boxes_product',
            [$this, 'filter_product_meta_boxes'],
            99
        );
        add_filter(
            'product_type_selector',
            [$this, 'filter_product_type_selector'],
            99
        );
        add_filter(
            'wp_editor_settings',
            function ($settings, $editor_id) {

                if (
                    $editor_id === 'excerpt'
                    && get_post_type() === 'product'
                ) {
                    $settings['tinymce']       = false;
                    $settings['quicktags']     = false;
                    $settings['media_buttons'] = false;
                }

                return $settings;
            },
            10,
            2
        );
        self::remove_product_media_button();
        self::remove_product_rich_editor();
        self::remove_product_quicktags();
        self::remove_product_gallery();
        self::remove_product_description();
    }
    public static function remove_product_description(): void
    {
        add_action('add_meta_boxes', function ($post_type) {

            if ($post_type !== 'product') {
                return;
            }

            remove_meta_box('postdivrich', 'product', 'normal');
            remove_meta_box('postexcerpt', 'product', 'normal');
        }, 999);
    }
    public static function remove_product_gallery(): void
    {
        add_action('add_meta_boxes_product', function () {
            remove_meta_box('woocommerce-product-images', 'product', 'side');
        }, 99);
    }
    public static function remove_product_rich_editor(): void
    {
        add_filter('user_can_richedit', function ($can) {

            global $post;

            if (
                is_admin()
                && $post instanceof WP_Post
                && $post->post_type === 'product'
            ) {
                return false;
            }

            return $can;
        });
    }
    public static function remove_product_quicktags(): void
    {
        add_filter('quicktags_settings', function ($settings, $editor_id) {

            if ($editor_id === 'content') {
                $settings['buttons'] = '';
                $settings['media_buttons'] = false;
            }

            return $settings;
        }, 999, 2);

        add_action('admin_head', function () {

            if (!function_exists('get_current_screen')) {
                return;
            }

            $screen = get_current_screen();

            if (
                !$screen ||
                $screen->post_type !== 'product'
            ) {
                return;
            }

            echo '<style>
            #postdivrich .quicktags-toolbar {
                display: none !important;
            }
        </style>';
        });
    }
    public static function remove_product_media_button(): void
    {
        add_action('admin_head', function () {

            $screen = get_current_screen();

            if (!$screen || $screen->post_type !== 'product') {
                return;
            }

            echo '<style>
            #postdivrich .wp-media-buttons {
                display: none !important;
            }
        </style>';
        });
    }
    public function filter_product_type_selector($types)
    {
        return isset($types['simple'])
            ? ['simple' => $types['simple']]
            : [];
    }
    public function register_admin_menu()
    {
        add_submenu_page(
            'holzarten-katalog',
            'Produkteditor',
            'Produkteditor',
            'manage_woocommerce',
            'hk_settings_product_editor',
            [self::class, 'render_product_editor_settings']
        );
    }
    public function register_product_editor_settings(): void
    {
        $defaults = [
            // Produktdaten-Tabs
            'general'             => 1,
            'inventory'           => 0,
            'shipping'            => 0,
            'linked_product'      => 0,
            'attributes'          => 0,
            'advanced'            => 0,
            'get_more_options'   => 0,

            // Metaboxen
            'product_brands'      => 0,
            'reviews'              => 0,
            'product_categories'  => 0,
            'product_tags'         => 0,
        ];

        register_setting(
            'hk_product_editor_group',
            'hk_product_editor_settings',
            [
                'type' => 'array',
                'sanitize_callback' => function ($input) use ($defaults) {

                    $input = is_array($input) ? $input : [];
                    $output = [];

                    foreach ($defaults as $key => $default) {
                        $output[$key] = isset($input[$key])
                            ? (int) (bool) $input[$key]
                            : 0;
                    }

                    return $output;
                },
                'default' => $defaults,
            ]
        );
    }

    public static function render_product_editor_settings(): void
    {
        $settings = wp_parse_args(
            get_option('hk_product_editor_settings', []),
            [
                'general'            => 1,
                'inventory'          => 0,
                'shipping'           => 0,
                'linked_product'     => 0,
                'attributes'         => 0,
                'advanced'           => 0,
                'product_brands'     => 0,
                'reviews'             => 0,
                'product_categories' => 0,
                'product_tags'        => 0,
                'get_more_options' => 0,
            ]
        );

        $sections = [
            'tabs' => [
                'title' => 'Tabs im Produkteditor',
                'items' => [
                    'general'        => 'Allgemein',
                    'inventory'      => 'Lagerbestand',
                    'shipping'       => 'Versand',
                    'linked_product' => 'Verknüpfte Produkte',
                    'attributes'     => 'Attribute',
                    'advanced'       => 'Erweitert',
                    'get_more_options' => 'Weitere Optionen (WooCommerce-Marktplatz)',
                ],
            ],
            'metaboxes' => [
                'title' => 'Metaboxen im Produkteditor',
                'items' => [
                    'product_brands'     => 'Produktmarken',
                    'reviews'             => 'Bewertungen',
                    'product_categories' => 'Produktkategorien',
                    'product_tags'        => 'Produkt-Schlagwörter',
                ],
            ],
        ];
?>
        <div class="wrap">
            <?php
            HOLZKATALOG_Adminheader::render(
                'WooCommerce-Produkteditor',
                'Hier kannst Du den WooCommerce-Produkteditor auf die notwendigen Blöcke beschränken. 
                Das erhöht die Bedienfreundlichkeit.
                Für einen einfachen Standardshop reicht der Punkt „Allgemein“'
            );
            ?>
            <form method="post" action="options.php">

                <?php settings_fields('hk_product_editor_group'); ?>

                <?php foreach ($sections as $section) : ?>

                    <fieldset class="hk-settings-section">

                        <legend>
                            <?php echo esc_html($section['title']); ?>
                        </legend>

                        <?php foreach ($section['items'] as $key => $label) : ?>

                            <div style="margin:5px 0">

                                <label>
                                    <input
                                        type="checkbox"
                                        name="hk_product_editor_settings[<?php echo esc_attr($key); ?>]"
                                        value="1"
                                        <?php checked(!empty($settings[$key])); ?>>

                                    <?php echo esc_html($label); ?>
                                </label>

                            </div>

                        <?php endforeach; ?>

                    </fieldset>

                <?php endforeach; ?>

                <?php submit_button(); ?>

            </form>
            <style>
                .hk-settings-section {
                    border: 1px solid #ccc;
                    padding: 15px 20px;
                    margin: 20px 0;
                    background: #fff;
                }

                .hk-settings-section>legend {
                    font-size: 14px;
                    font-weight: 500;
                    padding: 0 8px;
                    background-color: #eee;
                    border-radius: 3px;
                    color: blue !important;
                }
            </style>

    <?php
    }
    /**
     * WooCommerce-Produkteditor-Tabs ein- und ausblenden.
     */
    public function filter_product_data_tabs($tabs)
    {
        $settings = wp_parse_args(
            get_option('hk_product_editor_settings', []),
            [
                'general'          => 1,
                'inventory'        => 0,
                'shipping'         => 0,
                'linked_product'   => 0,
                'attributes'       => 0,
                'advanced'         => 0,
                'get_more_options' => 0,
            ]
        );

        $tab_map = [
            'general'          => 'general',
            'inventory'        => 'inventory',
            'shipping'         => 'shipping',
            'linked_product'   => 'linked_product',
            'attributes'       => 'attribute',
            'advanced'         => 'advanced',
            'get_more_options' => 'marketplace-suggestions',
        ];

        foreach ($tab_map as $setting => $tab) {
            if (empty($settings[$setting])) {
                unset($tabs[$tab]);
            }
        }

        return $tabs;
    }
    /**
     * Produkt-Metaboxen ein- und ausblenden.
     */
    /**
     * Produkt-Metaboxen ein- und ausblenden.
     */
    public function filter_product_meta_boxes(): void
    {
        $settings = get_option('hk_product_editor_settings', []);

        $meta_boxes = [
            'product_brands' => [
                'id'      => 'product_branddiv',
                'context' => 'side',
            ],
            'reviews' => [
                'id'      => 'commentsdiv',
                'context' => 'normal',
            ],
            'product_categories' => [
                'id'      => 'product_catdiv',
                'context' => 'side',
            ],
            'product_tags' => [
                'id'      => 'tagsdiv-product_tag',
                'context' => 'side',
            ],
        ];

        foreach ($meta_boxes as $setting => $box) {

            if (empty($settings[$setting])) {
                remove_meta_box(
                    $box['id'],
                    'product',
                    $box['context']
                );
            }
        }
    }
}
