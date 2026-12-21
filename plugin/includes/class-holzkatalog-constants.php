<?php

if (!defined('ABSPATH')) {
    exit;
}


/*
final class HOLZKATALOG_CONSTANTS
{
    public const HOLZARTEN_GEOPOSITION_MAP = 'holzkat-geopositions-map';
}*/

final class HOLZKATALOG_SUBMENU
{
    public const PRODUKTDETAIL_ANZEIGE = 2;
    public const HOLZFUNDORTE_ANZEIGE = 3;
    public const HOLZFUNDORTE_LISTE = 4;
    public const HOLZARTEN_ANZEIGE = 5;
    public const HOLZLISTEN_ANZEIGE = 6;
    public const HOLZARTERN_LISTE = 17;
    public const TONBEWEGTBILDER = 10;
    public const HOLZARTENKATALOG = 11;
    public const IMPORTEXPORT = 12;
    public const ÄHNLICHEPRODUKTE = 13;
}
final class HOLZKATALOG_HOOKS
{
    public const HOLZARTENKATALOG_PAGE_HK_SETTINGS_HOLZARTEN = 'holzartenkatalog_page_hk_settings_holzarten';
    public const WC_PRODUCT_OPTIONS_GENERAL_PRODUCT_DATA = 'woocommerce_product_options_general_product_data';
    public const WC_ADMIN_PROCESS_PRODUCT_OBJECT  = 'woocommerce_admin_process_product_object';
    public const WC_AJAX_SAVE_ONLYACTIVE = 'wp_ajax_hk_save_only_active';
    public const WC_SINGLE_PRODUCT_SUMMARY = 'woocommerce_single_product_summary';
    public const WP_ADMIN_MENU  = 'admin_menu';
    public const HOLZARTENKATALOG_PAGE_HK_SETTINGS_FUNDORTE = 'holzartenkatalog_page_hk_settings_fundorte';
    public const HOLZARTENKATALOG_PAGE_HK_SETTINGS_FUNDORTANZEIGE = 'holzartenkatalog_page_hk_settings_fundortanzeige';
    public const HOLZARTENKATALOG_RELATED = 'holzartenkatalog_page_hk_related';
    public const WP_ADMIN_ENQUEUE_SCRIPTS = 'admin_enqueue_scripts';
    public const HOLZARTENKATALOG_PAGE_HK_SETTING_KATALOG = 'holzartenkatalog_page_hk_settings_katalog';
}

final class HOLZKATALOG_HOOKSUFFIXES
{
    public const TOPLEVEL_PAGE_HOLZARTENKATALOG = 'toplevel_page_holzarten-katalog';
    public const  HOLZARTENKATALOG_PAGE_IMPORTEXPORT = 'holzartenkatalog_page_holzarten-import-export';
}

final class HOLZKATALOG_NONCES
{
    public const TOGGLE_STATUS = 'holzkatalog_toggle_status';
    public const CAT_NONCE = 'hk_catalog_nonce';
}


final class HOLZKATALOG_HANDLES
{
    public const MENU = 'admin-menu';
}

final class HOLZKATALOG_STYLE_HANDLES
{
    public const LEAFLET = 'holzcat-leaflet';
    public const GEOSETTINGS = 'holzkat-holzarten-geosettings';
    public const SETTING = 'holzkat-holzarten-settings';
    public const FRONTEND_KATALOG = 'holzkat-frontend-katalog';
    public const FRONTEND_HOLZARTEN = 'holzkat-frontend-holzarten';
    public const ADMIN = 'holzkat-admin-css';
    public const FRONTEND = 'hk-frontend';
    public const MULTIIMAGEMARKER_EDITOR = 'multiimage-marker-editor';
    public const LEAFLETSIDEPANEL = 'sidepanel';
}

