<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <?php
    $playbuttons = [
        'wood'    => 'holz.svg',
        'classic' => 'red.svg',
        'minimal' => 'sw.svg',
        'silber' => 'silber.svg'
    ];

    $settings = wp_parse_args(
        get_option(HOLZKATALOG_OPTIONS::PLAYER_SETTINGS, []),
        [
            'playbutton'      => 'wood',
            'playbutton_size' => 60,
        ]
    );

    $selected = $settings['playbutton'];

    if (!isset($playbuttons[$selected])) {
        $selected = 'wood';
    }

    $playbutton = HOLZKATALOG_URL
        . 'assets/images/playbuttons/'
        . $playbuttons[$selected];

    HOLZKATALOG_Adminheader::render(
        'Videoplayer-Einstellungen',
        'Hier kann insbesondere der PLAY-Button gestaltet werden.'
    );
    if (isset($_GET['settings_saved'])) : ?>
        <div class="notice notice-success is-dismissible">
            <p>Player-Einstellungen wurden gespeichert.</p>
        </div>
    <?php endif; ?>

    <form method="post">

        <?php wp_nonce_field('hk_save_player_settings', 'hk_player_settings_nonce'); ?>
        <input
            type="hidden"
            name="hk_action"
            value="hk_save_player_settings">

        <table class="form-table">

            <tr class="hk-provider-self">
                <th scope="row">Playbutton-Design</th>
                <td>
                    <div class="hk-playbutton-selector">

                        <?php
                        $selected = $settings['playbutton'];
                        if (!isset($playbuttons[$selected])) {
                            $selected = 'wood';
                        }
                        $playbutton = HHOLZKATALOG_PLUGIN_PATH
                            . 'assets/images/playbuttons/'
                            . $playbuttons[$selected];
                        foreach ($playbuttons as $value => $filename) :
                            $url = HOLZKATALOG_PLUGIN_PATH
                                . 'assets/images/playbuttons/'
                                . $filename;
                        ?>
                            <label class="hk-playbutton-option">
                                <input type="radio"
                                    name="hk_player_settings[playbutton]"
                                    data-url="<?php echo esc_url($url); ?>"
                                    value="<?php echo esc_attr($value); ?>"
                                    <?php checked($selected, $value); ?>>

                                <img src="<?php echo esc_url($url); ?>"
                                    alt="<?php echo esc_attr($value); ?>">
                            </label>
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
            <tr class="hk-provider-self">
                <th scope="row">
                    <label for="hk_making_of_show_play_button">
                        Größe des Abspielbuttons
                    </label>
                </th>
                <td>
                    <input
                        type="range"
                        min=30
                        max=100
                        step=5
                        size="200"
                        id="hk_making_of_playbuttonsize"
                        name="hk_player_settings[playbutton_size]"
                        value="<?php echo esc_attr($settings['playbutton_size']); ?>">
                    <img
                        src="<?php echo esc_url($playbutton); ?>"
                        style="height: 36px; width: auto; vertical-align: middle;"
                        alt="Playbutton">
                    <p class="description">
                        Legt einen Abspielbutton über das Vorschaubild.
                    </p>
                </td>
            </tr>






        </table>

        <?php submit_button('Einstellungen speichern'); ?>

    </form>
</div>
<style>
    .hk-playbutton-selector {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .hk-playbutton-option {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 96px;
        height: 96px;
        padding: 6px;
        border: 2px solid transparent;
        border-radius: 6px;
        cursor: pointer;
    }

    .hk-playbutton-option input {
        position: absolute;
        opacity: 0;
    }

    .hk-playbutton-option img {
        width: 96px;
        height: 96px;
        object-fit: contain;
        opacity: .4;
        transition: opacity .15s, filter .15s;
    }

    .hk-playbutton-option:has(input:checked) {
        border-color: #2271b1;
        background-image: url('<?php echo esc_url(HOLZKATALOG_PLUGIN_PATH . 'assets/images/playbuttons/_.png'); ?>');
        background-repeat: repeat;
        background-position: center;
    }

    .hk-playbutton-option:has(input:checked) img {
        opacity: 1;
        filter: none;
    }

    .hk-playbutton-option:focus-within {
        outline: 2px solid #2271b1;
        outline-offset: 2px;
    }
</style>