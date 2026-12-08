<div class="wrap">
    <?php
    // Playerkram
    wp_enqueue_script(
        HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER,
        HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
        [HOLZKATALOG_SCRIPT_HANDLES::MAKINGOFPLAYER],
        HOLZKATALOG_VERSION,
        true
    );
    render_admin_header(
        'Verwaltung der Liste der Bewegtbilder mit Tonspur',
        'Jedem Produkt kann ein Bewegtbild zugefügt werden. Es erscheint dann auf der Produktdetailseite.'
    );
    ?>

    <div style="margin:10px 0">
        <a href="<?php echo esc_url(
                        admin_url('admin.php?page=hk_settings_making_of&action=new')
                    ); ?>" class="page-title-action">
            Neues Bewegtbild hinzufügen
        </a>
    </div>
    <hr class="wp-header-end">

    <table class="widefat striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Beschreibung</th>
                <th>Lagerort</th>
                <th>Vorschau</th>
                <th style="width:90px">Aktionen</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($items)) : ?>

                <?php foreach ($items as $item) : ?>
                    <tr>
                        <td>
                            <strong>
                                <?php echo esc_html($item['title'] ?? ''); ?>
                            </strong>
                        </td>

                        <td>
                            <?php echo esc_html($item['description'] ?? ''); ?>
                        </td>

                        <!-- Provider -->
                        <td style="text-align:center; vertical-align:middle;">
                            <?php $provider = $item['provider'] ?? 'self';
                            $provider_logos = [
                                'self'    => 'self.svg',
                                'youtube' => 'youtube.svg',
                                'odysee'  => 'odysee.svg',
                                'rumble' => 'rumble.svg'
                            ];

                            $logo = $provider_logos[$provider] ?? 'self.svg';

                            ?>
                            <img
                                src="<?php echo esc_url(HOLZKATALOG_URL . 'assets/images/' . $logo); ?>"
                                alt="<?php echo esc_attr($provider); ?>"
                                title="<?php echo esc_attr($provider); ?>"
                                width="48"
                                height="48"
                                style="display:block;">
                        </td>

                        <!-- Videovorschau -->

                        <td>
                            <?php if (!empty($item['url'])) : ?>
<?php  
error_log( esc_url(set_url_scheme($item['url'], 'https'))); 
?>"
                                     
                                <?php if ($provider === 'self') : ?>

                                    <div
                                        class="hk-making-of-list-preview"
                                        data-video-url="<?php echo esc_url($this->secure_url($item['url'] ?? '')); ?>"
                        data-poster-url="<?php echo esc_url($this->secure_url($item['thumbnail'] ?? '')); ?>" 
                        data-playbutton="<?php echo !empty($item['show_play_button']) ? esc_url($this->secure_url($playbutton)) : ''; ?>"

                                        data-video-url="<?php echo esc_url(set_url_scheme($item['url'], 'https')); ?>"
                                        data-poster-url="<?php echo esc_url(set_url_scheme($item['thumbnail'] ?? '', 'https')); ?>" 
                                        data-playbutton="
                                        <?php
                                        echo !empty($item['show_play_button'])
                                            ? esc_url(HOLZKATALOG_URL . 'assets/images/holz-playbutton.svg')
                                            : '';
                                        ?>">
                                    </div>

                                <?php else : ?>

                                    <?php
                                    $embed_url = HOLZKATALOG_MakingOf::get_embed_url(
                                        $provider,
                                        $item['url']
                                    );
                                    ?>

                                    <?php if ($embed_url) : ?>
                                        <iframe
                                            src="<?php echo esc_url($embed_url); ?>"
                                            width="220"
                                            height="124"
                                            loading="lazy"
                                            allowfullscreen
                                            style="border:0;">
                                        </iframe>
                                    <?php endif; ?>

                                <?php endif; ?>

                            <?php endif; ?>
                        </td>



                        <!--  Aktionen   -->
                        <td style="text-align:center; vertical-align:middle;">

                            <a href="<?php echo esc_url(
                                            admin_url(
                                                'admin.php?page=hk_settings_making_of&edit=' .
                                                    rawurlencode($item['id'])
                                            )
                                        ); ?>">
                                <img
                                    title="Video  bearbeiten"
                                    style="width:30px;"
                                    src="<?php echo esc_url(
                                                HOLZKATALOG_URL . 'assets/images/edit.svg'
                                            ); ?>"
                                    alt="Bearbeiten">
                            </a>&nbsp;<a href="<?php echo esc_url(
                                                    wp_nonce_url(
                                                        admin_url(
                                                            'admin-post.php?action=hk_delete_making_of&id=' .
                                                                rawurlencode($item['id'])
                                                        ),
                                                        'hk_delete_making_of_' . $item['id']
                                                    )
                                                ); ?>"
                                onclick="return confirm('Dieses Video wirklich löschen?');">
                                <img
                                    style="width:28px;"
                                    src="<?php echo esc_url(
                                                HOLZKATALOG_URL . 'assets/images/delete.svg'
                                            ); ?>"
                                    alt="Löschen">
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else : ?>

                <tr>
                    <td colspan="5">Noch keine Videos vorhanden.</td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>


</div>
<style>
    /* video */
    .hk-making-of-list-preview .hk-video-preview {
        width: 220px;
        height: 124px;
        border-radius: 5px;
    }

    .hk-making-of-list-preview .hk-video-poster-wrapper,
    .hk-making-of-list-preview .hk-video-preview video {
        width: 100%;
        height: 100%;
    }

    .hk-making-of-list-preview .hk-video-poster {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .hk-making-of-iframe {
        width: 220px;
        height: 124px;
        border: 0;
        border-radius: 5px;
    }
</style>