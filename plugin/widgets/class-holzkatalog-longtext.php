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
            'height' => '7em',
            'title'  => 'Weiterlesen',
        ]);

        echo '<div
            class="' . esc_attr($args['class']) . '"
            data-height="' . esc_attr($args['height']) . '"
            style="max-height: ' . esc_attr($args['height']) . ';">';

        echo wpautop(wp_kses_post($description));
        echo '</div>';

        if ($args['toggle']) {
            echo '<div class="hk-description-toggle" title="'
                . esc_attr($args['title'])
                . '"><img class="hk-description-arrow"  src="' . HOLZKATALOG_PLUGIN_PATH . 'assets/images/edd.svg"></div>';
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
                overflow: hidden;
                position: relative;
                transition: max-height 0.9s ease;
            }

            .hk-description p {
                margin: .5em;
            }

            .hk-description-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                user-select: none;
                height: 24px;
                margin-bottom: 10px;
            }

            .hk-description-arrow {
                display: block;
                width: 20px;
                height: 20px;
                transition: transform 0.9s ease;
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

                const ausgeklappt = description.classList.contains('ausgeklappt');

                if (ausgeklappt) {
                    // Zuklappen
                    description.style.maxHeight = description.scrollHeight + 'px';

                    requestAnimationFrame(() => {
                        description.style.maxHeight = description.dataset.height;
                    });

                } else {
                    // Aufklappen
                    description.style.maxHeight = description.scrollHeight + 'px';
                }

                description.classList.toggle('ausgeklappt', !ausgeklappt);
                toggle.classList.toggle('ausgeklappt', !ausgeklappt);
            });
        </script>
<?php
    }
}
