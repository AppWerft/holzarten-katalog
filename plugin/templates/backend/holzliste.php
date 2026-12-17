<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<table id="hk-catalog-table"
    class="wp-list-table widefat fixed striped">

    <thead>
        <tr
            data-hk-wood-row
            data-name="<?php echo esc_attr($item['name_de'] ?? ''); ?>"
            data-latin="<?php echo esc_attr($item['name_latin'] ?? ''); ?>"
            data-active="<?php echo !empty($item['active']) ? '1' : '0'; ?>">>
            <th style="width:70px;">Holzbild</th>
            <th style="width:70px;">Baumbild</th>
            <th>Deutscher Name</th>
            <th>Botanischer Name</th>
            <th>EN13556 - Code</th>
            <th>Status</th>
            <th style="width:100px;">Aktionen</th>
        </tr>
    </thead>

    <tbody>

        <?php if (empty($items)): ?>

            <tr>
                <td colspan="6">
                    Keine Holzarten gefunden.
                </td>
            </tr>

        <?php else: ?>

            <?php foreach ($items as $item): ?>

                <tr>

                    <td>
                        <?php
                        $image_file = $item['image_file'] ?? '';
                        $image_url = HOLZKATALOG_Storage::image_url(
                            $image_file
                        );

                        $image_path = trailingslashit(
                            HOLZKATALOG_Storage::directory()
                        ) . 'images/' . basename($image_file);
                        ?>

                        <?php if ($image_url && is_file($image_path)): ?>

                            <span class="hk-image-zoom">
                                <img src="<?php echo esc_url($image_url); ?>"
                                    alt="<?php echo esc_attr($item['name_de'] ?? ''); ?>"
                                    class="hk-wood-image">
                            </span>

                        <?php else: ?>

                            <div>
                                    <img
                                        class="hk-image-placeholder"
                                        src="<?php echo esc_url(   
                                                    HOLZKATALOG_PLUGIN_PATH . 'assets/images/holz.png'
                                                ); ?>"
                                        alt="[Kein Bild verfügbar]">
                            </div>

                        <?php endif; ?>

                    </td>
<td>
                        <?php
                        $baumimage_file = $item['baumimage_file'] ?? '';
                        $baumimage_url = HOLZKATALOG_Storage::image_url(
                            $baumimage_file
                        );

                        $baumimage_path = trailingslashit(
                            HOLZKATALOG_Storage::directory()
                        ) . 'images/' . basename($baumimage_file);
                        ?>

                        <?php if ($baumimage_url && is_file($baumimage_path)): ?>

                            <span class="hk-image-zoom">
                                <img src="<?php echo esc_url($baumimage_url); ?>"
                                    alt="<?php echo esc_attr($item['name_de'] ?? ''); ?>"
                                    class="hk-wood-image">
                            </span>

                        <?php else: ?>

                            <div>
                                    <img
                                        class="hk-image-placeholder"
                                        src="<?php echo esc_url(   
                                                    HOLZKATALOG_PLUGIN_PATH . 'assets/images/holz.png'
                                                ); ?>"
                                        alt="[Kein Bild verfügbar]">
                            </div>

                        <?php endif; ?>

                    </td>
                    <td>
                        <strong>
                            <?php echo esc_html(
                                $item['name_de'] ?? ''
                            ); ?>
                        </strong>

                        <?php if (!empty($item['description'])): ?>

                            <div tabindex="0"
                                style="
                                         height:100px;
                                         width:150px;
                                         overflow:scroll;
                                         overflow-wrap:anywhere;
                                         background:#fff;
                                     ">
                                <?php echo esc_html(
                                    $item['description']
                                ); ?>
                            </div>

                        <?php endif; ?>
                    </td>

                    <td>
                        <em>
                            <?php echo esc_html(
                                $item['name_latin'] ?? ''
                            ); ?>
                        </em>
                    </td>

                    <td>
                        <?php echo esc_html(
                            $item['code'] ?? ''
                        ); ?>
                    </td>

                    <td>
                        <label>
                            <input type="checkbox"
                                class="hk-status-toggle"
                                data-id="<?php echo esc_attr($item['id']); ?>"
                                <?php checked(!empty($item['active'])); ?>>

                            <span class="hk-status-label">
                                <?php echo !empty($item['active'])
                                    ? 'Aktiv'
                                    : 'Inaktiv'; ?>
                            </span>
                        </label>
                    </td>

                    <td>

                        <a href="<?php echo esc_url(
                                        admin_url(
                                            'admin.php?page=holzarten-katalog&edit='
                                                . rawurlencode($item['id'])
                                        )
                                    ); ?>">
                            <img
                                style="width:30px;"
                                src="<?php echo esc_url(
                                            HOLZKATALOG_PLUGIN_PATH . 'assets/images/edit.svg'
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
                                            HOLZKATALOG_PLUGIN_PATH . 'assets/images/delete.svg'
                                        ); ?>"
                                alt="Löschen">

                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

    </tbody>

</table>