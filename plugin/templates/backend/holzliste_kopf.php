<?php

if (!defined('ABSPATH')) {
    exit;
}
?>
<table width="100%">
    <tr>
        <td>
            <a href="<?php echo esc_url(
                admin_url('admin.php?page=holzarten-katalog&new=1')
            ); ?>" class="page-title-action">
                Neue Holzart anlegen
            </a>
        </td>
        <td>
            <?php
            $only_active = get_user_meta(
                get_current_user_id(),
                '_hk_only_active',
                true
            ) === '1';
            ?>
            <label class="hk-switch">
                <input
                    type="checkbox"
                    id="hk-only-active"
                    <?php checked($only_active); ?>>
                <span class="hk-slider"></span>
                <span class="hk-switch-label">
                    Nur als aktiv markierte Hölzer
                </span>
            </label>
        </td>
        <td>
            <p class="search-box">
                <label class="screen-reader-text" for="hk-search">
                    Holzartenfilter
                </label>
                <input
                    type="search"
                    placeholder="Baumartfilter …    "
                    id="hk-search"
                    value="">
            </p>
        </td>
    </tr>
</table>