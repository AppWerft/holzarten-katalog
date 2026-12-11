document.addEventListener('DOMContentLoaded', () => {

    const container = document.getElementById('hk-fundortkarte');

    if (!container) {
        return;
    }

    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(container.dataset.mapsettings);

    // Karte initialisieren
    const map = L.map(container, {
        zoomControl: false,
        scrollWheelZoom: !!Number(mapsettings.allow_zoom),
        dragging: !!Number(mapsettings.allow_pan)
    }).setView([53, 10], 6);
    console.log(typeof L.tileLayer)
    // Kartenlayer
    L.tileLayer.provider(mapsettings.tile_provider).addTo(map);
});