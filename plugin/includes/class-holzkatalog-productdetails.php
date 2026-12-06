<?php

class HOLZKATALOG_Productdetails
{
    private static $instance = null;
    public const OPTION = 'hk_product_detail_settings';
    public const DEFAULT_ORDER = [
        'wood',
        'origin',
        'making_of',
    ];

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
    }

    public function enqueue_scripts($hook)
    {
        if ($hook == 'holzartenkatalog_page_hk_settings_product_details') {
            error_log('enqueue_script');
            wp_enqueue_script(
                HOLZKATALOG_SCRIPT_HANDLES::PRODUCT_DETAILS,
                HOLZKATALOG_URL . HOLZKATALOG_JS::PRODUCT_DETAILS,
                [],
                HOLZKATALOG_VERSION,
                true
            );
        }
    }
    public function add_menu()
    {
        add_submenu_page(
            'holzarten-katalog',
            'Produktdetail-Darstellung',
            'Produktdetail-Darstellung',
            'manage_woocommerce',
            'hk_settings_product_details',
            [self::class, 'render']
        );
    }

    public function register_settings()
    {
        register_setting(
            'hk_product_detail_settings_group',
            self::OPTION,
            [
                'sanitize_callback' => [self::class, 'sanitize_settings'],
            ]
        );
    }

    public static function sanitize_settings($input)
    {
        $allowed = self::DEFAULT_ORDER;

        $order = isset($input['order'])
            ? explode(',', sanitize_text_field($input['order']))
            : [];

        $order = array_values(array_filter(
            array_unique(array_map('sanitize_key', $order)),
            fn($item) => in_array($item, $allowed, true)
        ));

        foreach ($allowed as $item) {
            if (!in_array($item, $order, true)) {
                $order[] = $item;
            }
        }

        return ['order' => $order];
    }
    /*
    public static function render_product_details()
    {   error_log('render_product_details() in HOLZKATALOG_Productdetails');
        if (!function_exists('wc_get_product')) {
            return;
        }

        $product = wc_get_product(get_the_ID());

        if (!$product) {
            return;
        }

        $settings = wp_parse_args(
            get_option('hk_product_detail_settings', []),
            [
                'order' => ['making_of', 'wood', 'origin'],
            ]
        );

        $order = $settings['order'];

        if (is_string($order)) {
            $order = explode(',', $order);
        }

        $templates = [
            'making_of' => 'making-of.php',
            'wood'      => 'wood.php',
            'origin'    => 'origin.php',
        ];

        foreach ($order as $section) {
            if (!isset($templates[$section])) {
                continue;
            }

            $template = HOLZKATALOG_PLUGIN_DIR
                . 'templates/frontend/product-details/'
                . $templates[$section];

            if (file_exists($template)) {
                include $template;
            }
        }
    }*/
    public static function render()
    {
        $settings = wp_parse_args(
            get_option(self::OPTION, []),
            ['order' => self::DEFAULT_ORDER]
        );

        include HOLZKATALOG_PLUGIN_DIR . 'templates/backend/product-details.php';
    }
}
