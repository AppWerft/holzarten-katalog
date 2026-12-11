<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Plugin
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
        HOLZKATALOG_Admins::instance();
        HOLZKATALOG_Actions::instance();
        HOLZKATALOG_Frontend::instance();
        add_action('init', [$this, 'register_shortcodes']);
    }
    public function register_shortcodes()
    {
        add_shortcode(
            'hk_fundortkarte',
            [HOLZKATALOG_Fundortkarte::class, 'shortcode']
        );
    }
}
