<div class="wrap">
            <h1>Holzarteneinstellungen in Detailanzeige</h1>
            In der Detailanzeige des Produkte kann optional die Holzart angezeigt werden.
            Folgende Einstellungen gelten für dieses Detail.
            <form method="post" action="options.php">
                <?php settings_fields('hk_holzarten_settings_group'); ?>
                <fieldset class="hk-settings-section">
                    <legend>Anzeige Holzinformationen</legend>

                    <fieldset class="hk-settings-subsection">
                        <legend>Anzeige Holzbild</legend>
                        <table class="form-table">
                            <tr>
                                <th scope="row">Größe in Pixel</th>
                                <td>
                                    <input
                                        type="range"
                                        size="3"
                                        id="hk-wood-size"
                                        name="hk_holzarten_settings[size]"
                                        min="40"
                                        max="300"
                                        step="10"
                                        value="<?php
                                                echo esc_attr(
                                                    get_option('hk_holzarten_settings', [])['size'] ?? ''
                                                );
                                                ?>">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="hk-holzarten-round">Als Kreis darstellen?</label>
                                </th>
                                <td>
                                    <input
                                        type="checkbox"
                                        id="hk-holzarten-round"
                                        name="hk_holzarten_settings[round]"
                                        value="1"
                                        <?php checked(
                                            get_option('hk_holzarten_settings', [])['round'] ?? 0,
                                            1
                                        ); ?>>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="hk-holzarten-lupe">mit Lupe?</label>
                                </th>
                                <td>
                                    <input
                                        type="checkbox"
                                        id="hk-holzarten-lupe"
                                        name="hk_holzarten_settings[lupe]"
                                        value="1"
                                        <?php checked(
                                            get_option('hk_holzarten_settings', [])['lupe'] ?? 0,
                                            1
                                        ); ?>>
                                </td>
                            </tr>
                        </table>

                    </fieldset>
                    <?php
                    $settings = get_option('hk_holzarten_settings', []);
                    $text_fields = [
                        'description' => [
                            'label' => 'Beschreibungstext',
                            'id'    => 'hk-holzarten-description',
                        ],
                        'lat' => [
                            'label' => 'Botanischer Name',
                            'id'    => 'hk-holzarten-lat',
                        ],
                        'ger' => [
                            'label' => 'Deutscher Name',
                            'id'    => 'hk-holzarten-ger',
                        ],
                    ];
                    $text_order = $settings['text_order'] ?? ['description', 'lat', 'ger'];
                    if (is_string($text_order)) {
                        $text_order = explode(',', $text_order);
                    }
                    $text_order = array_values(array_intersect(
                        $text_order,
                        array_keys($text_fields)
                    ));
                    $text_order = array_merge(
                        $text_order,
                        array_diff(array_keys($text_fields), $text_order)
                    );
                    ?>
                    <fieldset class="hk-settings-subsection">
                        <legend>Textanzeigen – Reihenfolge per Drag-and-drop</legend>
                        <input
                            type="hidden"
                            id="hk-text-order"
                            name="hk_holzarten_settings[text_order]"
                            value="<?php echo esc_attr(implode(',', $text_order)); ?>">
                        <ul id="hk-text-sortable" class="hk-text-sortable">
                            <?php foreach ($text_order as $key):
                                $field = $text_fields[$key];
                            ?>
                                <li class="hk-sortable-item" draggable="true"
                                    data-key="<?php echo esc_attr($key); ?>">
                                    <span class="dashicons dashicons-menu hk-drag-handle"></span>
                                    <label for="<?php echo esc_attr($field['id']); ?>">
                                        <?php echo esc_html($field['label']); ?>
                                    </label>
                                    <input
                                        type="checkbox"
                                        id="<?php echo esc_attr($field['id']); ?>"
                                        name="hk_holzarten_settings[<?php echo esc_attr($key); ?>]"
                                        value="1"
                                        <?php checked($settings[$key] ?? 0, 1); ?>>

                                </li>
                            <?php endforeach; ?>

                        </ul>
                    </fieldset>

                </fieldset>
                <?php
                $settings = wp_parse_args(
                    get_option('hk_holzarten_settings', []),
                    [
                        'size'        => 120,
                        'round'       => 0,
                        'lupe'        => 0,
                        'description' => 0,
                        'lat'         => 0,
                        'ger'         => 0,
                        'text_order'  => ['description', 'lat', 'ger'],
                    ]
                );

                $size = absint($settings[HOLZKATALOG_OPTIONS::SIZE]);
                $round = !empty($settings[HOLZKATALOG_OPTIONS::ROUND]);
                $lupe = !empty($settings[HOLZKATALOG_OPTIONS::LUPE]);
                submit_button('Einstellungen speichern'); ?>

                <fieldset class="vorschau">
                    <legend>Vorschau der Holzansicht</legend>
                    <div class="hk-preview-wrapper">

                        <div class="hk-preview">
                            <img
                                id="hk-wood-preview"
                                class="<?php echo $lupe ? 'hk-wood-zoom' : ''; ?>"
                                src="<?php echo esc_url(HOLZKATALOG_URL . 'assets/images/liveholz.webp'); ?>"
                                alt="Vorschau Holzbild in Holzurnenanzeige"
                                style="margin-top:10px;width: <?php echo esc_attr($size); ?>px;
                                    height: <?php echo esc_attr($size); ?>px;
                                    object-fit: cover;
                                    border-radius: <?php echo $round ? '50%' : '0'; ?>;">
                            <div id="hk_beschreibung">Beschreibung</div>
                            <div id="hk_holzname">Name des Holzes</div>
                            <div id="hk_botname"> Botanischer Name</div>


                        </div>
                    </div>
                </fieldset>


            </form>
        </div>