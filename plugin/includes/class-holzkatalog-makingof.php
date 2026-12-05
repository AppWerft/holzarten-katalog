<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_MakingOf
{   private static $instance = null;
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct()
    {
        add_action('init', [$this, 'register_post_type']);
        add_action('admin_menu', [$this, 'add_menu']);
    }

    /**
     * Custom Post Type registrieren
     */
    public function register_post_type(): void
    {
        register_post_type('hk_making_of', [
            'labels' => [
                'name'          => 'Making-of-Videos',
                'singular_name' => 'Making-of-Video',
                'add_new_item'  => 'Neues Making-of-Video',
                'edit_item'     => 'Making-of-Video bearbeiten',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => false,
            'supports'     => ['title', 'thumbnail'],
            'capability_type' => 'post',
        ]);
    }

    /**
     * Menüpunkt im Holzarten-Katalog
     */
    public function add_menu(): void
    {
        add_submenu_page(
            'holzarten-katalog',
            'Making-of-Videos',
            'Making-of-Videos',
            'manage_woocommerce',
            'edit.php?post_type=hk_making_of'
        );
    }
    
}