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
// Player
wp_enqueue_script(
    HOLZKATALOG_SCRIPT_HANDLES::MAKINGOFPLAYER,
    HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAKINGOFPLAYER,
    [],
    HOLZKATALOG_VERSION,
    true
);
// Playeraufruf
wp_enqueue_script(
    HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER,
    HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
    [HOLZKATALOG_SCRIPT_HANDLES::MAKINGOFPLAYER],
    HOLZKATALOG_VERSION,
    true
);

$provider = $video['provider'] ?? 'self';
?>

<div class="hk-making-of">

    <?php if ($provider === 'self') : ?>

        <div class="hk-video-preview" style="margin:50px 0 20px 0">

            <video
                controls
                preload="none"
                poster="<?php echo esc_url($video['thumbnail'] ?? ''); ?>"
                style="display:none; width:100%; height:auto;">
                <source src="<?php echo esc_url($video['url']); ?>">
            </video>

            <?php if (!empty($video['thumbnail'])) : ?>

                <div class="hk-video-poster-wrapper"
                    style="position:relative; cursor:pointer;">

                    <img
                        class="hk-video-poster"
                        src="<?php echo esc_url($video['thumbnail']); ?>"
                        alt="<?php echo esc_attr($video['title'] ?? 'Video'); ?>"
                        title="Video abspielen"
                        style="display:block; width:100%; height:auto;">

                    <?php if (!empty($video['show_play_button'])) : ?>

                        <img
                            class="hk-video-playbutton"
                            src="<?php echo esc_url(
                                        HOLZKATALOG_PLUGIN_URL .
                                            'assets/images/holz-playbutton.svg'
                                    ); ?>"
                            alt="Video abspielen"
                            style="
                                position:absolute;
                                top:50%;
                                left:50%;
                                transform:translate(-50%,-50%);
                                width:80px;
                                height:80px;
                                pointer-events:none;
                            ">

                    <?php endif; ?>

                </div>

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