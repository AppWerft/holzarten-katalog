L.Control.MultiImageMarkerEditor = L.Control.extend({
    options: {
        position: 'topright',
        multiimage: {
            fillColor: '#bbbbbb',
            fillOpacity: 0.8,
            strokeColor: '#ffffff',
            strokeOpacity: 1,
            ringSize: 100
        }
    },
    onSave: settings => {

        const formData = new FormData();
        formData.append('action', 'hk_save_multiimage_settings');
        formData.append('nonce', hkMarkerSettings.nonce);
        formData.append('settings', JSON.stringify(settings));
        fetch(hkMarkerSettings.ajaxUrl, {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(result => {
                if (!result.success) {
                    throw new Error(result.data);
                }
                console.log('Marker-Einstellungen gespeichert:', result.data);
            })
            .catch(error => {
                console.error('Speichern fehlgeschlagen:', error);
            });
    },
    onAdd: function (map) {
        const container = L.DomUtil.create(
            'div',
            'leaflet-control-mi-editor'
        );

        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);

        this._render(container);

        // Änderungen unmittelbar weitergeben
        container.addEventListener('input', event => {
            const input = event.target;

            if (!input.dataset.option) return;

            const eventData = {
                option: input.dataset.option,
                value: input.type === 'range'
                    ? Number(input.value)
                    : input.value
            };

            // Eigene Einstellungen aktualisieren
            this.options.multiimage[eventData.option] = eventData.value;
            console.log('// Eigene Einstellungen aktualisieren',this.options.multiimage)
            // Änderung an den Marker weitergeben
            this.options.onChange?.(eventData); 
        });

        // Speichern
        container.querySelector('.save-button')
            .addEventListener('click', event => {
                event.preventDefault();

                const settings = {};

                container.querySelectorAll('[data-option]')
                    .forEach(input => {
                        settings[input.dataset.option] =
                            input.type === 'range'
                                ? Number(input.value)
                                : input.value;
                    });

                console.log('SAVE BUTTON geklickt', settings);

                if (typeof this.options.onSave === 'function') {
                    this.options.onSave(settings);
                } else console.error('this.options.onSave is not function');
            });

        return container;
    },

    _render: function (container) {
        const settings = this.options.multiimage;
        console.log(settings);
        container.innerHTML = `
        <form>
        <div class="hk-mi-editor">
            <table >
                <tr>
                    <th colspan="2">Einstellung der Urnenfundortmarker</th>
                </tr>
                <tr>
                    <td>Kreisfüllfarbe</td>
                    <td><input type="color" data-option="fillColor"  value="${settings.fillColor}"></td>
                </tr>
                <tr>
                    <td>Deckkraft</td>
                    <td><input type="range" data-option="fillOpacity" min="0" max="1" step="0.05" value="${settings.fillOpacity}"></td>
                </tr>
                <tr>
                    <td>Ringfarbe</td>
                    <td><input type="color" data-option="strokeColor"  value="${settings.strokeColor}"></td>
                </tr>
                <tr>
                    <td>Ringdeckkraft</td>
                    <td><input type="range" data-option="strokeOpacity" min="0" max="1" step="0.05" value="${settings.strokeOpacity}">
</td>
                </tr>
                <tr>
                    <td>Gesamtgröße</td>
                    <td><input type="range" data-option="ringSize" min="50" max="200" step="5" value="${settings.ringSize}"></td>
                </tr>          
            </table>
            <button type="button" class="save-button button primary-button">Einstellungen speichern</button>
        </div>
        </form>
           
        `;
    }
});

L.control.multiImageMarkerEditor = function (options) {
    return new L.Control.MultiImageMarkerEditor(options);
};