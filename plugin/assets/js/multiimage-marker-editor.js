L.Control.MultiImageMarkerEditor = L.Control.extend({
    options: {
        position: 'topright'
    },

    onAdd: function (map) {
        const container = L.DomUtil.create(
            'div',
            'leaflet-control-mi-editor'
        );

        L.DomEvent.disableClickPropagation(container);
        L.DomEvent.disableScrollPropagation(container);

        this._render(container);

        return container;
    },

    _render: function (container) {
    container.innerHTML = `
        <table class="hk-mi-editor">
            <tr>
                <th colspan="2">Einstellung der Urnenfundortmarker</th>
            </tr>
            <tr>
                <td>Kreisfüllfarbe</td>
                <td><input type="color" name="fillColor" value="#ffffff"></td>
            </tr>
            <tr>
                <td>Deckkraft</td>
                <td><input type="range" name="fillOpacity" min="0" max="1" step="0.05" value="0.8"></td>
            </tr>
            <tr>
                <td>Ringfarbe</td>
                <td><input type="color" name="strokeColor" value="#ffffff"></td>
            </tr>
            <tr>
                <td>Ringdeckkraft</td>
                <td><input type="range" name="strokeOpacity" min="0" max="1" step="0.05" value="1"></td>
            </tr>
            <tr>
                <td>Ringgröße</td>
                <td><input type="range" name="ringSize" min="50" max="200" step="5" value="60"></td>
            </tr>
        </table>
    `;
}
});

L.control.multiImageMarkerEditor = function (options) {
    return new L.Control.MultiImageMarkerEditor(options);
};