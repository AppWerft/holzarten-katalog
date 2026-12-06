<div class="wrap">
    <?php
    render_admin_header(
        'Produktdetail-Darstellung',
        'Hier kann die Reihenfolge der zusätzlichen Produktdetails festgelegt werden.'
    );
    ?>
    <form method="post" action="options.php">
        <?php settings_fields('hk_product_detail_settings_group'); ?>
        <fieldset class="hk-settings-section">
            <legend>Reihenfolge der Blöcke auf der Produktdetailseite</legend>
            <ul id="hk-product-details-sortable">
                <?php foreach ($settings['order'] as $item) : ?>
                    <li
                        draggable="true"
                        class="hk-sortable-item"
                        data-id="<?php echo esc_attr($item); ?>">
                        <span class="dashicons dashicons-menu"></span>
                        <?php
                        echo esc_html([
                            'wood'      => 'Holzart',
                            'origin'    => 'Fundort',
                            'making_of' => 'Making-of-Video',
                        ][$item] ?? $item);
                        ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </fieldset>
        <input
            type="hidden"
            id="hk-product-details-order"
            name="<?php echo esc_attr(self::OPTION); ?>[order]"
            value="<?php echo esc_attr(implode(',', $settings['order'])); ?>">

        <?php submit_button(); ?>
    </form>
</div>
<style>/* holztabelle */
.hk-settings-section {
    border: 1px solid #ccc;
    padding: 15px 20px;
    margin: 20px 0;
    background: #fff;
}

.hk-settings-section > legend {
    font-size: 14px;
    font-weight: 500;
    padding: 0 8px;
    background-color: #eee;
    border-radius: 3px;
    color: blue !important;
}</style>