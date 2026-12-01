<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

    <?php 
    $i=0;
    print_r($katalog_settings);
    
    foreach ($text_order as $key) : ?>
       
        <?php   
        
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
            echo 'I='+$i; $i+=1;
            if ($key === 'description') {
                echo wp_kses_post($fields[$key]['content']);
            } else {
                echo esc_html($fields[$key]['content']);
            }
            ?>
        </div>
       
    <?php endforeach; ?>
        
