L.Control.MultiImageMarkerEditor = L.Control.extend({

    options: {
        position: 'topright',
        multiimage: {
            fillColor: '#bbbbbb',
            fillOpacity: 0.8,
            strokeColor: '#ffffff',
            strokeOpacity: 1,
            ringSize: 100,
            nichtfundorteFarbe:'#55f',
            nichtfundorteRadius: 10,
        }
    },

    onSave: function (settings) {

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

                console.log(
                    'Marker-Einstellungen gespeichert:',
                    result.data
                );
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
            const option = input.dataset.option;

            if (!option) return;

            const value = input.type === 'range'
                ? Number(input.value)
                : input.value;

            // Editorzustand aktualisieren
            this.options.multiimage[option] = value;

            // Änderung an den Marker weitergeben
            this.options.onChange?.({
                option,
                value
            });
        });

       
        // Speichern
        container.querySelector('.save-button')
            .addEventListener('click', event => {
               
                event.preventDefault();

                const settings = {
                    ...this.options.multiimage
                };
                console.log('>>>SAVE BUTTON geklickt', settings);

                this.onSave(settings);
            });
        return container;
    },

    _render: function (container) {

        const settings = this.options.multiimage;

        container.innerHTML = `
            <form>
                <div class="hk-mi-editor">
                    <table>
                        <tr>
                            <th colspan="2">
                                Einstellung der Urnenfundortmarker
                            </th>
                        </tr>
                        <tr>
                            <td width="40%">Kreisfüllfarbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="fillColor"
                                    value="${settings.fillColor}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Deckkraft</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="fillOpacity"
                                    min="0"
                                    max="1"
                                    step="0.05"
                                    value="${settings.fillOpacity}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Ringfarbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="strokeColor"
                                    value="${settings.strokeColor}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Ringdeckkraft</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="strokeOpacity"
                                    min="0"
                                    max="1"
                                    step="0.05"
                                    value="${settings.strokeOpacity}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Gesamtgröße</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="ringSize"
                                    min="50"
                                    max="200"
                                    step="5"
                                    value="${settings.ringSize}"
                                >
                            </td>
                        </tr>
                         </table>
                        <br>
                         <table>
                         <tr>
                            <th colspan="2">
                                Einstellung der „blinden“ Fundorte
                            </th>
                        </tr>
                        <tr>
                            <td width="40%">Farbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="nichtfundorteFarbe"
                                    value="${settings.nichtfundorteFarbe}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Radius</td>
                            <td>
                                <input
                                    type="range"
                                    min="5"
                                    max="50"
                                    step="3"
                                    data-option="nichtfundorteRadius"
                                    value="${settings.nichtfundorteRadius}"
                                >
                            </td>
                        </tr>
                    </table>

                    <button
                        type="button"
                        class="save-button button primary-button"
                    >
                        Einstellungen speichern
                    </button>
                </div>
            </form>
        `;
    }
});

L.control.multiImageMarkerEditor = function (options) {
    return new L.Control.MultiImageMarkerEditor(options);
};
