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
            src="<?php echo esc_url(trim($item['hk_fundortstreetview'] ?? '')); ?>"
            class="hk_fundortstreetview_preview"
            loading="lazy"
            src="https://www.google.com/maps/place/Soven,+29451+Dannenberg+(Elbe)/@53.0604464,11.1194521,16a,60y,131.09h,90t/data=!3m7!1e1!3m5!1stcVZygqx0Hn9jR6HFOfsew!2e0!6shttps:%2F%2Fstreetviewpixels-pa.clients6.google.com%2Fv1%2Fthumbnail%3Fcb_client%3Dmaps_sv.tactile%26w%3D900%26h%3D600%26pitch%3D0%26panoid%3DtcVZygqx0Hn9jR6HFOfsew%26yaw%3D131.08554167922694!7i16384!8i8192!4m6!3m5!1s0x47ae4590ba8ed6ff:0x5b2091a8dd08e2a3!8m2!3d53.0593068!4d11.1192649!16s%2Fg%2F1ydxpx9y_?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D"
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