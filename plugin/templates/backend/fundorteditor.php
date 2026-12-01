<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Holzfundorte – Bearbeitung</h1>
    <form method="post" action="">
        <?php wp_nonce_field('hk_save_fundort', 'hk_fundort_nonce'); ?>
        <input type="hidden" id="_hk_origin_lat" name="hk_origin_lat"
            value="<?php echo esc_attr($item['lat'] ?? ''); ?>">
        <input type="hidden" id="_hk_origin_lng" name="hk_origin_lng"
            value="<?php echo esc_attr($item['lng'] ?? ''); ?>">
        <input type="hidden" id="_hk_origin_zoom" name="hk_origin_zoom"
            value="<?php echo esc_attr($item['zoom'] ?? 13); ?>">
        <input
            type="hidden"
            name="hk_fundort_id"
            value="<?php echo esc_attr($item['id'] ?? ''); ?>">
        <input
            class="pickerfield"
            type="hidden"
            id="_hk_origin_lat"
            name="hk_origin_lat">
        <input
            class="pickerfield"
            type="hidden"
            id="_hk_origin_lng"
            name="hk_origin_lng">
        <input
            class="pickerfield"
            type="hidden"
            id="_hk_origin_zoom"
            name="hk_origin_zoom">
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
                            rows="5"><?php echo esc_textarea(trim($item['description'] ?? '')); ?></textarea>
                        <p class="description">
                            Beschreibung und nähere Angaben zum Fundort.
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php
        echo HOLZKATALOG_Settings::render_geomap(
            (int) ($item['zoom'] ?? 13),
            true,
            $item['lat'] ?? '',
            $item['lng'] ?? ''
        );
        ?>
        <p class="submit">
            <button type="button"
                id="hk-cancel-fundort"
                class="button"
                onclick="document.location.reload();">
                Abbrechen
            </button>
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