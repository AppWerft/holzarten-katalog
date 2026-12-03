<?php
// Aufgerufen von HOLZKATALOG_Admins::render_related

if (!defined('ABSPATH')) {
    exit;
}

?>
<fieldset class="hk-settings-section">
    <legend>Produkte gleicher Herkunft</legend>

    <table class="form-table">
        <tr>
            <th scope="row">Produktname</th>
            <td>
                <ul>
                    <li><input
                            type="checkbox"
                            id="hk-related-origin-enabled"
                            name="hk_related_settings[same_origin][enabled]"
                            <?php checked($settings['same_origin']['enabled'] ?? 0, 1); ?>
                            value="1"> Name des Produktes</li>
                    <li><input
                            type="checkbox"
                            id="hk-related-origin-enabled"
                            name="hk_related_settings[same_origin][enabled]"
                            <?php checked($settings['same_origin']['enabled'] ?? 0, 1); ?>
                            value="1"> Produktbild</li>
                </ul>

            </td>
        </tr>
    </table>

</fieldset>
<fieldset class="hk-settings-section">
    <legend>Produkte gleichen Holzes</legend>

    <table class="form-table">
        <tr>
            <th scope="row">Produktname</th>
            <td>
                <ul>
                    <li><input
                            type="checkbox"
                            id="hk-related-origin-enabled"
                            name="hk_related_settings[same_origin][enabled]"
                            <?php checked($settings['same_origin']['enabled'] ?? 0, 1); ?>
                            value="1"> Name des Produktes</li>
                    <li><input
                            type="checkbox"
                            id="hk-related-origin-enabled"
                            name="hk_related_settings[same_origin][enabled]"
                            <?php checked($settings['same_origin']['enabled'] ?? 0, 1); ?>
                            value="1"> Produktbild</li>
                </ul>
            </td>
        </tr>
    </table>

</fieldset>