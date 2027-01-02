<?php

/**
 * Plugin Name: Tree Species Catalog
 * Description: Extends woocommerce with a catalog of woods and harvesting location.
 * Version: 1.1.16
 * Author: Appwerft
 * Requires Plugins: woocommerce
 * Text Domain: holzarten-katalog
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HOLZKATALOG_VERSION', '1.1.16');
define('HOLZKATALOG_PLUGIN_FILE', __FILE__);
define('HOLZKATALOG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HOLZKATALOG_PLUGIN_URL', plugin_dir_url(__FILE__));
define(
    'HOLZKATALOG_PLUGIN_PATH',
    wp_make_link_relative(HOLZKATALOG_PLUGIN_URL)
);

// --------------------------------------------------
// BEGIN GITHUB UPDATE
// --------------------------------------------------

require_once HOLZKATALOG_PLUGIN_DIR
    . 'plugin-update-checker/plugin-update-checker.php';

$holzkatalog_update_checker =
    YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
        'https://github.com/AppWerft/holzarten-katalog/',
        HOLZKATALOG_PLUGIN_FILE,
        'holzarten-katalog'
    );






    
$holzkatalog_update_checker->setBranch('main');

// GitHub Release-Assets verwenden
$holzkatalog_update_checker->getVcsApi()->enableReleaseAssets(
    '/\.zip($|[?&#])/i'
);

// --------------------------------------------------
// END GITHUB UPDATE
// --------------------------------------------------

// Klassen laden
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-dashboard.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-longtext.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-adminheader.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-fundortekarte.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-fundorte.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-constants.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-storage.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-catalog.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-producteditor.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-makingof.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-makingof-config.php';

require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-woocommerce.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-settings.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-related-products.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-frontend.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-treecarousel.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-mediathek.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/woocommerce/class-holzkatalog-wc-origin.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-assets.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-productdetails.php';

// Admin-Klassen
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/admin/class-holzkatalog-admins.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/admin/class-holzkatalog-actions.php';


// Zentrale Plugin-Klasse zuletzt
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-shortcodes.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/admin/class-holzkatalog-menu.php';



// --------------------------------------------------
// Aktivierung
// --------------------------------------------------

register_activation_hook(HOLZKATALOG_PLUGIN_FILE, function () {
    HOLZKATALOG_Storage::activate();
});


// --------------------------------------------------
// Klassen initialisieren
// --------------------------------------------------


HOLZKATALOG_Product_Editor::instance();
HOLZKATALOG_Dashboard::init();
HOLZKATALOG_Tree_Carousel::instance();
HOLZKATALOG_Shortcodes::instance();
HOLZKATALOG_Menu::instance();


// --------------------------------------------------
// Einstellungen-Link in der Pluginübersicht
// --------------------------------------------------

add_filter(
    'plugin_action_links_' . plugin_basename(__FILE__),
    function ($links) {
        $settings_url = admin_url(
            'admin.php?page=hk_kataloge'
        );

        array_unshift(
            $links,
            '<a href="' . esc_url($settings_url) . '">'
                . 'Einstellungen</a>'
        );

        return $links;
    }
);
HOLZKATALOG_Assets::init();
HOLZKATALOG_Settings::init();

define('HOLZKATALOG_URL', set_url_scheme(plugin_dir_url(__FILE__), 'https'));

register_activation_hook(__FILE__, function () {
    set_transient('hk_activation_notice', true, 60);
});
add_action('admin_notices', function () {

    if (!get_transient('hk_activation_notice')) {
        return;
    }

    delete_transient('hk_activation_notice');

    echo '<div style="background-color:darkgreen;color:white!important" class="notice notice-info is-dismissible">';
    echo '<p><strong>Holzarten-Katalog:</strong> ';
    echo 'Die Aktivierung kann aufgrund der Initialisierung und des Downloads der Gemeindedaten etwas länger dauern. ';
    echo 'Bitte warten Sie, bis der Vorgang abgeschlossen ist.</p>';
    echo '</div>';

});

register_activation_hook(
    HOLZKATALOG_PLUGIN_FILE,
    [HOLZKATALOG_Settings::class, 'activate']
);  

// Aktivierung: WooCommerce-Synchronisierung vormerken.
register_activation_hook(__FILE__, function () {
    HOLZKATALOG_WooCommerce::schedule_sync();
});

// WooCommerce-Komponenten initialisieren.
add_action('woocommerce_loaded', function () {

    remove_action(
        'woocommerce_after_single_product_summary',
        'woocommerce_output_related_products',
        20
    );

    HOLZKATALOG_Related_Products::instance();
    HOLZKATALOG_Productdetails::instance();
    HOLZKATALOG_WooCommerce::instance();
    HOLZKATALOG_WC_Origin::instance();
    HOLZKATALOG_MakingOf::instance();
    HOLZKATALOG_MakingOf_Config::instance();

}, 20);

function hk_sanitize_hex_color($color)
{
    if (!is_string($color)) {
        return null;
    }

    return preg_match('/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/', $color)
        ? $color
        : null;
}

