<div class="wrap">
    <?php
    $playbuttons = [
        'wood'    => 'holz.svg',
        'classic' => 'red.svg',
        'minimal' => 'sw.svg',

    ];
    render_admin_header(
        'Videoplayer-Einstellungen',
        'Hier kann insbesondere der PLAY-Button gestaltet werden.'
    );
    $item = array()
    ?>

    <form method="post">

        <?php wp_nonce_field('hk_save_making_of', 'hk_making_of_nonce'); ?>
        <input type="hidden" name="hk_action" value="hk_save_making_of">
        <input type="hidden" name="hk_making_of_id"
            value="<?php echo esc_attr($item['id']); ?>">

        <table class="form-table">

            <tr class="hk-provider-self">
                <th scope="row">Playbutton-Design</th>
                <td>
                    <div class="hk-playbutton-selector">

                        <?php
                        $selected = $item['playbutton'] ?? 'wood';

                        foreach ($playbuttons as $value => $filename) :
                            $url = HOLZKATALOG_URL
                                . 'assets/images/playbuttons/'
                                . $filename;
                        ?>
                            <label class="hk-playbutton-option">
                                <input type="radio"
                                    name="hk_playbutton"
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
                        id="hk_making_of_playbuttonsize"
                        name="hk_making_of_playbuttonsize">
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
        width: 64px;
        height: 64px;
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
        width: 64px;
        height: 64px;
        object-fit: contain;
        opacity: .4;
       /* filter: grayscale(.6);*/
        transition: opacity .15s, filter .15s;
    }

    .hk-playbutton-option:has(input:checked) {
        border-color: #2271b1;
        background: #f0f6fc;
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