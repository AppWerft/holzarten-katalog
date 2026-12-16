<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Dashboard
{
    /**
     * Initialisierung
     */
    public static function init(): void
    {
        add_filter('screen_layout_columns', function ($columns) {
            $columns['dashboard'] = 3;
            return $columns;
        });

        add_action(
            'wp_dashboard_setup',
            [self::class, 'register_dashboard_widget']
        );
    }

    /**
     * Dashboard-Widget registrieren
     */
    public static function register_dashboard_widget(): void
    {
        wp_add_dashboard_widget(
            'hk_dashboard_widget',
            'Holzarten-Katalog',
            [self::class, 'render_dashboard_widget'],
            null,
            null,
            'column3'
        );
    }

    /**
     * Dashboard-Inhalt
     */
    public static function render_dashboard_widget(): void
    {
        echo '<p>Willkommen beim Holzarten-Katalog!</p>';

        echo do_shortcode(
            '[hk_fundortkarte height="400px"]'
        );
    }
}
