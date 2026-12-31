<?php

if (!defined('ABSPATH')) {
    exit;
}

class HOLZKATALOG_Menu
{
    private static $instance = null;

    private $menu = [
        'hk_kataloge' => [
            'title' => 'Kataloge',
            'position' => 1,
            'tabs' => [
                'holz' => [
                    'title' => 'Holzarten',
                    'callback' => 'render_holz',
                ],
                'fundorte' => [
                    'title' => 'Fundorte',
                    'callback' => 'render_fundorte',
                ],
                'videos' => [
                    'title' => 'Videos',
                    'callback' => 'render_videos',
                ],
            ],
        ],
        'hk_darstellungen' => [
            'title' => 'Darstellungen',
            'position' => 2,
            'tabs' => [
                'videoplayer' => [
                    'title' => 'Videoplayer',
                    'callback' => 'render_video_darstellung',
                ],
                'fundorte' => [
                    'title' => 'Fundorte',
                    'callback' => 'render_fundorte_darstellung',
                ],
                'related'=> [
                    'title' => 'Ähnliche Produkte',
                    'callback' => 'render_related_darstellung',
                ],
                'produktdetail'=> [
                    'title' => 'Produktdetailseite',
                    'callbacl' => 'render_produktdetail_darstellung'
                ]
                
            ],
        ],
    ];
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct()
    {

       // HOLZKATALOG_Storage::download_gemeinden_json();
        add_action('admin_menu', [$this, 'register_menu']);
        add_action(
            'admin_enqueue_scripts',
            [$this, 'enqueue_assets']
        );
        add_action('admin_menu', [$this, 'remove_duplicate_menu'], 99);
    }
    public function remove_duplicate_menu(): void
    {
        remove_submenu_page(
            'holzarten-katalog',
            'holzarten-katalog'
        );
    }
    public function register_menu()
    {
        add_menu_page(
            'Holzarten-Katalog',
            'Holzartenkatalog',
            'manage_options',
            'holzarten-katalog',
            [$this, 'admin_page'],
            'dashicons-palmtree',
            57  // magic: after woocommerce! 
        );
        foreach ($this->menu as $slug => $settings) {
            //  if ($slug === 'hk_darstellungen') {
            //      continue;
            //  }
            add_submenu_page(
                'holzarten-katalog',
                $settings['title'],
                $settings['title'],
                'manage_options',
                $slug,
                [$this, 'render'],
                $settings['position']
            );
        }
    }
    public function enqueue_assets(string $hook): void
    {  
        $assets = [
            // hook ist key
            
            'holzartenkatalog_page_hk_kataloge' => [
                'hk-menu',
                'admin',
                HOLZKATALOG_SCRIPT_HANDLES::HK_KATALOG_HOLZ
            ],
            'holzartenkatalog_page_hk_darstellungen' => [
                'hk-menu',
                'hk-darstellungen',
            ],
        ];

        if (!isset($assets[$hook])) {
            error_log($hook . 'nicht in Liste' );
            return;
        }

        foreach ($assets[$hook] as $handle) {
            HOLZKATALOG_ENQUEUE::add($handle);
        }
        if ($hook !== 'holzartenkatalog_page_hk_kataloge') {
            return;
        }

        //HOLZKATALOG_ENQUEUE::add('hk-menu');
    }

    public function render(): void
    {
        $page = sanitize_key($_GET['page'] ?? '');

        if (!isset($this->menu[$page])) {
            return;
        }

        $tab = sanitize_key($_GET['tab'] ?? 'holz');

        if ($page === 'hk_kataloge') {

            $is_edit = isset($_GET['edit']);
            $is_new  = ($_GET['action'] ?? '') === 'new';

            if ($is_edit || $is_new) {

                switch ($tab) {

                    case 'holz':
                        if ($is_new) {
                            $_GET['new'] = '1';
                        }

                        HOLZKATALOG_Admins::instance()->admin_page();
                        return;

                    case 'fundorte':
                        if ($is_new) {
                            $_GET['new'] = '1';
                        }

                        HOLZKATALOG_Adminheader::render(
                            'Fundort bearbeiten',
                            'Fundortdaten und Koordinaten verwalten.'
                        );

                        HOLZKATALOG_Settings::render_fundortliste();
                        return;

                    case 'videos':
                        HOLZKATALOG_MakingOf::instance()->render();
                        return;
                }
            }
        }

        // Ab hier folgt deine normale Menü- und Tab-Ausgabe.

        // Holz-Editor: Bearbeitung und Neuanlage
        if (
            $page === 'hk_kataloge'
            && (isset($_GET['edit']) || isset($_GET['new']))
        ) {
            HOLZKATALOG_Adminheader::render(
                'Bearbeitung Holzarten und Bäume',
                'Hier kannst Du die Holzarten und Bäume bebildern und Texte erfassen.'
            );

            HOLZKATALOG_Admins::instance()->admin_page();
            return;
        }

        // Normale Menü- und Tab-Ausgabe
        HOLZKATALOG_Adminheader::render(
            $this->menu[$page]['title'],
            'Hier kann das Erscheinungsbild der zusätzlichen Inhaltelemente konfiguriert werden.'
        );

        $tabs = $this->menu[$page]['tabs'];
        $first = array_key_first($tabs);

?>

        <div class="wrap hk-tabs">

            <?php foreach ($tabs as $slug => $settings): ?>

                <input
                    type="radio"
                    name="hk-tab"
                    id="hk-tab-<?php echo esc_attr($page . '_' . $slug); ?>">

            <?php endforeach; ?>

            <div class="hk-tab-labels">

                <?php foreach ($tabs as $slug => $settings): ?>

                    <label
                        for="hk-tab-<?php echo esc_attr($page . '_' . $slug); ?>"
                        id="<?php echo esc_attr($slug); ?>">
                        <?php echo esc_html($settings['title']); ?>
                    </label>

                <?php endforeach; ?>

            </div>

            <div class="hk-tab-content">

                <?php foreach ($tabs as $slug => $settings): ?>

                    <section class="hk-panel hk-panel-<?php echo esc_attr($page . '_' . $slug); ?>">
                        <?php
                        $callback = $settings['callback'];

                        if (is_callable([$this, $callback])) {
                            $this->$callback();
                        } else {
                            error_log('Kein Callback: ' . $callback);
                        }
                        ?>
                    </section>

                <?php endforeach; ?>

            </div>

        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const hash = window.location.hash.substring(1);
                const firstTab = <?php echo wp_json_encode('hk-tab-' . $page . '_' . $first); ?>;

                const radio = document.getElementById(hash || firstTab);

                if (radio && radio.type === 'radio') {
                    radio.checked = true;
                } else {
                    const fallback = document.getElementById(firstTab);
                    if (fallback) {
                        fallback.checked = true;
                    }
                }
            });
        </script>

<?php
    }

    private function render_holz()
    {
        HOLZKATALOG_Admins::instance()->admin_page();
    }
    private function render_fundorte()
    {
        HOLZKATALOG_Settings::instance()->render_fundortliste();
    }
    private function render_videos()
    {
        HOLZKATALOG_MakingOf::instance()->render();
    }

    private function render_holz_darstellung() {}
    private function render_fundorte_darstellung() {
        HOLZKATALOG_Settings::instance()->render_fundortanzeige();
    }
    private function render_video_darstellung()
    {
        HOLZKATALOG_MakingOf_Config::instance()->render();
    }
    private function render_related_darstellung()
    {
       HOLZKATALOG_Settings::render_related();
    }
    private function render_produktdetail_darstellung()
    {
       echo 'in Arbeit';
    }
}
