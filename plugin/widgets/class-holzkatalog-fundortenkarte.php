<?php

if (!defined('ABSPATH')) {
    exit;
}
/*
Widget zur Darstellung aller Holzfundorte
Daten kommen aus options
*/ 
class HOLZKATALOG_Fundortenkarte
{
    private static $initialized = false;

    public static function render()
    {
        self::enqueue_assets();
        self::initialize();
    }
    private static function enqueue_assets($height = '300px')
    {
        echo '<div style="height:' . esc_attr($height) . '">
            Fundortkarte
        </div>';
    }
    private static function initialize()
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;
    }
}
