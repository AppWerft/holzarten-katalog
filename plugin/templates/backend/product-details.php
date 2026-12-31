<div class="wrap">

    <form method="post" action="options.php">

        <?php settings_fields('hk_product_detail_settings_group'); ?>
<input
    type="hidden"
    name="_wp_http_referer"
    value="<?php echo esc_attr(
        admin_url('admin.php?page=hk_darstellungen#hk-tab-hk_darstellungen_productdetails')
    ); ?>"
>
        <fieldset class="hk-settings-section">

            <legend>Darstellung der Produktinformationen</legend>

            <?php
            $labels = [
                'wood'      => 'Holzart',
                'origin'    => 'Fundort',
                'making_of' => 'Making-of-Video',
            ];

            $positions = [
                'after'   => 'Nach der Produktbeschreibung',
                'before'  => 'Vor der Produktbeschreibung',
                'summary' => 'In der Produktzusammenfassung',
            ];
            ?>

            <ul id="hk-product-details-sortable">

                <?php foreach ($settings['order'] as $item) :

                    $enabled = $settings['enabled'][$item] ?? true;
                    $position = $settings['positions'][$item] ?? 'after';

                ?>

                    <li
                        draggable="true"
                        class="hk-sortable-item"
                        data-id="<?php echo esc_attr($item); ?>"
                    >

                        <div class="hk-sortable-header">

                            <span class="dashicons dashicons-menu"></span>

                            <label>
                                <input
                                    type="checkbox"
                                    name="<?php echo esc_attr(self::OPTION); ?>[enabled][<?php echo esc_attr($item); ?>]"
                                    value="1"
                                    <?php checked($enabled); ?>
                                >

                                <strong>
                                    <?php echo esc_html($labels[$item] ?? $item); ?>
                                </strong>
                            </label>

                        </div>

                        <div class="hk-sortable-position">

                            <label>
                                Position:
                                <select
                                    name="<?php echo esc_attr(self::OPTION); ?>[positions][<?php echo esc_attr($item); ?>]"
                                >

                                    <?php foreach ($positions as $value => $label) : ?>

                                        <option
                                            value="<?php echo esc_attr($value); ?>"
                                            <?php selected($position, $value); ?>
                                        >
                                            <?php echo esc_html($label); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>
                            </label>

                        </div>

                    </li>

                <?php endforeach; ?>

            </ul>

        </fieldset>

        <input
            type="hidden"
            id="hk-product-details-order"
            name="<?php echo esc_attr(self::OPTION); ?>[order]"
            value="<?php echo esc_attr(implode(',', $settings['order'])); ?>"
        >

       <p class="submit">
    <a class="button"
        href="<?php echo esc_url(admin_url('admin.php?page=hk_darstellungen#productdetails')); ?>">
        Abbrechen
    </a>
    <button type="submit"
        name="hk_save_product-details"
        id="hk_save_product-details"
        class="button button-primary">
        Speichern
    </button>
</p>

    </form>

</div>
<script>document.addEventListener("DOMContentLoaded", () => {
  const list = document.getElementById("hk-product-details-sortable");
  const input = document.getElementById("hk-product-details-order");

  if (!list || !input) {
    console.error('es fehlt list oder input');
    return;
                                    }
  let draggedItem = null;

  function updateOrder() {
    input.value = [...list.querySelectorAll(".hk-sortable-item")]
      .map(item => item.dataset.id)
      .join(",");
  }

  list.addEventListener("dragstart", event => {
    const item = event.target.closest(".hk-sortable-item");

    if (!item) return;

    draggedItem = item;

    event.dataTransfer.effectAllowed = "move";
    event.dataTransfer.setData("text/plain", item.dataset.id);

    requestAnimationFrame(() => {
      item.classList.add("is-dragging");
    });
  });

  list.addEventListener("dragover", event => {
    event.preventDefault();

    if (!draggedItem) return;

    const target = event.target.closest(".hk-sortable-item");

    if (!target || target === draggedItem) return;

    const rect = target.getBoundingClientRect();
    const after = event.clientY > rect.top + rect.height / 2;

    list.insertBefore(
      draggedItem,
      after ? target.nextElementSibling : target
    );
  });

  list.addEventListener("drop", event => {
    event.preventDefault();
    updateOrder();
  });

  list.addEventListener("dragend", () => {
    draggedItem?.classList.remove("is-dragging");
    draggedItem = null;

    updateOrder();
  });

  updateOrder();
});</script>
<style>

.hk-settings-section {
    border: 1px solid #ccc;
    padding: 15px 20px;
    margin: 20px 0;
    background: #fff;
}

.hk-settings-section > legend {
    font-size: 14px;
    font-weight: 500;
    padding: 0 8px;
    background-color: #eee;
    border-radius: 3px;
}

#hk-product-details-sortable {
    max-width: 650px;
}

.hk-sortable-item {
    padding: 12px 15px;
    margin: 8px 0;
    border: 1px solid #ddd;
    background: #f9f9f9;
    cursor: move;
}

.hk-sortable-header {
    display: flex;
    align-items: center;
    gap: 10px;
}

.hk-sortable-header .dashicons {
    color: #888;
    cursor: grab;
}

.hk-sortable-position {
    margin: 10px 0 0 30px;
}

.hk-sortable-position select {
    margin-left: 8px;
    min-width: 230px;
}

.hk-settings-section {
    border: 1px solid #ccc;
    padding: 15px 20px;
    margin: 20px 0;
    background: #fff;
}

.hk-settings-section > legend {
    font-size: 14px;
    font-weight: 500;
    padding: 0 8px;
    background-color: #eee;
    border-radius: 3px;
    color: blue !important;
}</style>