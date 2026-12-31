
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

    public const DEFAULT_POSITIONS = [
        'wood'      => 'after',
        'origin'    => 'after',
        'making_of' => 'after',
    ];

    public const ALLOWED_POSITIONS = [
        'before',
        'after',
        'summary',
    ];

    // Zuordnung der Module zu ihren Shortcodes
    private const SHORTCODES = [
        'wood'      => '[hk_holz]',
        'origin'    => '[hk_fundort]',
        'making_of' => '[hk_makingof]',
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
        // Backend
        add_action('admin_init', [$this, 'register_settings']);

        // Produktdetailseite
        add_action(
            'woocommerce_before_single_product_summary',
            [$this, 'render_before'],
            25
        );

        add_action(
            'woocommerce_after_single_product_summary',
            [$this, 'render_after'],
            15
        );

        add_action(
            'woocommerce_single_product_summary',
            [$this, 'render_summary'],
            35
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

    /**
     * Grundeinstellungen
     */
    public static function get_settings()
    {
        $defaults = [
            'order' => self::DEFAULT_ORDER,

            'enabled' => [
                'wood'      => 1,
                'origin'    => 1,
                'making_of' => 1,
            ],

            'positions' => self::DEFAULT_POSITIONS,
        ];

        return wp_parse_args(
            get_option(self::OPTION, []),
            $defaults
        );
    }

    /**
     * Einstellungen validieren
     */
    public static function sanitize_settings($input)
    {
        $allowed = self::DEFAULT_ORDER;

        if (!is_array($input)) {
            return self::get_settings();
        }

        // Reihenfolge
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

        // Aktivierung
        $enabled = [];

        foreach ($allowed as $item) {
            $enabled[$item] = !empty($input['enabled'][$item]) ? 1 : 0;
        }

        // Positionen
        $positions = [];

        foreach ($allowed as $item) {
            $position = sanitize_key(
                $input['positions'][$item] ?? 'after'
            );

            $positions[$item] = in_array(
                $position,
                self::ALLOWED_POSITIONS,
                true
            ) ? $position : 'after';
        }

        return [
            'order'     => $order,
            'enabled'   => $enabled,
            'positions' => $positions,
        ];
    }

    /**
     * Module entsprechend ihrer Position ausgeben
     */

    public function render_product_details($position)
    {
        if (!function_exists('wc_get_product') || !is_product()) {
            return;
        }

        $product = wc_get_product(get_queried_object_id());

        if (!$product) {
            return;
        }

        $settings = self::get_settings();

        $templates = [
            'making_of' => 'making-of.php',
            'wood'      => 'wood.php',
            'origin'    => 'origin.php',
        ];

        // Bestehende Renderer-Initialisierung beibehalten
        $renderer = HOLZKATALOG_WC_Origin::instance();

        foreach ($settings['order'] as $section) {

            // Unbekanntes Modul überspringen
            if (!isset($templates[$section])) {
                continue;
            }

            // Deaktiviertes Modul überspringen
            if (empty($settings['enabled'][$section])) {
                continue;
            }

            // Nur Module der aktuellen Position ausgeben
            if (($settings['positions'][$section] ?? 'after') !== $position) {
                continue;
            }

            $template = HOLZKATALOG_PLUGIN_DIR
                . 'templates/frontend/product-details/'
                . $templates[$section];

            if (file_exists($template)) {
                include $template;
            }
        }
    }

    public function render_before()
    {
        $this->render_product_details('before');
    }

    public function render_after()
    {
        $this->render_product_details('after');
    }

    public function render_summary()
    {
        $this->render_product_details('summary');
    }

    /**
     * Backend-Einstellungsseite
     */
    public static function render()
    {
        $settings = self::get_settings();

        include HOLZKATALOG_PLUGIN_DIR .
            'templates/backend/product-details.php';
    }
}
