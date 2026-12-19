<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Shortcodes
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
        error_log('1. register_shortcodes');

        add_shortcode(
            'hk_fundortkarte',
            [HOLZKATALOG_Fundortkarte::class, 'shortcode']
        );

        add_shortcode(
            'hk_baumkarusell',
            [HOLZKATALOG_Tree_Carousel::class, 'shortcode']
        );

        add_shortcode(
            'hk_mediathek',
            [HOLZKATALOG_Mediathek::class, 'shortcode']
        );
        error_log(
            'Mediathek-Klasse geladen: ' .
                (class_exists(HOLZKATALOG_Mediathek::class) ? 'JA' : 'NEIN')
        );
    }
}