final class HOLZKATALOG_SCRIPT_HANDLES
{
    public const LEAFLET_PROVIDERS = 'holzkat-leaflet-providers';
    public const GEOSETTINGS = 'holzkat-holzarten-geosettings_js';
    public const HOLZCAT_PINGLAYER = 'holzkat-ping-layer';
    public const HOLZARTEN_SETTINGS = 'holzkat-holzarten-settings';
    public const LEAFLET = 'leaflet';
    public const D3 = 'holzkat-d3';
    public const JQUERY = 'jquery';
    public const ADMIN = 'holzkat-admin';
    public const HOLZARTEN = 'holzkat-holzarten';
    public const GEOPOSITION_MAP = 'holzkat-geopositions-map';
    public const ORIGIN_MAP = 'holzkat-origin-picker';
    public const WC_ENHANCED_SELECT = 'wc-enhanced-select';
    public const RELATED = 'wc-related';
    public const PRODUCT_DETAILS = 'product-details';
    public const FUNDORTKARTE = 'holzkat-fundortkarte';
    public const MAKINGOFPLAYER = 'makingofplayer';
    public const MAKINGOF_PLAYER = 'hk-makingof-player';
    public const MAKINGOF_EDITOR = 'hk-makingof-editor';
    public const FRONTEND = 'hk-frontend';
    public const MULTIIMAGEMARKER = 'multiimagemarker';
    public const MULTIIMAGEMARKER_EDITOR = 'multiimagemarker-editor';
    public const PLAYBUTTONGENERATOR = 'playbuttongenerator';
    public const COLORPICKER = 'vendor-jscolor';
    public const TURF = 'vendor-turf';
    public const ZIP = 'vendor-jszip';
    public const MAPMASKE = 'hk_mapmaske';
    public const MAPPINGLAYER = 'hk-map-pinglayer';
    public const LEAFLETSIDEPANEL = 'sidepanel';
}

final class HOLZKATALOG_SETTINGSGROUP
{
    public const FUNDORTE = 'hk_settings_group';
    public const HOLZARTEN = 'hk_holzarten_settings_group';
    public const KATALOG = 'hk_katalog_settings_group';
    public const RELATED_SETTINGS = 'hk_related_settings';
    public const RELATED = 'hk_related_group';
}
final class HOLZKATALOG_ATTRIBUTES
{
    public const PA_HOLZART = 'pa_holzart';
}
final class HOLZKATALOG_OPTIONS
{
    public const PLAYER_SETTINGS = 'hk_player_settings';
    public const HOLZARTEN_SETTINGS = 'hk_holzarten_settings';
    public const KATALOG_SETTINGS   = 'hk_katalog_settings';
    public const MAP_SETTINGS = 'hk_map_settings';
    public const POSITION = 'position';
    public const PINGCOLOR = 'pingcolor';
    public const WIDTH = 'width';
    public const HEIGHT = 'height';
    public const SORTIERUNG = 'sortierung';
    public const BILDER = 'bilder';
    public const SPALTEN = 'spalten';
    public const CARD = 'card';
    public const NURPRODUKTE = 'nurprodukte';
    public const SIZE = 'size';
    public const ROUND = 'round';
    public const RADIUS = 'radius';
    public const ZOOM = 'zoom';
    public const LUPE = 'lupe';
    public const ANZEIGEFUNDORT = 'anzeigefundort';
    public const ANZEIGEHOLZTEXT = 'anzeigeholztext';
    public const ANZEIGEKARTE = 'anzeigekarte';
    public const DESCRIPTION = 'description';
    public const LAT = 'lat';
    public const GER = 'ger';
    public const NAME = 'name';
    public const TILE_PROVIDER = 'tile_provider';
    public const APIKEY_KEY = 'apikey_key';
    public const APIKEY = 'apikey';
    public const PRIORITY = 'priority';
    public const ADMIN = 'admin';
    public const READONLY = 'readonly';
    public const ALLOW_PAN = 'allow_pan';
    public const ALLOW_ZOOM = 'allow_zoom';
    public const DETAIL_ORDER  = 'detail_order';
    public const RELATED_SETTINGS = 'hk_related_settings';
    public const PLAYBUTTON = 'hk_playbutton_options';
    public const ONLYAREA  = 'hk-map-onlyarea';
    public const MASKENFARBE  = 'hk-map-maskenfarbe';
    public const GEOJSON = 'geojsonendpunkt';
}

final class HOLZKATALOG_JS
{
    public const ADMIN_HOLZARTEN_SETTINGS = 'assets/js/admin-holzarten-settings.js';
    public const ADMIN_HOLZARTEN_KATALOG = 'assets/js/admin-holzarten-katalog.js';
    public const ADMIN_GEOSETTINGS = 'assets/js/admin-geosettings.js';

