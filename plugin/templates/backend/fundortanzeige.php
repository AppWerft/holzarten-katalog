<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
 

    <form
    method="post"
    action="<?php echo esc_url(
        admin_url('options.php')
    ); ?>#hk-tab-hk_darstellungen_fundorte"
>
        <?php settings_fields(HOLZKATALOG_SETTINGSGROUP::FUNDORTE); ?>
        <fieldset class="hk-settings-section">
            <legend>Karteneinstellungen auf der öffentlichen Produktdetailseite</legend>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="hk-tile-provider">
                            Kartenanbieter
                        </label>
                    </th>
                    <td>
                        <select
                            name="hk_map_settings[tile_provider]"
                            id="hk-tile-provider">
                            <?php foreach ($providers as $key => $label) : ?>
                                <option
                                    value="<?php echo esc_attr($key); ?>"
                                    <?php selected($selected, $key); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">
                            Beachte die jeweiligen Lizenz- und Nutzungsbedingungen
                            des Kartenanbieters.
                        </p>
                    </td>
                </tr>
                <tr id="hk-map-apikey-wrapper" style="display:none">
                    <th scope="row">Eingabe Schlüssel</th>
                    <td>
                        <input
                            type="hidden"
                            name="hk_map_settings[apikey_key]"
                            id="hk-map-apikey-key-form"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::APIKEY_KEY] ?? ''); ?>">
                        <input
                            type="text"
                            readonly
                            disabled
                            size="6"
                            id="hk-map-apikey-key"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::APIKEY_KEY] ?? ''); ?>">&nbsp;=&nbsp;
                        <input
                            size="20"
                            type="text"
                            id="hk-map-apikey-value"
                            name="hk_map_settings[apikey]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::APIKEY] ?? ''); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hk-map-height">
                            Kartenhöhe
                        </label>
                    </th>
                    <td>
                        <input
                            type="range"
                            id="hk-map-height"
                            name="hk_map_settings[height]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::HEIGHT]); ?>"
                            min="80"
                            max="600"
                            step="10">
                        <span class="description">
                            Pixel (80–400)
                        </span>
                    </td>
                </tr>

                <tr hidden>
                    <th scope="row">
                        <label for="hk-map-width">
                            Kartenbreite
                        </label>
                    </th>
                    <td>
                        <input
                            type="range"
                            id="hk-map-width"
                            name="hk_map_settings[width]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::WIDTH]); ?>"
                            min="20"
                            max="100"
                            step="5">
                        <span class="description">
                            Prozent (20–100 %)
                        </span>
                    </td>
                </tr>

                <tr hidden>
                    <th scope="row">
                        <label for="hk-map-radius">
                            Eckenradius
                        </label>
                    </th>
                    <td>
                        <input
                            type="range"
                            id="hk-map-radius"
                            name="hk_map_settings[radius]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::RADIUS]); ?>"
                            min="0"
                            max="50"
                            step="1">
                        <span class="description">
                            Pixel (0–50)
                        </span>
                    </td>
                </tr>
                            
                <tr hidden>
                    <th scope="row">
                        <label for="hk-map-position">
                            Ausrichtung
                        </label>
                    </th>
                    <td>
                        <select
                            id="hk-map-position"
                            name="hk_map_settings[position]"
                            style="width: 12em;">
                            <option
                                value="left"
                                <?php selected($settings[HOLZKATALOG_OPTIONS::POSITION], 'left'); ?>>
                                Links
                            </option>

                            <option
                                value="center"
                                <?php selected($settings[HOLZKATALOG_OPTIONS::POSITION], 'center'); ?>>
                                Mittig
                            </option>

                            <option
                                value="right"
                                <?php selected($settings[HOLZKATALOG_OPTIONS::POSITION], 'right'); ?>>
                                Rechts
                            </option>
                        </select>
                    </td>
                </tr>
                            
                <tr>
                    <th scope="row">
                        <label for="hk-map-priority">
                            Position in WooCommerce
                        </label>
                    </th>
                    <td>
                        <input
                            type="number"
                            id="hk-map-priority"
                            name="hk_map_settings[priority]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::PRIORITY]); ?>"
                            min="1"
                            max="100">
                        <p class="description">
                            Hook-Priorität: Ein kleinerer Wert bedeutet eine
                            frühere Ausgabe. Standard: 35.
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="hk-map-pingcolor">
                            Farbe des Geostandortes (Ping)
                        </label>
                    </th>
                    <td>
                        <?php error_log(print_r($settings, true)); ?>
                        <input
                            type="text"
                            class="jscolor"
                            data-jscolor="{format:'hexa', alphaChannel:true}"
                            id="<?php echo esc_attr(HOLZKATALOG_OPTIONS::PINGCOLOR); ?>"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::PINGCOLOR); ?>]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::PINGCOLOR]); ?>">

                        <p class="description">
                            Farbe des Markierungseffekts auf der Karte.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="hk-map-pingsize">
                            Größe des Geostandortes (Ping)
                        </label>
                    </th>
                    <td>
                       
                        <input
                            type="range"
                            min="20"
                            max="200"
                            step="5"
                            id="<?php echo esc_attr(HOLZKATALOG_OPTIONS::PINGSIZE); ?>"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::PINGSIZE); ?>]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::PINGCSIZE]); ?>">

                        <p class="description">
                            Größe des Markierungseffekts auf der Karte.
                        </p>
                    </td>
                </tr>
                
                <tr hidden>
                    <th scope="row">
                        <label for="hk-map-allowzoom">
                            Karte ist zoombar
                        </label>
                    </th>
                    <td>
                        <input
                            type="checkbox"
                            id="hk-map-allowzoom"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::ALLOW_ZOOM); ?>]"
                            value="1"
                            <?php checked(
                                !empty($settings[HOLZKATALOG_OPTIONS::ALLOW_ZOOM])
                            ); ?>>
                    </td>
                </tr>
                <tr hidden>
                    <th scope="row">
                        <label for="hk-map-allowzoom">
                            Karte ist verschieblich
                        </label>
                    </th>
                    <td>
                        <input
                            type="checkbox"
                            id="<?php echo esc_attr(HOLZKATALOG_OPTIONS::ALLOW_PAN) ?>"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::ALLOW_PAN) ?>]"
                            value="1"
                            <?php checked(
                                !empty($settings[HOLZKATALOG_OPTIONS::ALLOW_PAN])
                            ); ?>>
                    </td>
                   </tr>
                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr(HOLZKATALOG_OPTIONS::ONLYAREA) ?>">
                            Größe des Bereiches
                        </label>
                    </th>
                    <td>
                        <input
                            type="range"
                            id="<?php echo esc_attr(HOLZKATALOG_OPTIONS::ONLYAREA) ?>"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::ONLYAREA) ?>]"
                            min="0"
                            max="50"
                            step="5"
                            value="<?php echo esc_attr(HOLZKATALOG_OPTIONS::ONLYAREA) ?>">
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="<?php echo esc_attr(HOLZKATALOG_OPTIONS::MASKENFARBE) ?>">
                            Farbe hinter der Karte
                        </label>
                    </th>
                    <td>
                        <input
                            type="text"
                            class="jscolor"
                            data-jscolor="{format:'hexa', alphaChannel:true}"
                            id="<?php echo esc_attr(HOLZKATALOG_OPTIONS::MASKENFARBE) ?>"
                            name="hk_map_settings[<?php echo esc_attr(HOLZKATALOG_OPTIONS::MASKENFARBE) ?>]"
                            value="<?php echo esc_attr($settings[HOLZKATALOG_OPTIONS::MASKENFARBE]); ?>">
                    </td>
                </tr>
            </table>
        </fieldset>
        <fieldset class="hk-settings-section">
            <legend>Sichtbarkeit und Reihenfolge auf der Produktdetailseite</legend>

            <table class="form-table">
                <tr>
                    <th scope="row">Anzuzeigende Elemente</th>
                    <td>
                        <?php
                        $detail_order = $settings['detail_order'] ?? [
                            'fundortbeschreibung',
                            'karte',
                            'holzbeschreibung'
                        ];
                        ?>

                        <?php
                        $detail_items = [
                            'fundortbeschreibung' => [
                                'id'   => 'hk-anzeigefundort',
                                'name' => 'anzeigefundort',
                                'label' => 'Fundortbeschreibung',
                                'checked' => !empty($settings['anzeigefundort']),
                            ],
                            'karte' => [
                                'id'   => 'hk-anzeigekarte',
                                'name' => 'anzeigekarte',
                                'label' => 'Fundortkarte',
                                'checked' => !empty($settings['anzeigekarte']),
                            ],
                            'holzbeschreibung' => [
                                'id'   => 'hk-anzeigeholztext',
                                'name' => 'anzeigeholztext',
                                'label' => 'Holzbeschreibung',
                                'checked' => !empty($settings['anzeigeholztext']),
                            ],
                        ];
                        ?>

                        <ul id="hk-detail-order" class="hk-sortable-list">

                            <?php foreach ($detail_order as $key):
                                if (!isset($detail_items[$key])) {
                                    continue;
                                }

                                $item = $detail_items[$key];
                            ?>
                                <li data-key="<?php echo esc_attr($key); ?>" draggable="true">
                                    <span class="dashicons dashicons-menu"></span>

                                    <label>
                                        <input
                                            type="checkbox"
                                            id="<?php echo esc_attr($item['id']); ?>"
                                            name="hk_map_settings[<?php echo esc_attr($item['name']); ?>]"
                                            value="1"
                                            <?php checked($item['checked']); ?>>
                                        <?php echo esc_html($item['label']); ?>
                                    </label>
                                </li>
                            <?php endforeach; ?>

                        </ul>

                        <input
                            type="hidden"
                            id="hk-detail-order-input"
                            name="hk_map_settings[detail_order]"
                            value="<?php echo esc_attr(implode(',', $detail_order)); ?>">



                    </td>
                </tr>
            </table>
            <p class="description">
                Reihenfolge durch Ziehen der Elemente verändern.
                Die Checkboxen steuern die Sichtbarkeit.
            </p>
        </fieldset>

        <p class="description">
            Wenn gesetzt, kann der Shopbesucher mit der Karte interagieren.
            Das verbraucht mehr API-Zugriffe auf den Kachelanbieter – eine Sperre ist interessant, wenn ein limnitierter Kartenanbieter genutzt wird.
        </p>

        <div style="display: flex; align-items: center; gap: 10px;">

            <button
                onclick="window.location.reload()"
                type="button"
                class="button"
                id="hk-settings-cancel">
                Abbrechen
            </button>

            <?php submit_button('Einstellungen speichern'); ?>

        </div>

    </form>

    <fieldset class="vorschau" id="settings-preview-fieldset">
        <legend>Vorschau</legend>

        <div id="preview-fundort-text">
            Platzhalter für Fundortbeschreibungstext aus Fundortliste. Der Text kann sicher auch mehrzeilig sein.
        </div>

        <div id="preview-fundort-map"
            data-geojson="<?php echo HOLZKATALOG_JS::GEOJSON_GEMEINDEN ?>">
            
            <div id="settings-preview-wrapper">
                <div id="settings-preview-map"></div>
            </div>
        </div>

        <div id="preview-holz-text">
            Platzhalter für Holzartbeschreibungstext aus Holztabelle
        </div>
    </fieldset>
    <h2>Verwendung auf öffentlicher Shop-Seite (Frontend)</h2>
    Die Karte wird automatisch in den Beschreibungsblock des Produkte eingefügt, wobei die Position den Bezug zum Fundort hergestellt wird.
    Ist kein Fundort angegeben, entfällt die Karte.
</div>
<style>
    
</style>