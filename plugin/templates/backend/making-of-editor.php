<?php
$item = wp_parse_args($item ?? [], [
    'id'          => '',
    'title'       => '',
    'description' => '',
    'provider'    => 'self',
    'url'         => '',
]);
?>

<div class="wrap">

    <h1>
        <?php echo $item['id'] ? 'Making-of-Video bearbeiten' : 'Neues Making-of-Video'; ?>
    </h1>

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

                          <!--  <option value="vimeo" <?php selected($item['provider'], 'vimeo'); ?>>
                                Vimeo
                            </option>-->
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
            <tr>
                <th scope="row">
                    <label for="hk_making_of_thumbnail">Vorschaubild</label>
                </th>
                <td>
                    <input type="file"
                        id="hk_making_of_thumbnail"
                        name="hk_making_of_thumbnail"
                        accept="image/jpeg,image/png,image/webp">

                    <?php if (!empty($item['thumbnail'])) : ?>
                        <p>
                            <img
                                src="<?php echo esc_url($item['thumbnail']); ?>"
                                alt="Video-Vorschaubild"
                                style="max-width:240px;height:auto;display:block;margin-top:10px;">
                        </p>
                    <?php endif; ?>

                    <p class="description">
                        JPG, PNG oder WebP. Das Vorschaubild wird in der Videoliste
                        und später bei der Produktdarstellung verwendet.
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
                        <?php if ($item['provider'] === 'self' && $item['url']) : ?>
                            <br>Es ist bereits eine Videodatei hinterlegt.
                            <a href="<?php echo esc_url($item['url']); ?>"
                                target="_blank" rel="noopener noreferrer">
                                Aktuelles Video öffnen
                            </a>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>

            <tr class="hk-provider-url" style="border:3px dotted green">
                <th scope="row">
                    <label for="hk_making_of_url">Video-URL</label>
                </th>
                <td>
                    <input type="url"
                        id="hk_making_of_url"
                        name="hk_making_of_url"
                        size=32
                        value="<?php echo esc_attr(
                                    in_array($item['provider'], ['youtube','odysee'], true)
                                        ? $item['url']
                                        : ''
                                ); ?>"
                        placeholder="https://…">

                    <p class="description">
                        URL des Videos bei YouTube oder Odysee.
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row">Videovorschau</th>
                <td>
                    <div id="hk-making-of-preview"
                        style="max-width:640px;">

                        <div id="hk-preview-player"></div>

                        <p id="hk-preview-placeholder" class="description">
                            Hier erscheint die Videovorschau.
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

<script>
    jQuery(function($) {

        const $provider = $('#hk_making_of_provider');

        function toggleProviderFields() {
            const provider = $provider.val();

            $('.hk-provider-self').toggle(provider === 'self');
            $('.hk-provider-url').toggle(
                provider === 'youtube' || provider === 'vimeo'
            );
        }

        $provider.on('change', toggleProviderFields);

        toggleProviderFields();

    });
</script>