<?php

$item = wp_parse_args($item ?? [], [
    'id'          => '',
    'title'       => '',
    'description' => '',
    'provider'    => 'self',
    'url'         => '',
    'thumbnail'   => '',
    'show_play_button' => 0,
]);

$playbuttons = [
    'wood'    => 'holz.svg',
    'classic' => 'red.svg',
    'minimal' => 'sw.svg',
    'orange' => 'orange.svg',
];

$playbutton = HOLZKATALOG_PLUGIN_URL . 'assets/images/holz-playbutton.svg';
$max_upload = wp_max_upload_size();
?>
<div class="wrap">

    <?php
    render_admin_header(
        'Erstellung und Bearbeitung von Bewegtbilder mit Tonspur',
        'Es können eigene Filme hochgeladen oder Filme von Plattformen referenziert werden.'
    );
    ?>

    <form method="post"
        action=""
        enctype="multipart/form-data">
        <?php wp_nonce_field('hk_save_making_of', 'hk_making_of_nonce'); ?>
        <input type="hidden" name="hk_action" value="hk_save_making_of">
        <input type="hidden" name="hk_making_of_id"
            value="<?php echo esc_attr($item['id']); ?>">

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="hk_making_of_title">Titel</label>
                </th>
                <td>
                    <input type="text"
                        id="hk_making_of_title"
                        name="hk_making_of_title"
                        placeholder="Titel des Kurzfilmes"
                        autocomplete="off"
                        class="regular-text"
                        required
                        value="<?php echo esc_attr($item['title']); ?>">
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="hk_making_of_description">Beschreibung</label>
                </th>
                <td>
                    <textarea id="hk_making_of_description"
                        name="hk_making_of_description"
                        placeholder="Beschreibung des Kurzfilmes"
                        autocomplete="off"
                        class="large-text"
                        rows="5"><?php echo esc_textarea($item['description']); ?></textarea>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="hk_making_of_provider">Videoquelle</label>
                </th>
                <td>
                    <div style="display:flex; align-items:center; gap:12px;">

                        <select id="hk_making_of_provider"
                            name="hk_making_of_provider">

                            <option value="self" <?php selected($item['provider'], 'self'); ?>>
                                Selbst gehostet
                            </option>

                            <option value="youtube" <?php selected($item['provider'], 'youtube'); ?>>
                                YouTube
                            </option>
                            <option value="rumble" <?php selected($item['provider'], 'rumble'); ?>>
                                Rumble
                            </option>
                            <option value="odysee" <?php selected($item['provider'], 'odysee'); ?>>
                                Odysee
                            </option>

                        </select>

                        <img id="hk-provider-logo"
                            src=""
                            alt=""
                            style="width:32px;height:32px;object-fit:contain;">

                    </div>
                </td>
            </tr>
            <tr class="hk-provider-self">
                <th scope="row">
                    <label for="hk_making_of_thumbnail">Vorschaubild</label>
                </th>
                <td>
                    <input type="file"
                        id="hk_making_of_thumbnail"
                        name="hk_making_of_thumbnail"
                        accept="image/jpeg,image/png,image/webp"
                        data-has-thumbnail="<?php echo !empty($item['thumbnail']) ? '1' : '0'; ?>">

                    <div id="hk-thumbnail-preview" style="margin-top:10px;">
                        <?php if (!empty($item['thumbnail'])) : ?>
                            <img
                                src="<?php echo esc_url($item['thumbnail']); ?>"
                                alt="Video-Vorschaubild"
                                style="max-width:240px;height:auto;display:block;">
                        <?php endif; ?>
                    </div>

                    <p class="description">
                        JPG, PNG oder WebP. Das Vorschaubild wird in der Videoliste
                        und später bei der Produktdarstellung verwendet.
                    </p>
                </td>
            </tr>
            <tr class="hk-provider-self">
                <th scope="row"></th>
                <td>
                    <?php
                    $selected = '';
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
                </td>



            </tr>
            <tr class="hk-provider-self">
                <th scope="row">
                    <label for="hk_making_of_show_play_button">
                        Abspielbutton anzeigen
                    </label>
                </th>
                <td>
                    <input
                        type="checkbox"
                        id="hk_making_of_show_play_button"
                        name="hk_making_of_show_play_button"
                        value="1"
                        <?php checked(
                            !empty($item['show_play_button'])
                        ); ?>>
                    <img
                        src="<?php echo esc_url($playbutton); ?>"
                        style="height: 36px; width: auto; vertical-align: middle;"
                        alt="Playbutton">
                    <p class="description">
                        Legt einen Abspielbutton über das Vorschaubild.
                    </p>
                </td>
            </tr>
            <tr class="hk-provider-self">
                <th scope="row">
                    <label for="hk_making_of_file">Videodatei</label>
                </th>
                <td>
                    <input type="file"
                        id="hk_making_of_file"
                        name="hk_making_of_file"
                        accept="video/mp4,video/webm">

                    <p class="description">
                        Erlaubte Formate: MP4 und WebM.
                    </p>
                </td>
            </tr>

            <tr class="hk-provider-url">
                <th scope="row">
                    <label for="hk_making_of_url">Video-URL</label>
                </th>
                <td>
                    <input type="url"
                        id="hk_making_of_url"
                        name="hk_making_of_url"
                        size=32
                        value="<?php echo esc_attr(
                                    in_array($item['provider'], ['rumble', 'youtube', 'odysee'], true)
                                        ? $item['url']
                                        : ''
                                ); ?>"
                        placeholder="https://…">

                    <p class="description">
                        URL des Videos bei YouTube, Rumble oder Odysee. Bei Rumble findet man die Embed-URL unter den drei Punkten.
                    </p>
                    <div class="warnung" style="color:darkred;margin-top:20px">
                        <p>
                            <b>Bei der Nutzung eines externen Providers können sich folgende Nachteile ergeben:</b>
                        </p>
                        <ul>
                            <li>Abhängigkeit von Werbeeinblendungen und den Autoplay-Regelungen des Anbieters.</li>
                            <li>
                                Bereits beim Laden eines extern eingebundenen Videos können personenbezogene
                                Daten, insbesondere die IP-Adresse und Browserinformationen, an den
                                Plattformbetreiber und gegebenenfalls weitere Dritte übermittelt werden.
                                Dies unterliegt den Anforderungen der DSGVO und gegebenenfalls des TDDDG.
                                Je nach Einbindung sind eine vorherige Einwilligung und entsprechende
                                Datenschutzhinweise erforderlich.
                            </li>
                            <li>Es entsteht ein Vertragsverhältnis mit dem Provider. Dadurch können Trafficbeschränkungen gelten oder zusätzliche Kosten entstehen.</li>
                        </ul>
                    </div>
                </td>
            </tr>
            <tr>
                <th scope="row">Videovorschau</th>
                <td>

                    <div id="hk-making-of-preview"
                        style="max-width:640px;"
                        data-video-url="<?php echo esc_url($this->secure_url($item['url'] ?? '')); ?>"
                        data-poster-url="<?php echo esc_url($this->secure_url($item['thumbnail'] ?? '')); ?>"
                        data-playbutton="<?php echo !empty($item['show_play_button']) ? esc_url($this->secure_url($playbutton)) : ''; ?>">
                        <div id="hk-preview-player"></div>

                        <p id="hk-preview-placeholder" class="description">
                            Noch keine Videovorschau verfügbar.
                        </p>
                    </div>
                </td>
            </tr>


        </table>

        <?php submit_button('Video speichern'); ?>

    </form>

    <p>
        <a href="<?php echo esc_url(
                        admin_url('admin.php?page=hk_settings_making_of')
                    ); ?>">
            &larr; Zurück zur Videoliste
        </a>
    </p>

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