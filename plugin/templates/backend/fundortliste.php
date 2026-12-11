<?php
if (!defined('ABSPATH')) {
    exit;
}

?>

<div class="wrap">
    <?php
    HOLZKATALOG_Adminheader::render('Liste der Holzfundorte', 'Auf dieser Seite kann die Liste der Fundorte bearbeitet werden.')
    ?>

    <a href="<?php echo esc_url(
                    admin_url('admin.php?page=hk_settings_fundorte&new=1')
                ); ?>" class="page-title-action">
        Neuen Fundort anlegen
    </a>

    <hr class="wp-header-end">
    <br>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>Bezeichnung</th>
                <th>Beschreibung</th>
                <th>Produkte</th>
                <th>Koordinaten</th>
                <th>Zoomlevel</th>
                <th>Aktionen</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($items)) : ?>

                <tr>
                    <td colspan="3">
                        Noch keine Fundorte vorhanden.
                    </td>
                </tr>

            <?php else : ?>
                <?php
                $items = HOLZKATALOG_Fundortkarte::getProductsByFundorte($items);
                error_log(print_r($items, true));
                ?><?php foreach ($items as $item) : ?>

                <tr>
                    <td>
                        <strong>
                            <a href="<?php echo esc_url(
                                            admin_url(
                                                'admin.php?page=hk_settings_fundorte&edit='
                                                    . rawurlencode($item['id'])
                                            )
                                        ); ?>">
                                <?php echo esc_html($item['name'] ?? ''); ?>
                            </a>
                        </strong>
                    </td>

                    <td>
                        <?php
                        HOLZKATALOG_Longtext::render($item['description'] ?? '', [
                            'height' => '6em',
                        ]);
                        ?>
                    </td>
                    <td>
                        <?php if (!empty($item['products'])) : ?>
                            <?php foreach ($item['products'] as $product) : ?>
                                <div>
                                    <a href="<?php echo esc_url($product['url']); ?>"
                                        target="_blank">
                                        <?php echo esc_html($product['name']); ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <i>Keine Produkte</i>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php
                        echo esc_html(
                            ($item['lat'] ?? '') . ', '
                                . ($item['lng'] ?? '')
                        );
                        ?>
                    </td>
                    <td>
                        <?php
                        if (!empty($item['zoom'])) {
                            echo esc_html($item['zoom']);
                        }
                        ?>
                    </td>
                    <td>
                        <a href="<?php echo esc_url(
                                        admin_url(
                                            'admin.php?page=hk_settings_fundorte&edit='
                                                . rawurlencode($item['id'])
                                        )
                                    ); ?>">
                            <img
                                style="width:22px;"
                                src="<?php echo esc_url(
                                            HOLZKATALOG_PLUGIN_PATH . 'assets/images/edit.svg'
                                        ); ?>"
                                alt="Bearbeiten">
                        </a>

                        &nbsp;

                        <?php if (empty($item['products'])) : ?>
                            <a href="<?php echo esc_url(
                                            wp_nonce_url(
                                                admin_url(
                                                    'admin-post.php?action=hk_delete_item&id='
                                                        . rawurlencode($item['id'])
                                                ),
                                                'holzkatalog_delete_item_' . $item['id']
                                            )
                                        ); ?>"
                                onclick="return confirm('Diesen Fundort wirklich löschen?');">

                                <img
                                    style="width:24px;"
                                    src="<?php echo esc_url(
                                                HOLZKATALOG_PLUGIN_PATH . 'assets/images/delete.svg'
                                            ); ?>"
                                    alt="Löschen">
                            </a>
                        <?php endif; ?>

                    </td>
                </tr>

            <?php endforeach; ?>

        <?php endif; ?>
        </tbody>
    </table>
    <?php
    echo HOLZKATALOG_Fundortkarte::render('500px');
    ?>
</div>