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

    error_log('2. Fundortkarte registriert: ' .
        (shortcode_exists('hk_fundortkarte') ? 'JA' : 'NEIN')
    );

    error_log('3. Baumkarussell registriert: ' .
        (shortcode_exists('hk_baumkarusell') ? 'JA' : 'NEIN')
    );

    $result = do_shortcode('[hk_fundortkarte]');

    error_log('4. Fundortkarte HTML-Länge: ' . strlen($result));
}
}
