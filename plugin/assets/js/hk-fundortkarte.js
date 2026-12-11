document.addEventListener('DOMContentLoaded', () => {
    // Bestimmung Radius, nicht kleiner min, wächst gedämpft.
    // Radius wächst gedämpft zwischen min und max.
    const getCircleProps = urnenanzahl => {
        const min = 8;
        const max = 30;
        const radius = min + Math.sqrt(Math.max(0, urnenanzahl - 1) * 10);
        return {
            radius: Math.min(radius, max),
            fillOpacity: urnenanzahl == 0 ? 0.3 : 0.7
        };
    };
    const container = document.getElementById('hk-fundortkarte');
    if (!container) {
        return;
    }

    const editurl = new URL(container.dataset.editurl);

    container.addEventListener('click', event => {
        const button = event.target.closest('.hk-fundort-edit');
        if (!button) {
            return;
        }

        editurl.searchParams.set('edit', button.dataset.id);

        window.location.href = editurl.toString();
    });

    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(container.dataset.mapsettings);
    const urneUrl = container.dataset.urne;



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
    const bounds = L.latLngBounds([]);
    let pingLayers = [];
    let tooltippMarkers = [];  // als Fußpunkt für Tooltipp
    fundorte.forEach(fundort => {
        const lat = Number(fundort.lat);
        const lng = Number(fundort.lng);
        const products = fundort.products;
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            bounds.extend([lat, lng]);
        }
        if (fundort.products.length) {
            console.log(fundort.products.map(p => p.image));
            L.multiImageMarker(
                [fundort.lat, fundort.lng],
                fundort.products.map(p => p.image)
            ).addTo(map);
        }
        const position = [lat, lng];
        let html = 'Inhalt des Popups';
        const productsHtml = fundort.products.map(product => `
                <a href="${product.url}" title="${product.name}">
                    <img
                        src="${product.image || urneUrl}"
                        alt="${product.name}"
                        loading="lazy"
                    >
                </a>`).join('');
        const urnenanzahl = fundort.products.length;
        if (editurl) {
            html = `
                <b>${fundort.name}</b>
               <div class="hk-fundort-urnen hk-produktanzeige">
                  ${urnenanzahl ? productsHtml : '<i>Derweil keine Urnen von diesem Standort</i>'}   
            </div>
                <p class="hk-fundort-description">${fundort.description}</p>
                <button 
                    class="hk-fundort-edit button button-primary" 
                    data-id="${fundort.id}">
                 Fundort bearbeiten
                </button>
            `;

        } else if (Array.isArray(fundort.products) && fundort.products.length > 0) {
            console.log(fundort.products)
            const productsHtml = fundort.products.map(product => `
                <a href="${product.url}" title="${product.name}">
                    <img
                        src="${product.image || urneUrl}"
                        alt="${product.name}"
                        loading="lazy"
                    >
                </a>`).join('');

            html = `
                <b>${fundort.name}</b>
                <ul>${productsHtml}</ul>
            `;
        }

        pingLayer.ping(position, 'preview');
        L.circleMarker(position, {
            ...getCircleProps(urnenanzahl),
            fillColor: mapsettings.pingcolor,
            color: "#000",
            weight: .5,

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