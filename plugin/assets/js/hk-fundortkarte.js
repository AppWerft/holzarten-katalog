document.addEventListener('DOMContentLoaded', () => {

    const container = document.getElementById('hk-fundortkarte');
    if (!container) {
        return;
    }
    console.log(container.dataset)
    const editurl = new URL(container.dataset.editurl);
    console.log(editurl)
    container.addEventListener('click', event => {
        const button = event.target.closest('.hk-fundort-edit');
        if (!button) {
            return;
        }
        console.log(button.dataset.id)
        editurl.searchParams.set('edit', button.dataset.id);
        console.log(editurl.searchParams)
        window.location.href = editurl.toString();
    });


    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(container.dataset.mapsettings);

    // Karte initialisieren
    const map = L.map(container, {
        zoomControl: false,
        scrollWheelZoom: !!Number(mapsettings.allow_zoom),
        dragging: !!Number(mapsettings.allow_pan)
    }).setView([53, 10], 6);
    L.tileLayer.provider(mapsettings.tile_provider).addTo(map);
    let pingLayer = L.pingLayer({
        duration: 2500,
        fps: 32,
        radiusRange: [5, 130],
        opacityRange: [0.5, 0]
    });
    const tooltipIcon = L.divIcon({
        className: 'hk-tooltip-anchor',
        iconSize: [1, 1],
        iconAnchor: [0, 0]
    });

    pingLayer.addTo(map);

    // Bounds aus den Fundorten bestimmen
    const bounds = L.latLngBounds([]);
    let pingLayers = [];
    let tooltippMarkers = [];  // als Fußpunkt für Tooltipp
    fundorte.forEach(fundort => {
        const lat = Number(fundort.lat);
        const lng = Number(fundort.lng);
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            bounds.extend([lat, lng]);
        }
        const position = [lat, lng];
        let html ='Inhalt des Popups';
        console.log('typeof',typeof fundort.url)
        if (editurl) {
            html = `
                <b>${fundort.name}</b>
                <p style="max-height:5em;overflow:hidden">${fundort.description}</p>
                <button 
                    class="hk-fundort-edit button primary-button" 
                    data-id="${fundort.id}">
                 Bearbeiten
                </button>
            `;
            console.log('html',html)

        } else if (Array.isArray(fundort.url)) {
            const products = fundort.url.map(product => `
                <li><a href="${product.url}">${product.name}</a></li>
            `).join('');

                    html = `
                <b>${fundort.name}</b>
                <ul>${products}</ul>
            `;
        }

        pingLayer.ping(position, 'preview');
        L.circleMarker(position, {
            radius: 8,
            fillColor: mapsettings.pingcolor,
            color: "#000",
            weight: .5,
            fillOpacity: 0.7
        }).bindTooltip(fundort.name, {
            direction: 'top',
            offset: [0, -8],
            opacity: 1
        }).bindPopup(html)
            .addTo(map);
        // Virtuellen Tooltip-Marker erzeugen
        L.marker(position, {
            icon: tooltipIcon,
            interactive: true
        })
            .bindTooltip(fundort.name, {
                direction: 'top',
                offset: [0, -8],
                opacity: 1
            })
            .addTo(map);
    });

    // Karte hinschieben:   
    if (bounds.isValid()) {
        if (bounds.getNorthEast().equals(bounds.getSouthWest())) {
            map.setView(bounds.getCenter(), 10);
        } else {
            map.fitBounds(bounds, {
                padding: [30, 30],
                maxZoom: 12
            });
        }
    }
});