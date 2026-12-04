<?php if (!empty($products)) : ?>

    <section class="hk-related-products">
        
        <?php 
       echo '<br>++++++++++<br>';
        print_r($settings);
        if (!empty($settings['headline'])) : ?>
            <h2><?php echo esc_html($settings['headline']); ?></h2>
        <?php endif; ?>

        <div class="hk-related-grid hk-cols-<?php echo (int) $settings['cols']; ?>">

            <?php foreach ($products as $related_product) : ?>

                <article class="hk-related-item">

                    <?php if (!empty($settings['image'])) : ?>
                        <?php
                             
                        echo $related_product->get_image(
                            [$settings['image_size'], $settings['image_size']]
                        );
                        ?>
                    <?php endif; ?>

                    <?php if (!empty($settings['name'])) : ?>
                        <h3>
                            <?php echo esc_html($related_product->get_name()); ?>
                        </h3>
                    <?php endif; ?>

                </article>
            <?php endforeach; ?>
        </div>
    </section>

<?php endif; ?>