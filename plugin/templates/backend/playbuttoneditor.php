<?php

if (!defined('ABSPATH')) {
    exit;
}

$watermark_defaults = [
    'url'     => HOLZKATALOG_PLUGIN_PATH . 'assets/images/mike.webp',
    'width'   => 15,
    'opacity' => 0.7,
    'x'       => 85,
    'y'       => 85,
];





$watermark_config = wp_parse_args(
    get_option(HOLZKATALOG_OPTIONS::WATERMARK, []),
    $watermark_defaults
);

?>

<div class="hk-config-editor">
    <h3>Bearbeitung des Abspielknopfes</h3>
    <div id="playbutton-preview"></div>
</div>

<div class="hk-config-editor">
    <h3>Bearbeitung des Watermarks im Video</h3>

    <div
        id="watermark-preview"
        data-background="<?php echo esc_url(HOLZKATALOG_PLUGIN_PATH . 'assets/images/playbuttons/_.png'); ?>"
        data-config="<?php echo esc_attr(wp_json_encode($watermark_config)); ?>"
        data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
        data-nonce="<?php echo esc_attr(wp_create_nonce('hk_widget_options')); ?>"
        data-widget="watermark"
    ></div>
</div>