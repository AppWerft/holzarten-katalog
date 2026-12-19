<?php
if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Mediathek
{
    public static function shortcode($atts = [], $content = null)
    {
        $atts = shortcode_atts([], $atts, 'hk_mediathek');


        error_log('2. MEDIATHEK SHORTCODE AUFGERUFEN');

        return self::render();
    }


    public static function render($atts = [])
    {

        $videos = HOLZKATALOG_MakingOf::get_all();
        if (empty($videos)) {
            return '<p>Keine Videos vorhanden.</p>';
        }

        self::enqueue_assets();

        ob_start();
?>
        <div class="hk-mediathek">
            <?php foreach ($videos as $video) : ?>
                <article class="hk-mediathek-item"
                    data-video-id="<?php echo esc_attr($video['id']); ?>">
                    <div class="hk-mediathek-preview"
                        data-video-url="<?php echo esc_url($video['url']); ?>"
                        data-poster-url="<?php echo esc_url($video['thumbnail']); ?>">
                    </div>
                    <div class="hk-mediathek-content">
                        <h3>
                            <?php echo esc_html($video['title']); ?>
                            <?php echo esc_html($video['title']); ?>
                        </h3>
                        <?php if (!empty($video['description'])) : ?>
                            <p>
                                <?php echo esc_html($video['description']); ?>
                            </p>
                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>
<?php

        return ob_get_clean();
    }


    public static function enqueue_assets()
    {

     $player_settings = HOLZKATALOG_MakingOf::get_player_settings();

        // Gemeinsame Konfiguration
        $player_config = [
            'logoUrl'        => HOLZKATALOG_PLUGIN_URL . 'assets/images/',
            'videoUrl'       => '',
            'posterUrl'      => '',
            'provider'       => 'self',
            'svgplaybutton'  => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
            'showPlayButton' => true,
        ];
        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::PLAYBUTTONGENERATOR,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::PLAYBUTTONGENERATOR,
            [],
            HOLZKATALOG_VERSION,
            true
        );

        wp_enqueue_script(
            HOLZKATALOG_SCRIPT_HANDLES::MAKINGOFPLAYER,
            HOLZKATALOG_PLUGIN_URL . HOLZKATALOG_JS::MAKINGOFPLAYER,
            [HOLZKATALOG_SCRIPT_HANDLES::PLAYBUTTONGENERATOR],
            HOLZKATALOG_VERSION,
            true
        );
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
            [
                'svgplaybutton' => $player_config
            ]
        );
        error_log(HOLZKATALOG_JS::MAKINGOFPLAYER);
    }
}
