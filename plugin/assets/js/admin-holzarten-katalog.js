/* Holzkatalog */
jQuery(document).ready(function ($) {
    $('.hk-status-toggle').on('change', function () {
        const checkbox = $(this);
        const id = checkbox.data('id');
        const active = checkbox.is(':checked');
        const label = checkbox.siblings('.hk-status-label');
        $.post(hkAdmin.ajaxUrl, {
            action: 'holzkatalog_toggle_status',
            nonce: hkAdmin.nonce,
            id: id,
            active: active ? '1' : '0'
        })

            .done(function (response) {

                if (response.success) {
                    label.text(active ? 'Aktiv' : 'Inaktiv');
                } else {
                    checkbox.prop('checked', !active);
                    alert(response.data.message || 'Speichern fehlgeschlagen.');
                }

            })

            .fail(function (xhr, status, error) {

                console.error('AJAX-Fehler');
                console.error('HTTP-Status:', xhr.status);
                console.error('Status:', status);
                console.error('Fehler:', error);
                console.error('Antwort:', xhr.responseText);

                checkbox.prop('checked', !active);

            });
    });

});

// Filterung nach Aktiv-Status und Holzart
jQuery(document).ready(function ($) {

    const $activeFilter = $('#hk-only-active');
    const $search = $('#hk-search');
    const $table = $('#hk-catalog-table');

    if (!$table.length) {
        return;
    }

    function filterRows() {

        const onlyActive = $activeFilter.is(':checked');
        const search = ($search.val() || '')
            .trim()
            .toLocaleLowerCase('de');

        $table.find('tbody tr').each(function () {

            const $row = $(this);
            const statusCheckbox = $row.find('.hk-status-toggle').first();

            // Aktiv-Filter
            const matchesActive =
                !onlyActive ||
                (statusCheckbox.length && statusCheckbox.is(':checked'));

            // Textsuche: durchsucht den gesamten Zeileninhalt
            const rowText = $row.text().toLocaleLowerCase('de');

            const matchesSearch =
                !search || rowText.includes(search);

            $row.toggle(matchesActive && matchesSearch);
        });
    }

    // Live-Suche
    $search.on('input', filterRows);

    // Aktiv-Filter ändern und Einstellung speichern
    $activeFilter.on('change', function () {

        filterRows();

        $.ajax({
            url: hkAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'hk_save_only_active',
                nonce: hkAdmin.catalogNonce,
                only_active: $activeFilter.is(':checked') ? '1' : '0'
            }
        });
    });

    // Statusänderung einer einzelnen Holzart
    $table.on('change', '.hk-status-toggle', filterRows);

    // Initiale Filterung
    filterRows();
});


// Bild hochladen über Zwischenablage
jQuery(document).ready(function ($) {

    const $pasteArea = $('#hk-image-paste');
    const $preview = $('#hk-image-paste');
    const $fileInput = $('#image_file');

    let previewUrl = null;

    function showPreview(file) {

        // Alte Vorschau-URL freigeben.
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);
        $preview.css({
            padding: 0,
            overflow: 'hidden'
        });
        $preview.empty().append(
            $('<img>', {
                src: previewUrl,
                css: {
                    width: '100%',
                    height: '100%',
                    objectFit: 'cover',
                    display: 'block'
                }
            })
        );
    }

    // Klassische Dateiauswahl.
    $fileInput.on('change', function () {

        const file = this.files[0];

        if (file) {
            showPreview(file);
        }
    });

    // Bild aus der Zwischenablage übernehmen.
    $pasteArea.on('paste', function (event) {
        event.preventDefault();
        const clipboard = event.originalEvent.clipboardData;
        for (const item of clipboard.items) {

            if (!item.type.startsWith('image/')) {
                continue;
            }

            const blob = item.getAsFile();

            if (!blob) {
                continue;
            }

            // Dateiendung anhand des MIME-Typs bestimmen.
            const extensions = {
                'image/jpeg': 'jpg',
                'image/png': 'png',
                'image/webp': 'webp'
            };
            const extension = extensions[blob.type];
            if (!extension) {
                continue;
            }
            const file = new File(
                [blob],
                'clipboard-image.' + extension,
                { type: blob.type }
            );
            // File-Input wie bei einer normalen Dateiauswahl befüllen.
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            $fileInput[0].files = dataTransfer.files;
            // Vorschau anzeigen.
            showPreview(file);

            // Vorhandene change-Handler auslösen.
            // $fileInput.trigger('change');
           
            break;
        }
    });
    const $deleteButton = $('#hk-delete-image-button');
    const $deleteFlag = $('#hk-delete-image');

    // Bild löschen bzw. Auswahl verwerfen.
    $deleteButton.on('click', function () {

        // File-Input leeren.
        $fileInput.val('');

        // Vorschau entfernen.
        $preview.empty();

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        // Löschauftrag für ein bereits gespeichertes Bild setzen.
        $deleteFlag.val('1');

        // Aktuelle Bildanzeige ausblenden.
        $('#hk-current-image').hide();
    });

});



