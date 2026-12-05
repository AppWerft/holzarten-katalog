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
        register_setting(
            'hk_product_editor_group',
            'hk_product_editor_settings',
            [
                'type' => 'array',
                'sanitize_callback' => function ($input) {
                    $keys = [
                        'general',
                        'inventory',
                        'shipping',
                        'linked_product',
                        'attributes',
                        'advanced',
                    ];

                    $output = [];

                    foreach ($keys as $key) {
                        $output[$key] = !empty($input[$key]) ? 1 : 0;
                    }

                    return $output;
                },
                'default' => [],
            ]
        );
    }
    public static function render_product_editor_settings(): void
    {
        $settings = get_option('hk_product_editor_settings', []);

        $sections = [
            'general'        => 'Allgemein',
            'inventory'      => 'Lagerbestand',
            'shipping'       => 'Versand',
            'linked_product' => 'Verknüpfte Produkte',
            'attributes'     => 'Attribute',
            'advanced'       => 'Erweitert',
        ];
?>
        <div class="wrap">
            <h1>WooCommerce-Produkteditor</h1>
            <p>Hier kannst Du den WooCommerce-Produkteditor auf die notwendigen Blöcke beschränken. Das erhöht die Bedienfreundlichkeit.</p>
            <form method="post" action="options.php">
                <?php settings_fields('hk_product_editor_group'); ?>

                <?php foreach ($sections as $key => $label) : ?>
                    <p>
                        <label>
                            <input
                                type="checkbox"
                                name="hk_product_editor_settings[<?php echo esc_attr($key); ?>]"
                                value="1"
                                <?php checked(!empty($settings[$key])); ?>>
                            <?php echo esc_html($label); ?>
                        </label>
                    </p>
                <?php endforeach; ?>

                <?php submit_button(); ?>
            </form>
        </div>
<?php
    }
}
