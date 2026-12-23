<?php
if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Mediathek
{
    public static function shortcode($atts = [], $content = null)
    {
        $atts = shortcode_atts([], $atts, 'hk_mediathek');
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
                    <?php print_r($video) ;?>
                    <div class="hk-mediathek-preview"
                        data-videourl="<?php echo esc_url($video['url']); ?>"
                        data-posterurl="<?php echo esc_url($video['thumbnail']); ?>"
                        data-video-id="<?php echo esc_attr($video['id']); ?>"
                        data-width="<?php echo esc_attr($video['video_width']); ?>"
                        data-height="<?php echo esc_attr($video['video_height']); ?>"
                        data-ratio="<?php echo esc_attr($video['video_ratio']); ?>">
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


        $module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER;

        error_log('MakingOf Modul-ID: ' . $module_id);

        wp_enqueue_script_module(
            $module_id,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
            [],
            HOLZKATALOG_VERSION
        );
        wp_enqueue_script_module(
            'videotreemap',
            HOLZKATALOG_PLUGIN_PATH . 'assets/js/video-treemap.js',
            [],
            HOLZKATALOG_VERSION
        );               
        add_filter(
            'script_module_data_' . $module_id,
            static function (array $data) use ($player_config): array {
                error_log('MakingOf Modul-Datenfilter ausgeführt');

                return array_merge($data, $player_config);
            }
        );

        error_log('wp_enqueue_script_module ' . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER);
        error_log('wp_localize_script ' . print_r($player_config, true));
    }
}