/*
Adminseite für Holzarten im FE
*/

document.addEventListener('DOMContentLoaded', function () {

    const columnsField = document.querySelector(
        '[name="hk_katalog_settings[spalten]"]'
    );
    const bilderField = document.querySelector(
        '[name="hk_katalog_settings[bilder]"]'
    );
    const cardField = document.querySelector(
        '[name="hk_katalog_settings[card]"]'
    );

    const nurprodukteField = document.querySelector(
        '[name="hk_katalog_settings[nurprodukte]"]'
    );

    const sortField = document.querySelector(
        '[name="hk_katalog_settings[sortierung]"]'
    );

    const preview = document.querySelector('#hk-katalog-preview');

    function updatePreview() {
        if (!preview) return;
        const columns = columnsField?.value;
        const card = cardField?.checked ?? false;
        const onlyProducts = nurprodukteField?.checked ?? false;
        const bilder = bilderField?.checked ?? false;
        const grid = preview.querySelector('.hk-wood-grid');
        console.log('nur produkte: ',onlyProducts)
        if (!grid) {
            console.log('no grid');
            return;
        }
        // Bild anzeigen?
       
        grid.querySelectorAll('.hk-wood-image').forEach(img => img.hidden= !bilder);

        // Spaltenzahl
        if (columns) {
            grid.style.setProperty('--hk-columns', columns);
        }

        // Material Design
        grid.classList.toggle('hk-material-cards', card);

        // Nur Holzarten mit WooCommerce-Produkt anzeigen
        grid.querySelectorAll('.hk-wood-card').forEach(woodCard => {
            const isProduct = woodCard.dataset.nurprodukt === '1';
            woodCard.hidden = onlyProducts && !isProduct;
            console.log(woodCard.hidden)
        });

        // Livesortierung
        const sortKey = sortField?.value === 'latin'
            ? 'nameLatin'
            : 'nameDe';

        const cards = Array.from(
            grid.querySelectorAll('.hk-wood-card')
        );

        cards.sort((a, b) => {
            return (a.dataset[sortKey] || '').localeCompare(
                b.dataset[sortKey] || '',
                'de',
                {
                    sensitivity: 'base',
                    numeric: true
                }
            );
        });

        cards.forEach(woodCard => {
            grid.appendChild(woodCard);
        });
        preview.classList.add('is-ready');
    }

    // Änderungen beobachten
    columnsField?.addEventListener('change', updatePreview);
    cardField?.addEventListener('change', updatePreview);
    nurprodukteField?.addEventListener('change', updatePreview);
    sortField?.addEventListener('change', updatePreview);
    bilderField?.addEventListener('change', updatePreview);
    
    // Initiale Darstellung
    updatePreview();
});


/**
 * Autocomplete für EN 13556
 */
