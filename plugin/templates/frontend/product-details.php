<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

    <?php 
    
    foreach ($text_order as $key) : ?>
       
        <?php   
         print_r($text_order);
        if (
            !isset($fields[$key]) ||
            !$fields[$key]['enabled'] ||
            $fields[$key]['content'] === ''
        ) {
            continue;
        }
        ?>

        <div class="<?php echo esc_attr($fields[$key]['class']); ?>">
            <?php
            if ($key === 'description') {
                echo wp_kses_post($fields[$key]['content']);
            } else {
                echo esc_html($fields[$key]['content']);
            }
            ?>
        </div>
       
    <?php endforeach; ?>
        
