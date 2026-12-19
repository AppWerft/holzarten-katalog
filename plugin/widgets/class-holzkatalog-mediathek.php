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
    {   $videos = HOLZKATALOG_MakingOf::get_all();

    if (empty($videos)) {
        return '<p>Keine Videos vorhanden.</p>';
    }
        self::enqueue_assets();
        $videos = HOLZKATALOG_MakingOf::get_all();
        if (empty($videos)) {
            return '<p>Keine Videos vorhanden.</p>';
        }
        ob_start();
?>     
        <div class="hk-mediathek .hk-making-of">
            <?php foreach ($videos as $video) : ?>
                <article class="hk-mediathek-item"
                    data-video-id="<?php echo esc_attr($video['id']); ?>">

                    <div class="hk-mediathek-preview">
                        <!-- Hier den vorhandenen Video-Player einbinden -->
                    </div>

                    <div class="hk-mediathek-content">
                        <h3>
                            <?php echo esc_html($video['title']); ?>
                        </h3>

                        <p>
                            <?php echo esc_html($video['description'] ?? ''); ?>
                        </p>
                    </div>

                </article>
            <?php endforeach; ?>
        </div>
<?php

        return ob_get_clean();
    }

    public static function enqueue_assets()
    {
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
    }
}
