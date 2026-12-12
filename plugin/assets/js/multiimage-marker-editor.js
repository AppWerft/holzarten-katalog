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
        container.innerHTML = `<table style="background-color:white">
            <tr><th colspan="2">Einstellung der Urnenfundortmarker</th></tr>
            <tr><td>Kreisfüllfarbe</td><td><input type="color"></td></tr>
            <tr><td>Deckkraft</td><td><input type="range"></td></tr>
            <tr><td>Ringfarbe</td><td><input type="color"></td></tr>
            <tr><td>Ringdeckkraft</td><td><input type="range"></td></tr>
            
        </table>`;
    }
});

L.control.multiImageMarkerEditor = function (options) {
    return new L.Control.MultiImageMarkerEditor(options);
};