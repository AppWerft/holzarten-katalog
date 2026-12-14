<?php
if (!defined('ABSPATH')) {
    exit;
}

$video_id = $product->get_meta('_hk_making_of_id');

if (!$video_id) {
    print('keine ProduktID');
    return;
}

$video = HOLZKATALOG_MakingOf::get_video_by_id($video_id);

$provider = $video['provider'] ?? 'self';

if (!$video || empty($video['url'])) {
    return;
}

$player_config = [
    'logoUrl'        => HOLZKATALOG_PLUGIN_URL . 'assets/images/',
    'videoUrl'       => wp_make_link_relative($video['url']),
    'posterUrl'      => wp_make_link_relative($video['thumbnail']) ?? '',
    'provider'       => $provider,
    'showPlayButton' => !empty($video['show_play_button']),
    'svgplaybutton'  => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
];

wp_enqueue_script(
    HOLZKATALOG_SCRIPT_HANDLES::PLAYBUTTONGENERATOR,
    HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::PLAYBUTTONGENERATOR,
    [],
    HOLZKATALOG_VERSION,
    true
);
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
wp_localize_script(
    HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER,
    'hkMakingOf',
    $player_config
);

?>

<div class="hk-making-of-wrapper">
    <?php if ($provider === 'self') : ?>
        <div class="hk-video-preview" style="margin:50px 0 20px 0">
            <?php if (!empty($video['thumbnail'])) : ?>
                <div
                    class="hk-making-of"
                    data-video-url="<?php echo esc_url(
                                        wp_make_link_relative($video['url'])
                                    ); ?>"
                    data-poster-url="<?php echo esc_url(
                                            wp_make_link_relative($video['thumbnail'])
                                        ); ?>"
                    data-playbutton="<?php echo !empty($video['show_play_button']) ? '1' : '0'; ?>">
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