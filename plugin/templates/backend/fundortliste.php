<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">

            <h1>
                Holzfundorte
            </h1>
            <br>
            <a href="<?php echo esc_url(
                            admin_url('admin.php?page=hk_edit_fundort')
                        ); ?>" class="page-title-action">
                Neuen Fundort anlegen
            </a>

            <hr class="wp-header-end">
<br>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Bezeichnung</th>
                        <th>Beschreibung</th>
                        <th>Koordinaten</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td colspan="3">
                            Noch keine Fundorte vorhanden.
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>