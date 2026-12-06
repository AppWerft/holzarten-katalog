<?php

class HOLZKATALOG_Productdetails
{
    private static $instance = null;
    private const OPTION = 'hk_product_detail_settings';
    private const DEFAULT_ORDER = [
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
        $order   = [];

        if (!empty($input['order']) && is_array($input['order'])) {
            foreach ($input['order'] as $item) {
                $item = sanitize_key($item);

                if (in_array($item, $allowed, true) && !in_array($item, $order, true)) {
                    $order[] = $item;
                }
            }
        }

        // Fehlende Einträge ergänzen
        foreach ($allowed as $item) {
            if (!in_array($item, $order, true)) {
                $order[] = $item;
            }
        }

        return ['order' => $order];
    }

    public static function render()
    {
        $settings = wp_parse_args(
            get_option(self::OPTION, []),
            ['order' => self::DEFAULT_ORDER]
        );

        include HOLZKATALOG_PLUGIN_DIR . 'templates/backend/product-details.php';      
       
    }
}