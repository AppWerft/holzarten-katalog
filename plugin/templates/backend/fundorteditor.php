<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>Holzfundorte – Bearbeitung</h1>

    <form method="post" action="">
        <input type="hidden" id="_hk_origin_lat">
        <input type="hidden" id="_hk_origin_lng">
        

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
                            class="regular-text"
                            placeholder="Name des Holzeinschlagplatzes"
                        >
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
                            class="large-text"
                            rows="5"
                            placeholder="Beschreibung des Holzeinschlagplatzes"
                        ></textarea>
                        <p class="description">
                            Beschreibung und nähere Angaben zum Fundort.
                        </p>
                    </td>
                </tr>
            </tbody>
        </table>

        <?php echo HOLZKATALOG_Settings::render_geomap(); ?>

    </form>
</div>