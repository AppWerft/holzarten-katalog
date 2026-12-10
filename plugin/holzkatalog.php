<?php

/**
 * Plugin Name: Tree Species Catalog
 * Description: Extends woocommerce with a catalog of woods and harvesting location.
 * Version: 0.3.0
 * Author: Appwerft
 * Requires Plugins: woocommerce
 * Text Domain: holzarten-katalog
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HOLZKATALOG_VERSION', '0.3.0');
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
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-longtext.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'widgets/class-holzkatalog-adminheader.php';

require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-fundorte.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-constants.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-storage.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-catalog.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-producteditor.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-makingof.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-woocommerce.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-settings.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-related-products.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-frontend.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/woocommerce/class-holzkatalog-wc-origin.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-assets.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-productdetails.php';

// Admin-Klassen
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/admin/class-holzkatalog-admins.php';
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/admin/class-holzkatalog-actions.php';


// Zentrale Plugin-Klasse zuletzt
require_once HOLZKATALOG_PLUGIN_DIR . 'includes/class-holzkatalog-plugin.php';



// --------------------------------------------------
// Aktivierung
// --------------------------------------------------

register_activation_hook(HOLZKATALOG_PLUGIN_FILE, function () {
    HOLZKATALOG_Storage::activate();
});


// --------------------------------------------------
// Klassen initialisieren
// --------------------------------------------------

HOLZKATALOG_Plugin::instance();
HOLZKATALOG_Product_Editor::instance();
// --------------------------------------------------
// Einstellungen-Link in der Pluginübersicht
// --------------------------------------------------

add_filter(
    'plugin_action_links_' . plugin_basename(__FILE__),
    function ($links) {
      $settings_url = admin_url(
            'admin.php?page=holzarten-katalog'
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
    HOLZKATALOG_Productdetails::instance();

}, 20);

function HOLZKATALOG_Adminheader::render($title='Titel', $description = 'Beschreibung')
{
    ?>
    <div class="hk-admin-header">
        <div class="hk-admin-logo">
            <img
                src="<?php echo esc_url(
                    HOLZKATALOG_PLUGIN_PATH . 'assets/images/wood.png'
                ); ?>"
                alt="Holzverwaltung"
            >
        </div>
        <div class="hk-admin-heading">
            <h1><?php echo esc_html($title); ?></h1>
            <?php if ($description) : ?>
                <p><?php echo esc_html($description); ?></p>
            <?php endif; ?>
        </div>

    </div>
    <style>
        .hk-admin-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin: 20px 0 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #ddd;
}

.hk-admin-logo {
    flex: 0 0 80px;
}

.hk-admin-logo img {
    display: block;
    width: 80px;
    height: 80px;
    object-fit: contain;
}

.hk-admin-heading h1 {
    margin: 0 0 8px;
    padding: 0;
}

.hk-admin-heading p {
    margin: 0;
    color: #646970;
    font-size: 13px;
    max-width: 750px;
}
    </style>
    <?php
}