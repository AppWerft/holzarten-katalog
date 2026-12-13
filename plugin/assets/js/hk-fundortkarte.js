document.addEventListener('DOMContentLoaded', () => {

    const container = document.getElementById('hk-fundortkarte');
    if (!container) {
        return;
    }
    const multiImageMarkers = [];
    const editurl = new URL(container.dataset.editurl);
    // Admin-Editor nur bei vorhandener Bearbeitungs-URL initialisieren

    container.addEventListener('click', event => {
        const button = event.target.closest('.hk-fundort-edit');
        if (!button) {
            return;
        }
        editurl.searchParams.set('edit', button.dataset.id);
        window.location.href = editurl.toString();
    });

    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(
        container.dataset.mapsettings || '{}'
    );
    const urneUrl = container.dataset.urne;

    // Karte initialisieren
    const map = L.map(container, {
        zoomControl: false,
        scrollWheelZoom: !!Number(mapsettings.allow_zoom),
        dragging: !!Number(mapsettings.allow_pan)
    }).setView([53, 10], 6);
    L.tileLayer.provider(mapsettings.tile_provider).addTo(map);

    if (container.dataset.editurl && L.control.multiImageMarkerEditor) {
        L.control.multiImageMarkerEditor({
            position: 'topright',
            onChange: event => {

                // Alle Marker aktualisieren
                multiImageMarkers.forEach(marker => {
                    marker.setOption(event);
                });


            },
            onSave: settings => {
                saveMapSettings({
                    multiimage: settings
                });
            }
        }).addTo(map);
    }
    function saveMapSettings(settings) {

        const formData = new FormData();

        formData.append('action', 'hk_save_multiimage_settings');
        formData.append('nonce', hkMarkerSettings.nonce);
        formData.append('settings', JSON.stringify(settings.multiimage));

        fetch(hkMarkerSettings.ajaxUrl, {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(result => {
                if (!result.success) {
                    throw new Error(result.data);
                }

                console.log('Map-Einstellungen gespeichert:', result.data);
            })
            .catch(error => {
                console.error('Speichern fehlgeschlagen:', error);
            });
    }


    const bounds = L.latLngBounds([]);

    fundorte.forEach(fundort => {
        const lat = Number(fundort.lat);
        const lng = Number(fundort.lng);
        const products = fundort.products;
        if (Number.isFinite(lat) && Number.isFinite(lng)) {
            bounds.extend([lat, lng]);
        }

        // const position = [lat, lng];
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
<img class="hk-description-arrow" src="/wp-content/plugins/holzarten-katalog/assets/images/edd.svg"></img>
        if (fundort.products.length) {
            let marker = L.multiImageMarker(
                [fundort.lat, fundort.lng],
                fundort.products.map(p => p.image),
                mapsettings.multiimage
            ).bindTooltip(fundort.name, {
                direction: 'top',
                offset: [0, -8],
                opacity: 1
            }).bindPopup(html).addTo(map);
            multiImageMarkers.push(marker);
        }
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