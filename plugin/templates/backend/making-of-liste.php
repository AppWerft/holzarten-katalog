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
                            <?php
                            echo esc_html(
                                match ($item['provider'] ?? '') {
                                    'youtube' => 'YouTube',
                                    'vimeo'   => 'Vimeo',
                                    default   => 'Selbst gehostet',
                                }
                            );
                            ?>
                        </td>

                        <td>
                            <?php if (!empty($item['url'])) : ?>
                                <a href="<?php echo esc_url($item['url']); ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    Video öffnen
                                </a>
                            <?php endif; ?>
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

