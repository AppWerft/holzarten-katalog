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
            <th scope="row">Überschrift</th>
            <td>

                <input size="32"
                    type="text"
                    placeholder="Überschrift über „Produkte gleichen Fundortes“"
                    id="hk_related_headline_origin_headline"
                    value="<?php echo esc_attr($settings['origin']['headline'] ?? 'Weitere Urnen aus diesem Fundort'); ?>"
                    name="hk_related_settings[origin][headline]">
            </td>
        </tr>
        <tr>
            <th scope="row">Anzeige</th>
            <td>
                <ul>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_origin_name"
                            name="hk_related_settings[origin][name]"
                            value="1"
                            <?php checked($settings['origin']['name'] ?? 0, 1); ?>>
                        <label for="hk_related_origin_name">Name des Produktes</label>
                    </li>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_origin_img"
                            name="hk_related_settings[origin][image]"
                            value="1"
                            <?php checked($settings['origin']['image'] ?? 0, 1); ?>>
                        <label for="hk_related_origin_img">Produktbild</label>
                    </li>
                </ul>
            </td>
        </tr>
        <tr id="hk_related_origin_imgsize_wrapper" hidden>
            <th scope="row">Größe des Produktbildes</th>
            <td>
                <input
                    type="range"
                    min="32"
                    max="320"
                    id="hk_related_origin_imgsize"
                    name="hk_related_settings[origin][image_size]"
                    value="<?php echo esc_attr($settings['origin']['image_size'] ?? 100); ?>">
                <output
                    id="hk_related_origin_imgsize_value"
                    for="hk_related_origin_imgsize">
                    <?php echo esc_html($settings['origin']['image_size'] ?? 100); ?> px
                </output>
            </td>
        </tr>
    </table>
</fieldset>

<fieldset class="hk-settings-section">
    <legend>Produkte gleichen Holzes</legend>

    <table class="form-table">
        <tr>
            <th scope="row">Überschrift</th>
            <td>
                <input size="32"
                    type="text"
                    value="<?php echo esc_attr($settings['wood']['headline'] ?? 'Weitere Urnen aus diesem Holz'); ?>"
                    placeholder="Überschrift über „Produkte gleichen Holzes“"
                    id="hk_related_headline_wood_headline"
                    name="hk_related_settings[wood][headline]">
            </td>
        </tr>
        <tr>
            <th scope="row">Anzeige</th>
            <td>
                <ul>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_wood_name"
                            name="hk_related_settings[wood][name]"
                            value="1"
                            <?php checked($settings['wood']['name'] ?? 0, 1); ?>>
                        <label for="hk_related_wood_name">Name des Produktes</label>
                    </li>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_wood_img"
                            name="hk_related_settings[wood][image]"
                            value="1"
                            <?php checked($settings['wood']['image'] ?? 0, 1); ?>>
                        <label for="hk_related_wood_img">Produktbild</label>
                    </li>
                </ul>
            </td>
        </tr>
        <tr id="hk_related_wood_imgsize_wrapper" hidden>
            <th scope="row">Größe des Produktbildes</th>
            <td>
                <input
                    type="range"
                    min="32"
                    max="320"
                    id="hk_related_wood_imgsize"
                    name="hk_related_settings[wood][image_size]"
                    value="<?php echo esc_attr($settings['wood']['image_size'] ?? 100); ?>">
                <output
                    id="hk_related_wood_imgsize_value"
                    for="hk_related_wood_imgsize">
                    <?php echo esc_html($settings['wood']['image_size'] ?? 100); ?> px
                </output>
            </td>
        </tr>
    </table>
</fieldset>

<fieldset class="hk-settings-section">
    <legend>Darstellung der Trefferliste</legend>

    <table class="form-table">
        <tr>
            <th scope="row">Spalten</th>
            <td>
                <input size="32"
                    type="range"
                    min=1
                    max=6
                    step=1
                    value="<?php echo esc_attr($settings['common']['cols'] ?? 3); ?>"
                    id="hk_related_headline_common_cols"
                    name="hk_related_settings[common][cols]">
            </td>
        </tr>
        <tr>
            <th scope="row">Anzeige</th>
            <td>
                <ul>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_wood_name"
                            name="hk_related_settings[wood][name]"
                            value="1"
                            <?php checked($settings['wood']['name'] ?? 0, 1); ?>>
                        <label for="hk_related_wood_name">Name des Produktes</label>
                    </li>
                    <li>
                        <input
                            type="checkbox"
                            id="hk_related_wood_img"
                            name="hk_related_settings[wood][image]"
                            value="1"
                            <?php checked($settings['wood']['image'] ?? 0, 1); ?>>
                        <label for="hk_related_wood_img">Produktbild</label>
                    </li>
                </ul>
            </td>
        </tr>
        <tr id="hk_related_wood_imgsize_wrapper" hidden>
            <th scope="row">Größe des Produktbildes</th>
            <td>
                <input
                    type="range"
                    min="32"
                    max="320"
                    id="hk_related_wood_imgsize"
                    name="hk_related_settings[wood][image_size]"
                    value="<?php echo esc_attr($settings['wood']['image_size'] ?? 100); ?>">
                <output
                    id="hk_related_wood_imgsize_value"
                    for="hk_related_wood_imgsize">
                    <?php echo esc_html($settings['wood']['image_size'] ?? 100); ?> px
                </output>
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

        class="button button-primary">
        Speichern
    </button>
</p>