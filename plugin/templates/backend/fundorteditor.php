<?php
if (!defined('ABSPATH')) {
    exit;
}
wp_enqueue_style(
    'hk-sidepanel',
    HOLZKATALOG_PLUGIN_PATH . 'assets/css/hk-sidepanel.css',
    [],
    HOLZKATALOG_VERSION
);
wp_enqueue_style(
    'hk-streetview-preview',
    HOLZKATALOG_PLUGIN_PATH . 'assets/js/hk-streetview-livepreview.js    ',
    [],
    HOLZKATALOG_VERSION
);

?>

<div class="wrap">

    <form method="post" action="">
        <?php wp_nonce_field('hk_save_fundort', 'hk_fundort_nonce'); ?>
        <input class="pickerfield" type="hidden" id="_hk_origin_lat" name="hk_origin_lat"
            value="<?php echo esc_attr($item['lat'] ?? ''); ?>">
        <input class="pickerfield" type="hidden" id="_hk_origin_lng" name="hk_origin_lng"
            value="<?php echo esc_attr($item['lng'] ?? ''); ?>">
        <input class="pickerfield" type="hidden" id="_hk_origin_zoom" name="hk_origin_zoom"
            value="<?php echo esc_attr($item['zoom'] ?? 13); ?>">

        <?php
        error_log('LOAD ITEM: ' . print_r($item, true));
        error_log('LOAD AGS: ' . print_r($item['ags'] ?? null, true));
        ?>
        <input
            type="hidden"
            id="_hk_origin_ags"
            name="hk_origin_ags"
            value="<?php echo esc_attr(wp_json_encode($item['ags'] ?? [])); ?>">
        <input
            type="hidden"
            name="hk_fundort_id"
            value="<?php echo esc_attr($item['id'] ?? ''); ?>">

        <input
            type="hidden"
            name="hk_action"
            value="hk_save_fundort">

        <table class="form-table" role="presentation">
            <tbody>
                <tr>
                    <th scope="row">
                        <label for="hk_fundortname">Name des Holzeinschlagplatzes</label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="hk_fundortname"
                            name="hk_fundortname"
                            value="<?php echo esc_attr($item['name'] ?? ''); ?>"
                            class="regular-text pickerfield"
                            placeholder="Name des Holzeinschlagplatzes">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hk_fundortbeschreibung">Beschreibung</label>
                    </th>
                    <td>
                        <textarea
                            id="hk_fundortbeschreibung"
                            name="hk_fundortbeschreibung"
                            placeholder="Beschreibung des Holzeinschlagplatzes"
                            class="large-text pickerfield"
                            rows="3"><?php echo esc_textarea(trim($item['description'] ?? '')); ?></textarea>

                    </td>
                <tr hidden>
                    <th scope="row">
                        <label for="hk_fundortstreetview">StreetView</label>
                    </th>
                    <td>
                        <textarea
                            id="hk_fundortstreetview"
                            name="hk_fundortstreetview"
                            rows="3"
                            class="large-text"
                            placeholder="Google-Maps-iframe-Code oder Embed-URL einfügen"><?php echo esc_textarea($item['streetview'] ?? ''); ?></textarea>

                        <div id="hk-streetview-preview"
                            style="margin-top:12px; max-width:600px;">
                        </div>
                    </td>
                </tr>


            </tbody>
        </table>

        <?php

        wp_enqueue_style(
            HOLZKATALOG_STYLE_HANDLES::LEAFLETSIDEPANEL,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_CSS::LEAFLETSIDEPANEL,
            [],
            HOLZKATALOG_VERSION
        );

        wp_enqueue_script_module(
            HOLZKATALOG_SCRIPT_HANDLES::ORIGIN_MAP,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_ORIGIN_MAP,
            [],
            HOLZKATALOG_VERSION
        );
        echo wp_kses_post(
            HOLZKATALOG_Settings::render_geomap(
                (int) ($item['zoom'] ?? 13),
                true,
                $item['lat'] ?? '',
                $item['lng'] ?? ''
            )
        );



        ?>
        <p class="submit">
            <a class="button"
                href="<?php echo esc_url(admin_url('admin.php?page=hk_kataloge&tab=fundorte#fundorte')); ?>">
                Abbrechen, zurück zur Liste
            </a>
            <button type="submit"
                name="hk_save_fundort"
                id="hk_save_fundort"
                disabled
                class="button button-primary">
                Speichern
            </button>
        </p>
    </form>

</div>