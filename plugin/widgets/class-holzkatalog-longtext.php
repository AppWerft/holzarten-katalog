<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Longtext
{
    private static $initialized = false;
    public static function render($description, $args = [])
    {
        if (trim($description) === '') {
            return;
        }

        self::initialize();

        $args = wp_parse_args($args, [
            'class'  => 'hk-description',
            'toggle' => true,
            'title'  => 'Weiterlesen',
        ]);

        echo '<div class="' . esc_attr($args['class']) . '">';
        echo wpautop(wp_kses_post($description));
        echo '</div>';

        if ($args['toggle']) {
            echo '<div class="hk-description-toggle" title="'
                . esc_attr($args['title'])
                . '"><span>⌄</span></div>';
        }
    }

    private static function initialize()
    {
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;

        self::render_css();
        self::render_js();
    }

    private static function render_css()
    {
?>
        <style>
            .hk-description {
                max-height: 120px;
                overflow: hidden;
                position: relative;
                transition: max-height 0.3s ease;
                border: 1px dotted red;
            }

            .hk-description.expanded {
                max-height: none;
            }

            .hk-description-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                user-select: none;
                height: 24px;
                margin-bottom: 20px;
                background-color: #eee;
                border: 1px dotted blue;
            }

            .hk-description-toggle.expanded span {
                display: inline-block;
                transform: rotate(180deg);
            }
        </style>
    <?php
    }

    private static function render_js()
    {
    ?>
        <script>
            document.addEventListener('click', function(e) {
                const toggle = e.target.closest('.hk-description-toggle');
                if (!toggle) return;
                const description = toggle.previousElementSibling;
                if (!description) return;
                const expanded = description.classList.toggle('expanded');
                toggle.classList.toggle('expanded', expanded);
            });
        </script>
<?php
    }
}
