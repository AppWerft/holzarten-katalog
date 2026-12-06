
<?php
if (!defined('ABSPATH')) {
    exit;
}


$video_id = $product->get_meta('_hk_making_of_id');

if (!$video_id) {
    return;
}

$video = HOLZKATALOG_MakingOf::get_video_by_id($video_id);

if (!$video || empty($video['url'])) {
    return;
}

wp_enqueue_script(
    HOLZKATALOG_SCRIPT_HANDLES::MAKING_OF_PLAYER,
    HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAKING_OF_PLAYER,
    [],
    HOLZKATALOG_VERSION,
    true
);

$provider = $video['provider'] ?? 'self';
?>

<div class="hk-making-of">

    <?php if ($provider === 'self') : ?>

        <div class="hk-video-preview"  style="margin:50px 0 20px 0">

            <video
                controls
                preload="none"
                poster="<?php echo esc_url($video['thumbnail'] ?? ''); ?>"
                style="display:none; width:100%; height:auto;">
                <source src="<?php echo esc_url($video['url']); ?>">
            </video>

            <?php if (!empty($video['thumbnail'])) : ?>

                <img
                    class="hk-video-poster"
                    src="<?php echo esc_url($video['thumbnail']); ?>"
                    alt="<?php echo esc_attr($video['title'] ?? 'Video'); ?>"
                    title="Video abspielen"
                    style="width:100%; height:auto; cursor:pointer;">

            <?php else : ?>

                <button type="button" class="button hk-video-play">
                    Video abspielen
                </button>

            <?php endif; ?>

        </div>

    <?php elseif ($provider === 'youtube' || $provider === 'odysee') : ?>

        <?php
        $embed_url = HOLZKATALOG_MakingOf::get_embed_url(
            $provider,
            $video['url']
        );
        ?>

        <?php if ($embed_url) : ?>
            <iframe
                src="<?php echo esc_url($embed_url); ?>"
                width="560"
                height="315"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
                style="width:100%; max-width:100%; aspect-ratio:16/9; border:0;">
            </iframe>
        <?php endif; ?>

    <?php endif; ?>

</div>
