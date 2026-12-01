<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

    <?php 
   $settings = wp_parse_args(
    get_option('hk_katalog_settings', []),
    [
        HOLZKATALOG_OPTIONS::ANZEIGEFUNDORT  => 1,
        HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT => 1,
        HOLZKATALOG_OPTIONS::ANZEIGEKARTE    => 1,
    ]

   
);
    print_r($katalog_settings);
    print_r($holz_settings);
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
            if ($key === 'description') {
                echo wp_kses_post($fields[$key]['content']);
            } else {
                echo esc_html($fields[$key]['content']);
            }
            ?>
        </div>
       
    <?php endforeach; ?>
        
