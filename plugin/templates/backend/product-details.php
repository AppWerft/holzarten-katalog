<div class="wrap">
            <h1>Produktdetail-Darstellung</h1>

            <p>Hier kann die Reihenfolge der zusätzlichen Produktdetails festgelegt werden.</p>

            <form method="post" action="options.php">
                <?php settings_fields('hk_product_detail_settings_group'); ?>

                <ul id="hk-product-details-sortable">
                    <?php foreach ($settings['order'] as $item) : ?>
                        <li class="hk-sortable-item" data-id="<?php echo esc_attr($item); ?>">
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

                <input
                    type="hidden"
                    id="hk-product-details-order"
                    name="<?php echo esc_attr(self::OPTION); ?>[order]"
                    value="<?php echo esc_attr(implode(',', $settings['order'])); ?>"
                >

                <?php submit_button(); ?>
            </form>
        </div>