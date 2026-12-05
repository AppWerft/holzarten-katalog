<div class="wrap">
    <h1 class="wp-heading-inline">
        Verwaltung der Liste der Gemachtwie-Bewegtbilder mit Tonspur
    </h1>
    <div style="margin:10px 0">
        <a href="<?php echo esc_url(
                        admin_url('admin.php?page=hk_settings_making_of&action=new')
                    ); ?>" class="page-title-action">
            Neues Video hinzufügen
        </a>
    </div>
    <hr class="wp-header-end">

    <table class="widefat striped">
        <thead>
            <tr>
                <th>Name</th>
                <th>Beschreibung</th>
                <th>Videoanbieter</th>
                <th>Vorschau</th>
                <th>Aktionen</th>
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

                        <td>
                            <?php $provider = $item['provider'] ?? 'self';

                            $provider_logos = [
                                'self'    => 'self.svg',
                                'youtube' => 'youtube.svg',
                                'odysee'  => 'odysee.svg',
                            ];

                            $logo = $provider_logos[$provider] ?? 'self.svg';

                            ?>
                            <img
                                src="<?php echo esc_url(HOLZKATALOG_URL . 'assets/images/' . $logo); ?>"
                                alt="<?php echo esc_attr($provider); ?>"
                                title="<?php echo esc_attr($provider); ?>"
                                width="32"
                                height="32"
                                style="display:block;">
                        </td>


                        <td>
                            <?php if (!empty($item['url'])) : ?>

                                <?php if ($provider === 'self') : ?>

                                    <video
                                        src="<?php echo esc_url($item['url']); ?>"
                                        controls
                                        preload="none"
                                        style="width:220px; max-width:100%; height:auto;">
                                    </video>

                                <?php elseif ($provider === 'youtube' || $provider === 'odysee') : ?>

                                    <?php $embed_url = HOLZKATALOG_MakingOf::get_embed_url($provider, $item['url']); ?>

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
                        <td>

                            <a href="<?php echo esc_url(
                                            admin_url(
                                                'admin.php?page=hk_settings_making_of&edit=' .
                                                    rawurlencode($item['id'])
                                            )
                                        ); ?>">
                                <img
                                    style="width:30px;"
                                    src="<?php echo esc_url(
                                                HOLZKATALOG_URL . 'assets/images/edit.svg'
                                            ); ?>"
                                    alt="Bearbeiten">
                            </a>

                            &nbsp;

                            <a href="<?php echo esc_url(
                                            wp_nonce_url(
                                                admin_url(
                                                    'admin-post.php?action=hk_delete_item&id='
                                                        . rawurlencode($item['id'])
                                                ),
                                                'holzkatalog_delete_item_' . $item['id']
                                            )
                                        ); ?>"
                                onclick="return confirm('Diese Holzart wirklich löschen?');">

                                <img
                                    style="width:28px;"
                                    src="<?php echo esc_url(
                                                HOLZKATALOG_URL . 'assets/images/delete.svg'
                                            ); ?>"
                                    alt="Löschen">

                            </a>

                        </td>
                        <td>
                            <a href="<?php echo esc_url(
                                            admin_url(
                                                'admin.php?page=hk_settings_making_of&edit=' .
                                                    rawurlencode($item['id'])
                                            )
                                        ); ?>">
                                Bearbeiten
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