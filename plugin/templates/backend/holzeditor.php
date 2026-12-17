<?php
// Aufgerufen von HOLZKATALOG_Admins::render_holzeditor
// CSS: admin.css
// JS:  admin-holzarten-katalog.js
if (!defined('ABSPATH')) {
    exit;
}

?>

<h2>
    <?php echo $is_edit
        ? 'Holzart bearbeiten'
        : 'Neue Holzart anlegen'; ?>
</h2>

<form method="post"
    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
    enctype="multipart/form-data">

    <input type="hidden"
        name="action"
        value="holzkatalog_save_item">

    <input type="hidden"
        name="id"
        value="<?php echo esc_attr($item['id'] ?? ''); ?>">

    <?php wp_nonce_field('holzkatalog_save_item'); ?>

    <table class="form-table">
        <tr>
            <th>
                <label for="code">EN-13556-Code</label>
            </th>
            <td>
                <div class="hk-autocomplete">
                    <input
                        type="text"
                        id="code"
                        name="code"
                        style="width:7em"
                        placeholder="EN-13556"
                        autocomplete="off"
                        value="<?php echo esc_attr($item['code'] ?? ''); ?>">

                    <div
                        class="hk-autocomplete-results"
                        id="hk-code-results">
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <th>
                <label for="name_latin">Botanischer Name</label>
            </th>
            <td>
                <div class="hk-autocomplete">
                    <input
                        type="text"
                        id="name_latin"
                        style="width:25em"
                        placeholder="Botanischer Name"
                        name="name_latin"
                        value="<?php echo esc_attr($item['name_latin'] ?? ''); ?>"
                        autocomplete="off">

                    <div
                        class="hk-autocomplete-results"
                        id="hk-latin-results">
                    </div>
                </div>

            </td>
        </tr>

        <tr>

        <tr>
            <th>
                <label for="name_de">Deutscher Name</label>
            </th>
            <td>
                <input type="text"
                    id="name_de"
                    name="name_de"
                    class="regular-text"
                    style="width:25em"
                    required
                    placeholder="Name des Baumes"
                    autocomplete="off"
                    value="<?php echo esc_attr(
                                $item['name_de'] ?? ''
                            ); ?>">
            </td>
        </tr>
        </tr>

        <tr>
            <th>
                <label for="description">Beschreibung</label>
            </th>
            <td>
                <textarea id="description"
                    name="description"
                    rows="5"
                    class="large-text"><?php
                                        echo esc_textarea(
                                            $item['description'] ?? ''
                                        );
                                        ?></textarea>
            </td>
        </tr>

        <!-- HolzBilderhochladen -->
        <tr>
            <th>
                <label>Holzbilddatei</label>
            </th>

            <td>
                <div style="display:flex; gap:20px; align-items:flex-start;">

                    <!-- Zwischenablage -->
                    <div style="flex:1;">

                        <div id="hk-image-paste"
                            tabindex="0"
                            style="min-height:100px; padding:12px; border:2px dashed #aaa;">

                            <?php if ($image_url): ?>

                                <img src="<?php echo esc_url($image_url); ?>"
                                    alt="<?php echo esc_attr($item['name_de'] ?? ''); ?>"
                                    style="max-width:180px;height:auto;">

                                <p class="description">
                                    Aktuelles Bild:
                                    <?php echo esc_html($image_file); ?>
                                </p>

                            <?php else: ?>

                                Bild hier einfügen (⌘ V / Strg+V)

                            <?php endif; ?>

                            <div id="hk-image-preview"></div>

                        </div>

                    </div>

                    <!-- Datei-Upload -->
                    <div style="flex:1;">

                        <input type="file"
                            id="image_file"
                            name="image_file"
                            accept=".jpg,.jpeg,.png,.webp">

                        <p class="description">
                            JPG, PNG oder WebP auswählen.
                        </p>

                    </div>

                </div>

                <input type="hidden"
                    id="hk-delete-image"
                    name="delete_image"
                    value="0">

                <button type="button"
                    id="hk-delete-image-button"
                    class="button">
                    Bild löschen
                </button>

            </td>
        </tr>
        <!-- /HolzBilderhochladen -->
<!-- BaumBilderhochladen -->
        <tr>
            <th>
                <label>Baumbild</label>
            </th>

            <td>
                <div style="display:flex; gap:20px; align-items:flex-start;">

                    <!-- Zwischenablage -->
                    <div style="flex:1;">

                        <div id="hk-image-paste"
                            tabindex="0"
                            style="min-height:100px; padding:12px; border:2px dashed #aaa;">

                            <?php if ($baum_image_url): ?>

                                <img src="<?php echo esc_url($baum_image_url); ?>"
                                    alt="<?php echo esc_attr($item['name_de'] ?? ''); ?>"
                                    style="max-width:180px;height:auto;">

                                <p class="description">
                                    Aktuelles Bild:
                                    <?php echo esc_html($baum_image_file); ?>
                                </p>

                            <?php else: ?>

                                Bild hier einfügen (⌘ V / Strg+V)

                            <?php endif; ?>

                            <div id="hk-image-preview"></div>

                        </div>

                    </div>

                    <!-- Datei-Upload -->
                    <div style="flex:1;">

                        <input type="file"
                            id="baum_image_file"
                            name="baum_image_file"
                            accept=".jpg,.jpeg,.png,.webp">

                        <p class="description">
                            JPG, PNG oder WebP auswählen.
                        </p>

                    </div>

                </div>

                <input type="hidden"
                    id="hk-delete-baumimage"
                    name="delete_baumimage"
                    value="0">

                <button type="button"
                    id="hk-delete-baumimage-button"
                    class="button">
                    Bild löschen
                </button>

            </td>
        </tr>
        <!-- /BaumBilderhochladen -->
        <tr>
            <th>Status</th>
            <td>
                <label>
                    <input type="checkbox"
                        name="active"
                        value="1"
                        <?php checked(
                            $item['active'] ?? true,
                            true
                        ); ?>>
                    Aktiv
                </label>
            </td>
        </tr>

    </table>

    <?php submit_button('Speichern'); ?>

    <a href="<?php echo esc_url(
                    admin_url('admin.php?page=holzarten-katalog')
                ); ?>" class="button">
        Abbrechen
    </a>

</form>