<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <?php
    HOLZKATALOG_Adminheader::render('Holzfundorte – Bearbeitung', 'Auf dieser Seite kann ein einzelner Fundort erstellt und bearbeitet werden.');
    ?>
    <form method="post" action="">
        <?php wp_nonce_field('hk_save_fundort', 'hk_fundort_nonce'); ?>
        <input class="pickerfield" type="hidden" id="_hk_origin_lat" name="hk_origin_lat"
            value="<?php echo esc_attr($item['lat'] ?? ''); ?>">
        <input class="pickerfield" type="hidden" id="_hk_origin_lng" name="hk_origin_lng"
            value="<?php echo esc_attr($item['lng'] ?? ''); ?>">
        <input class="pickerfield" type="hidden" id="_hk_origin_zoom" name="hk_origin_zoom"
            value="<?php echo esc_attr($item['zoom'] ?? 13); ?>">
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
                            rows="5"><?php echo esc_textarea(trim($item['description'] ?? '')); ?></textarea>
                        <p class="description">
                            Beschreibung und nähere Angaben zum Fundort.
                        </p>
                    </td>
                <tr>
    <th scope="row">
        <label for="hk_fundortstreetview">StreetView</label>
    </th>
    <td>
        <input
            type="url"
            size="100%"
            id="hk_fundortstreetview"
            name="hk_fundortstreetview"
            placeholder="URL der Straßensicht"
            value="<?php echo esc_attr(trim($item['hk_fundortstreetview'] ?? '')); ?>"
        >

        <iframe 
            style="height:300px"
            class="hk_fundortstreetview_preview"
            loading="lazy"
             src = "https://www.google.com/maps/embed?pb=!4v1797158801489!6m8!1m7!1stcVZygqx0Hn9jR6HFOfsew!2m2!1d53.06044640341428!2d11.11945209336039!3f131.09!4f0!5f1.1924812503605782" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
        ></iframe>
    </td>
</tr>


            </tbody>
        </table>

        <?php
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
                href="<?php echo esc_url(admin_url('admin.php?page=hk_settings_fundorte')); ?>">
                Abbrechen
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