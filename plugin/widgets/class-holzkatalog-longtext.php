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
                . '"><img class="hk-description-arrow"  src="' . HOLZKATALOG_PLUGIN_PATH . 'assets/images/expand-down-double.svg"></div>';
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
            }

            .hk-description.ausgeklappt {
                max-height: none;
            }

            .hk-description-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                font-weight: bold;
                font-size: 150%;
                user-select: none;
                height: 24px;
                margin-bottom: 10px;
            }

            .hk-description-arrow {
                display: block;
                width: 20px;
                height: 20px;
                transition: transform 0.3s ease;
            }

            .hk-description-toggle.ausgeklappt .hk-description-arrow {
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

                const ausgeklappt = description.classList.toggle('ausgeklappt');

                toggle.classList.toggle('ausgeklappt', ausgeklappt);
            });
        </script>
<?php
    }
}
