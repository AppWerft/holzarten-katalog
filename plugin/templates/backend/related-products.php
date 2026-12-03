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
        <tr>
            <th>Größe des Produktbildes</th>
            <td>
                <input
                    type="range"
                    min="32"
                    max="320"
                    id="hk-related-origin-enabled"
                    name="hk_related_settings[same_origin][enabled]"
                    value="100">
            </td>
        </tr>
    </table>

</fieldset>
<fieldset class="hk-settings-section">
    <legend>Produkte gleichen Holzes</legend>
    <table class="form-table">
        <tr>
            <th scope="row">Produkt</th>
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
        <tr>
            <th>Größe des Produktbildes</th>
            <td>
                <input
                    type="range"
                    min="32"
                    max="320"
                    id="hk-related-origin-enabled"
                    name="hk_related_settings[same_origin][enabled]"
                    value="100">
            </td>
        </tr>
    </table>

</fieldset>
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