    public const PRODUCT_DETAILS = 'assets/js/product-details.js';
    public const HK_ADMIN = 'assets/js/hk-admin.js';
    public const HOLZKATLOG_ADMIN_JS = 'assets/js/holzkatalog-admin.js';
    public const LEAFLET = 'assets/vendor/leaflet/leaflet.js';
    public const PINGLAYER = 'assets/vendor/leaflet/leaflet-d3.js';
    public const LEAFLET_PROVIDERS = 'assets/vendor/leaflet/leaflet-providers.js';
    public const PRODUKT_GEOSETTINGS = 'assets/js/produkt-geosettings.js';
    public const D3V5 = 'assets/vendor/d3/d3v5.js';
    public const GEOPOSITION_MAP = 'assets/js/geoposition-map.js';
    public const HK_ORIGIN_MAP = 'assets/js/hk-origin-map.js';
    public const RELATED = 'assets/js/hk-related.js';
    public const MAKINGOFPLAYER = 'assets/js/makingofplayer.js';
    public const HK_MAKING_OF_PLAYER = 'assets/js/hk-makingof-player.js';
    public const HK_MAKING_OF_EDITOR = 'assets/js/hk-makingof-editor.js';
    public const HK_FUNDORTKARTE = 'assets/js/hk-fundortkarte.js';
    public const MULTIIMAGEMARKER_EDITOR = 'assets/js/multiimage-marker-editor.js';
    public const PLAYBUTTONGENERATOR = 'assets/js/playbutton-generator.js';
    public const COLORPICKER = 'assets/vendor/jscolor.js';
    public const TURF = 'assets/vendor/turf.min.js';
    public const ZIP = 'assets/vendor/jszip.min.js';
    // noch nicht genutzt:
    public const FRONTEND_KATALOG = 'assets/js/frontend-katalog.js';
    public const FRONTEND = 'assets/js/hk-frontend.js';
    public const MULTIIMAGEMARKER = 'assets/js/multiimagemarker.js';
    public const MAPMASKE = 'assets/js/map-maske.js';
    public const MAPPINGLAYER = 'assets/js/map-pinglayer.js';
    public const GEOJSONENDPOINTGEMEINDEN = HOLZKATALOG_PLUGIN_PATH . 'data/gemeinden.json';
    public const LEAFLETSIDEPANEL = 'assets/leaflet/leaflet.sidepanel.js';
}

final class HOLZKATALOG_CSS
{
    public const MULTIIMAGEMARKER_EDITOR = 'assets/css/multiimage-marker-editor.css';

    public const FRONTEND_HOLZARTEN = 'assets/css/frontend-holzarten.css';
    public const HK_ADMIN = 'assets/css/hk-admin.css';
    public const ADMIN_HOLZARTEN_GEOSETTINGS = 'assets/css/admin-holzarten-geosettings.css';
    public const ADMIN_HOLZARTEN_SETTINGS = 'assets/css/admin-holzarten-settings.css';
    public const LEAFLET = 'assets/vendor/leaflet/leaflet.css';
    public const FRONTEND_KATALOG = 'assets/css/frontend-katalog.css';
    public const ADMIN = 'assets/css/admin.css';
    public const FRONTEND = 'assets/css/hk-frontend.css';
    public const HK_FUNDORTKARTE = 'assets/css/hk-fundortkarte.css';
    public const LEAFLETSIDEPANEL = 'vendor/leaflet/leaflet.sidepanel.css';
}


final class HOLZKATALOG_ENQUEUE
{
    private static function getCSS(string $handle): string
    {
        return HOLZKATALOG_PLUGIN_URL . 'assets/css/' . $handle . '.css';
    }

    private static function getJS(string $handle): string
    {
        return HOLZKATALOG_PLUGIN_URL . 'assets/js/' . $handle . '.js';
    }

    public static function add(
        string $handle,
        array $dependencies = []
    ): void {

        $css = HOLZKATALOG_PLUGIN_DIR . 'assets/css/' . $handle . '.css';
        $js  = HOLZKATALOG_PLUGIN_DIR . 'assets/js/' . $handle . '.js';
        error_log($js);
        error_log($css);

        if (is_file($css)) {
            wp_enqueue_style(
                $handle,
                self::getCSS($handle),
                $dependencies,
                HOLZKATALOG_VERSION
            );
        }

        if (file_exists($js)) {
            wp_enqueue_script(
                $handle,
                self::getJS($handle),
                $dependencies,
                HOLZKATALOG_VERSION,
                true
            );
        }
    }
}
