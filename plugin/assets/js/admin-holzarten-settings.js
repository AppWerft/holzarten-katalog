
document.addEventListener('DOMContentLoaded', function () {
    const lupeCheckbox = document.getElementById('hk-holzarten-lupe');
    const descriptionCheckbox = document.getElementById('hk-holzarten-description');
    const latCheckbox = document.getElementById('hk-holzarten-lat');
    const gerCheckbox = document.getElementById('hk-holzarten-ger');

    const sizeInput = document.getElementById('hk-wood-size');
    const roundInput = document.getElementById('hk-holzarten-round');
    const preview = document.getElementById('hk-wood-preview');

    const description = document.getElementById('hk_beschreibung');
    const botanicalName = document.getElementById('hk_botname');
    const woodName = document.getElementById('hk_holzname');
    const sortable = document.getElementById('hk-text-sortable');
    const orderField = document.getElementById('hk-text-order');

    // Prüfen, ob alle benötigten Elemente vorhanden sind
    if (
        !lupeCheckbox ||
        !descriptionCheckbox ||
        !latCheckbox ||
        !gerCheckbox ||
        !sizeInput ||
        !roundInput ||
        !preview ||
        !description ||
        !botanicalName ||
        !woodName
    ) {
        return;
    }

    // Drag-and-drop für Textanzeigen
    if (sortable && orderField) {

        let draggedItem = null;

        // Neue Reihenfolge ins Hidden-Feld schreiben
        const updateTextOrder = () => {
            orderField.value = [
                ...sortable.querySelectorAll('.hk-sortable-item')
            ].map(item => item.dataset.key).join(',');
            orderField.value = [...sortable.querySelectorAll('.hk-sortable-item')]
                .map(item => item.dataset.key)
                .join(',');

            previewOrder();
        };

        // Ziehen beginnen
        sortable.addEventListener('dragstart', event => {
            const item = event.target.closest('.hk-sortable-item');

            if (!item) return;

            draggedItem = item;
            item.classList.add('dragging');

            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.dataset.key);
        });

        // Ziehen über einem anderen Element
        sortable.addEventListener('dragover', event => {
            event.preventDefault();

            if (!draggedItem) return;

            const target = event.target.closest('.hk-sortable-item');

            if (!target || target === draggedItem) return;

            const rect = target.getBoundingClientRect();
            const after = event.clientY > rect.top + rect.height / 2;

            sortable.insertBefore(
                draggedItem,
                after ? target.nextElementSibling : target
            );
        });

        // Ablegen
        sortable.addEventListener('drop', event => {
            event.preventDefault();
            updateTextOrder();
        });

        // Ziehen beendet
        sortable.addEventListener('dragend', () => {
            draggedItem?.classList.remove('dragging');
            draggedItem = null;

            updateTextOrder();
        });
        const previewOrder = () => {
            const elements = {
                description: description,
                ger: woodName,
                lat: botanicalName
            };

            [...sortable.querySelectorAll('.hk-sortable-item')].forEach(item => {
                const element = elements[item.dataset.key];

                if (element) {
                    preview.parentElement.appendChild(element);
                }
            });
        };
    }




    // Lupenfunktion
    const updateZoomCursor = () => {
        console.log('updateZoomCursor', lupeCheckbox.checked)
        preview.parentElement.classList.toggle(
            'hk-image-zoom',
            lupeCheckbox.checked
        );

    };

    // Bild- und Textvorschau
    const updatePreview = () => {
        const size = parseInt(sizeInput.value, 10) || 120;

        preview.style.width = size + 'px';
        preview.style.height = size + 'px';
        preview.style.aspectRatio = '1 / 1';
        preview.style.borderRadius = roundInput.checked ? '50%' : '0';

        description.style.display =
            descriptionCheckbox.checked ? 'block' : 'none';

        botanicalName.style.display =
            latCheckbox.checked ? 'block' : 'none';

        woodName.style.display =
            gerCheckbox.checked ? 'block' : 'none';
    };

    // Zoom / Lightbox
    const openZoom = () => {
        if (!lupeCheckbox.checked) {
            return;
        }
        const overlay = document.createElement('div');
        overlay.className = 'hk-zoom-overlay';
        const zoomImage = document.createElement('img');
        zoomImage.src = preview.src;
        zoomImage.alt = preview.alt;
        overlay.appendChild(zoomImage);
        document.body.appendChild(overlay);

        // Gemeinsame Schließfunktion
        const closeZoom = () => {
            overlay.remove();
            document.removeEventListener('keydown', closeOnEscape);
        };
        // ESC schließt die Vergrößerung
        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                closeZoom();
            }
        };
        document.addEventListener('keydown', closeOnEscape);
        // Schließen durch Klick
        overlay.addEventListener('click', closeZoom);
    };

    // Live-Aktualisierung
    sizeInput.addEventListener('input', updatePreview);
    [
        roundInput,
        descriptionCheckbox,
        latCheckbox,
        gerCheckbox
    ].forEach(element => {
        element.addEventListener('change', updatePreview);
    });
    lupeCheckbox.addEventListener('change', updateZoomCursor);
    // Klick auf Vorschaubild
    preview.addEventListener('click', openZoom);

    // Initiale Darstellung
    updatePreview();
    updateZoomCursor();
});