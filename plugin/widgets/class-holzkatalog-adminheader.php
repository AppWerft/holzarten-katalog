<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Adminheader
{
    private static $initialized = false;

    public static function render(
        $title = 'Titel',
        $description = 'Beschreibung'
    ) {
        self::initialize();
?>

        <div class="hk-admin-header">

            <div class="hk-admin-logo">
                <img
                    src="<?php echo esc_url(
                                HOLZKATALOG_PLUGIN_PATH . 'assets/images/mike.webp'
                            ); ?>"
                    alt="Holzverwaltung">
            </div>

            <div class="hk-admin-heading">
                <h1><?php echo esc_html($title); ?></h1>

                <?php if ($description) : ?>
                    <p><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>

        </div>

    <?php
    }

    private static function initialize()
    {
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;

    ?>
        <style>
            .hk-admin-header {
                display: flex;
                align-items: center;
                gap: 20px;
                margin: 20px 0 30px;
                padding-bottom: 20px;
                border-bottom: 1px solid #ddd;
            }

            .hk-admin-logo {
                flex: 0 0 120px;
            }

            .hk-admin-logo img {
                display: block;
                width: 120px;
                height: 120px;
                object-fit: contain;
            }

            .hk-admin-heading h1 {
                margin: 0 0 8px;
                padding: 0;
            }

            .hk-admin-heading p {
                margin: 0;
                color: #646970;
                font-size: 13px;
                max-width: 750px;
            }
        </style>
<?php
    }
}
