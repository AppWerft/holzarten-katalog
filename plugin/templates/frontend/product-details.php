<?php
if (!defined('ABSPATH')) {
    exit;
}

// Katalog-Einstellungen
$settings = wp_parse_args(
    $settings ?? [],
    [
        HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT => 1,
    ]
);

if (!empty($settings[HOLZKATALOG_OPTIONS::ANZEIGEHOLZTEXT])) :
?>

    <div class="hk-product-wood-info">

        <?php foreach ($text_order as $key) : ?>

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

    </div>

<?php endif; ?>