jQuery(document).ready(function ($) {

    // PHP-Daten übernehmen
    const suggestions = window.hkEn13556?.suggestions || [];

    if (!suggestions.length) {
        return;
    }

    // Beide Eingabefelder konfigurieren
    const fields = [
        {
            input: $('#name_latin'),
            results: $('#hk-latin-results'),
            searchKey: 'name'
        },
        {
            input: $('#code'),
            results: $('#hk-code-results'),
            searchKey: 'code'
        }
    ];

    fields.forEach(function (field) {

        const $input = field.input;
        const $results = field.results;

        if (!$input.length || !$results.length) {
            return;
        }

        let matches = [];
        let activeIndex = -1;

        /**
         * Dropdown schließen
         */
        function closeResults() {
            $results
                .removeClass('active')
                .empty();

            matches = [];
            activeIndex = -1;
        }

        /**
         * Vorschlag übernehmen
         */
        function selectSuggestion(item) {
            $input.val(item.name);

            $('#name_latin').val(item.name);
            $('#code').val(item.code);

            // Eventuell vorhandene Listener informieren
            $('#name_latin').trigger('change');
            $('#code').trigger('change');

            closeResults();
        }

        /**
         * Aktiven Vorschlag markieren
         */
        function setActive(index) {
            activeIndex = index;

            const $items = $results.find('.hk-autocomplete-item');

            $items.removeClass('selected');

            if (activeIndex >= 0 && activeIndex < $items.length) {
                const $active = $items.eq(activeIndex);

                $active.addClass('selected');

                $active[0].scrollIntoView({
                    block: 'nearest'
                });
            }
        }

        /**
         * Vorschläge anzeigen
         */
        function renderResults() {

            const term = String($input.val())
                .trim()
                .toLocaleLowerCase();

            closeResults();

            if (!term) {
                return;
            }

            // Passende Einträge suchen
            matches = suggestions
                .filter(function (item) {
                    const value = String(item[field.searchKey] || '')
                        .toLocaleLowerCase();

                    return value.includes(term);
                })
                .slice(0, 20);

            if (!matches.length) {
                return;
            }

            // Dropdown aufbauen
            matches.forEach(function (item, index) {

                const $row = $('<div>', {
                    class: 'hk-autocomplete-item',
                    role: 'option'
                });

                $('<span>', {
                    class: 'hk-autocomplete-name'
                })
                    .text(item.name)
                    .appendTo($row);

                $('<span>', {
                    class: 'hk-autocomplete-code'
                })
                    .text(item.code)
                    .appendTo($row);

                // mousedown verhindert, dass das Eingabefeld
                // vor der Auswahl den Fokus verliert.
                $row.on('mousedown', function (event) {
                    event.preventDefault();
                    selectSuggestion(item);
                });

                $row.data('index', index);

                $results.append($row);
            });

            $results.addClass('active');
        }

        // Bei jeder Eingabe neu suchen
        $input.on('input', renderResults);

        // Tastatursteuerung
        $input.on('keydown', function (event) {

            if (!$results.hasClass('active')) {
                return;
            }

            switch (event.key) {

                case 'ArrowDown':
                    event.preventDefault();

                    setActive(
                        Math.min(activeIndex + 1, matches.length - 1)
                    );
                    break;

                case 'ArrowUp':
                    event.preventDefault();

                    setActive(
                        Math.max(activeIndex - 1, 0)
                    );
                    break;

                case 'Enter':
                    if (matches.length) {
                        event.preventDefault();

                        selectSuggestion(
                            matches[activeIndex >= 0 ? activeIndex : 0]
                        );
                    }
                    break;

                case 'Escape':
                    closeResults();
                    break;
            }
        });

        // Dropdown schließen, wenn außerhalb geklickt wird
        $(document).on('mousedown', function (event) {
            if (
                !$(event.target).closest($input.closest('.hk-autocomplete')).length
            ) {
                closeResults();
            }
        });

    });
});




