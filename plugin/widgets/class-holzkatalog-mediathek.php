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
        $watermark = get_option(HOLZKATALOG_OPTIONS::WATERMARK, []);
        $watermark = get_option(HOLZKATALOG_OPTIONS::WATERMARK, []);

        error_log('WATERMARK-KEY: ' . HOLZKATALOG_OPTIONS::WATERMARK);
        error_log('WATERMARK-WERT: ' . print_r($watermark, true));

        $settings = [
            'watermark' => $watermark,
            'svgplaybutton' => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, [])
        ];

        error_log('PLAYER-SETTINGS: ' . print_r($settings, true));
        error_log('WATERMARK: ' . print_r($watermark, true));
        $settings = [
            'watermark' => get_options(HOLZKATALOG_OPTIONS::WATERMARK),
            'svgplaybutton' => get_option(HOLZKATALOG_OPTIONS::PLAYBUTTON, []),
        ];
        error_log(print_r($settings, true));
?>
        <div class="hk-mediathek"
            data-breakpoint="<?php echo esc_attr($atts['breakpoint']); ?>"
            data-playersettings="<?php
                                    echo esc_attr(wp_json_encode(
                                        $settings
                                    ));
                                    ?>">
            <?php foreach ($videos as $video) : ?>
                <article class="hk-mediathek-item"
                    data-video-id="<?php echo esc_attr($video['id']); ?>">
                    <div class="hk-mediathek-preview"
                        data-svgplaybutton="<?php
                                            echo esc_attr(wp_json_encode(
                                                HOLZKATALOG_OPTIONS::PLAYBUTTON,
                                            ));
                                            ?>"
                        data-watermark="<?php
                                        echo esc_attr(wp_json_encode(
                                            HOLZKATALOG_OPTIONS::WATERMARKSETTINGS
                                        ));
                                        ?>"
                        data-id="<?php echo esc_attr($video['id']); ?>"
                        data-settings="<?php
                                        echo esc_attr(wp_json_encode(
                                            $settings
                                        ));
                                        ?>"
                        data-videourl="<?php echo esc_url($video['url']); ?>"
                        data-posterurl="<?php echo esc_url($video['thumbnail']); ?>"
                        data-ratio="<?php echo esc_attr($video['video_ratio']); ?>">
                    </div>
                    <div class="hk-mediathek-content">
                    </div>
                </article>
            <?php endforeach; ?>

        </div>
<?php
        return ob_get_clean();
    }

    public static function enqueue_assets()
    {
        //  $player_settings = HOLZKATALOG_MakingOf::get_player_settings();
        // Gemeinsame Konfiguration

        $player_config = [
            'logoUrl'        => HOLZKATALOG_PLUGIN_URL . 'assets/images/',
            'videoUrl'       => '',
            'posterUrl'      => '',
            'provider'       => 'self',
            'watermark' => HOLZKATALOG_OPTIONS::WATERMARKSETTINGS,
            'svgplaybutton'  => HOLZKATALOG_OPTIONS::PLAYBUTTON,
            'showPlayButton' => true,
        ];


        $module_id = HOLZKATALOG_SCRIPT_HANDLES::MAKINGOF_PLAYER;

        error_log('MakingOf Modul-ID: ' . $module_id);
        wp_enqueue_style(
            'videotreemap',
            HOLZKATALOG_PLUGIN_PATH . 'assets/css/video-treemap.css',
            [],
            HOLZKATALOG_VERSION
        );
        wp_enqueue_script_module(
            $module_id,
            HOLZKATALOG_PLUGIN_PATH . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER,
            [],
            HOLZKATALOG_VERSION
        );
        $treemap_id = 'videotreemap';
        wp_enqueue_script_module(
            $treemap_id,
            HOLZKATALOG_PLUGIN_PATH . 'assets/js/video-treemap.js',
            [],
            HOLZKATALOG_VERSION
        );


        //  $watermarksettings = get_option(HOLZKATALOG_OPTIONS::WATERMARK);
        error_log(gettype(HOLZKATALOG_OPTIONS::PLAYBUTTON));
        error_log(gettype(HOLZKATALOG_OPTIONS::WATERMARK));
        error_log('PLAYBUTTON: ' . print_r(HOLZKATALOG_OPTIONS::PLAYBUTTON, true));
        error_log('WATERMARK: ' . print_r(HOLZKATALOG_OPTIONS::WATERMARK, true));
        /*add_filter(
            'script_module_data_' . $treemap_id,
            static function (array $data) use ($watermarksettings): array {
                return array_merge($data, [
                    'svgplaybutton' => get_option(
                        HOLZKATALOG_OPTIONS::PLAYBUTTON,
                        []
                    ),
                    'watermark' => $watermarksettings,
                ]);
            }
        );
        add_filter(
            'script_module_data_' . $module_id,
            static function (array $data) use ($player_config): array {
                error_log('MakingOf Modul-Datenfilter ausgeführt');

                return array_merge($data, $player_config);
            }
        );
*/

        error_log('wp_enqueue_script_module ' . HOLZKATALOG_JS::HK_MAKING_OF_PLAYER);
        error_log('wp_localize_script ' . print_r($player_config, true));
    }
}
