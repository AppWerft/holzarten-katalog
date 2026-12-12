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
        // Einstellungsoberfläche erzeugen
    }
});
L.multiImageMarkerEditor = () => new L.MultiImageMarkerEditor();
