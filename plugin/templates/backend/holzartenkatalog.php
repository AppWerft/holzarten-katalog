<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
            <h1>Holzartenkatalog – Darstellung</h1>
            <p>Einstellungen für die öffentliche Holzartenübersicht. Für die Darstellung der Hölzer gelten die Einstellungen aus HOLZARTEN</p>
            <form id="hk-katalog-settings-form" method="post" action="options.php">
                <?php settings_fields(HOLZKATALOG_SETTINGSGROUP::KATALOG); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Sortierung</th>
                        <td>
                            <select name="hk_katalog_settings[sortierung]">
                                <option value="name"
                                    <?php selected($settings[HOLZKATALOG_OPTIONS::SORTIERUNG], 'name'); ?>>
                                    Deutscher Name
                                </option>
                                <option value="latin"
                                    <?php selected($settings[HOLZKATALOG_OPTIONS::SORTIERUNG], 'latin'); ?>>
                                    Botanischer Name
                                </option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Bilder anzeigen</th>
                        <td>
                            <input
                                type="checkbox"
                                name="hk_katalog_settings[bilder]"
                                value=1
                                <?php checked($settings[HOLZKATALOG_OPTIONS::BILDER], 1); ?>>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">nur Hölzer für die es Produkte gibt</th>
                        <td>
                            <input
                                type="checkbox"
                                name="hk_katalog_settings[nurprodukte]"
                                value=1
                                <?php checked($settings[HOLZKATALOG_OPTIONS::NURPRODUKTE], 1); ?>>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Anzahl der Spalten</th>
                        <td>
                            <select name="hk_katalog_settings[spalten]">
                                <?php for ($i = 1; $i <= 6; $i++) : ?>
                                    <option
                                        value="<?php echo absint($i); ?>"
                                        <?php selected($settings[HOLZKATALOG_OPTIONS::SPALTEN], $i); ?>>
                                        <?php echo absint($i); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Darstellung als<br>Material Design Cards</th>
                        <td>
                            <input
                                type="checkbox"
                                name="hk_katalog_settings[card]"
                                value="1"
                                <?php checked($settings[HOLZKATALOG_OPTIONS::CARD] ?? 0, 1); ?>>

                        </td>
                    </tr>
                </table>

                <div style="display: flex; align-items: center; gap: 10px;">

                    <button type="button" class="button" id="hk-settings-cancel">
                        Abbrechen
                    </button>

                    <?php submit_button('Einstellungen speichern'); ?>

                </div>
            </form>

            <fieldset class="vorschau">
                <legend>Vorschau der Holzartenübersicht:</legend>

                <div id="hk-katalog-preview">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is generated internally; dynamic values are escaped in render_catalog().
                    echo HOLZKATALOG_Frontend::render_catalog($settings);
                    ?>
                </div>
            </fieldset>
            <h2>Verwendung auf öffentlicher Seite (Frontend)</h2>
            <p>
                Diese Hölzerübersicht kann auf jeder Seite mit dem Shortcode <code>[hk_holzarten]</code> eingebunden werden.
                Falls Elementor eingesetzt wird, muss man im Widget-Suchfeld nach <b>Shortcode</b>, um dort <code>[hk_holzarten]</code>
                einzutragen.<br>
                <img
                    style="width:200px;"
                    src="<?php echo esc_url(
                                HOLZKATALOG_PLUGIN_PATH . 'assets/images/shortcode.png'
                            ); ?>"
                    alt="Shortcode"><br>
                Zukünftig wird es auch Parameter geben.
            </p>
        </div>