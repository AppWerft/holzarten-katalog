

document.addEventListener('DOMContentLoaded', () => {
    console.log('script=hk-origin-map');
    const STANDARDPOSITION = [51.33, 12.42];
    if (typeof L === 'undefined') {
        console.error('Leaflet ist nicht geladen.');
        return;
    }
    // ID bleibt aus Kompatibilitätsgründen ebenfalls berücksichtigt.
    document.querySelectorAll('.hk-origin-map, #hk-origin-map')
        .forEach(initOriginMap);

    function initOriginMap(mapContainer) {

        const options = JSON.parse(mapContainer.dataset.options || '{}');
        const isAdmin = Number(options.admin) === 1;
        // --------------------------------------------------
        // Admin-Felder (existieren nur im Backend)
        // --------------------------------------------------

        const latField = isAdmin
            ? document.getElementById('_hk_origin_lat')
            : null;

        const lngField = isAdmin
            ? document.getElementById('_hk_origin_lng')
            : null;

        const zoomField = isAdmin
            ? document.getElementById('_hk_origin_zoom')
            : null;

        const canEdit = isAdmin && latField && lngField;

        // --------------------------------------------------
        // Einstellungen
        // --------------------------------------------------

        const pingColor = options.pingcolor || '#4285F4';
        const tileProvider = options.tile_provider || 'OpenStreetMap.Mapnik';

        const height = parseInt(options.height, 10) || 200;
        const width = options.width ?? 100;
        const radius = parseInt(options.radius, 10) || 0;
        const position = options.position || 'left';

        const optionZoom = parseInt(options.zoom, 10) || 6;

        // --------------------------------------------------
        // Koordinaten und Zoom bestimmen
        // --------------------------------------------------

        let initialLat;
        let initialLng;

        if (canEdit) {

            initialLat = parseFloat(latField.value);
            initialLng = parseFloat(lngField.value);

        } else {

            const geo = (mapContainer.dataset.geo || '')
                .split(',')
                .map(value => parseFloat(value.trim()));

            initialLat = geo[0];
            initialLng = geo[1];
        }

        const hasPosition =
            Number.isFinite(initialLat) &&
            Number.isFinite(initialLng);

        const fieldZoom = zoomField
            ? parseInt(zoomField.value, 10)
            : NaN;

        const initialZoom = Number.isFinite(fieldZoom)
            ? fieldZoom
            : optionZoom;

        const lat = hasPosition
            ? initialLat
            : STANDARDPOSITION[0];

        const lng = hasPosition
            ? initialLng
            : STANDARDPOSITION[1];

        // --------------------------------------------------
        // Kartencontainer gestalten
        // --------------------------------------------------

        mapContainer.classList.toggle('is-inactive', !hasPosition);

        mapContainer.style.height = `${height}px`;
        mapContainer.style.width = String(width).endsWith('%')
            ? width
            : `${width}%`;

        mapContainer.style.borderRadius = `${radius}px`;

        const mapWrapper = mapContainer.closest('.hk-origin-map-wrapper')
            || document.getElementById('hk-origin-map-wrapper');

        if (mapWrapper) {
            mapWrapper.style.display = 'flex';
            mapWrapper.style.justifyContent =
                position === 'right' ? 'flex-end' :
                    position === 'center' ? 'center' :
                        'flex-start';
        }

        // --------------------------------------------------
        // Interaktivität
        // --------------------------------------------------

        const allowZoom = isAdmin || Number(options.allow_zoom) === 1;
        const allowPan = isAdmin || Number(options.allow_pan) === 1;

        // --------------------------------------------------
        // Karte initialisieren
        // --------------------------------------------------

        const map = L.map(mapContainer, {
            scrollWheelZoom: allowZoom,
            doubleClickZoom: allowZoom,
            touchZoom: allowZoom,
            boxZoom: allowZoom,
            keyboard: allowZoom,
            dragging: allowPan,
            zoomControl: allowZoom
        }).setView([lat, lng], initialZoom);

        L.tileLayer.provider(tileProvider).addTo(map);

        // Zoomänderung nur im Admin speichern
        // Kartenposition und Zoom im Admin speichern
        
        if (canEdit) {
alert('canEdit')
            function updateMapFields() {
                const center = map.getCenter();
                console.log(center,map.getZoom());
                latField.value = center.lat.toFixed(6);
                lngField.value = center.lng.toFixed(6);
                zoomField.value = map.getZoom();

                // Speichern-Button aktualisieren
                if (typeof window.updateSaveButton === 'function') {
                    window.updateSaveButton();
                }
            }

            map.on('moveend', updateMapFields);
            map.on('zoomend', updateMapFields);
        }

        // --------------------------------------------------
        // PingLayer
        // --------------------------------------------------

        let pingLayer = null;
        let pingTimer = null;

        if (typeof L.pingLayer === 'function') {
            pingLayer = L.pingLayer({
                duration: 2500,
                fps: 32,
                radiusRange: [5, 130],
                opacityRange: [0.5, 0]
            });
        } else {
            console.warn('Leaflet PingLayer ist nicht geladen.');
        }

        // --------------------------------------------------
        // Ping-Funktionen
        // --------------------------------------------------

        function clearPing() {

            if (pingTimer) {
                clearInterval(pingTimer);
                pingTimer = null;
            }

            if (!pingLayer) return;

            const pings = pingLayer.data();

            if (Array.isArray(pings)) {
                pings.forEach(ping => ping.c.remove());
                pings.length = 0;
            }

            if (map.hasLayer(pingLayer)) {
                map.removeLayer(pingLayer);
            }
        }

        function darkenColor(hex, factor = 0.75) {

            hex = hex.replace('#', '');

            const r = parseInt(hex.substring(0, 2), 16);
            const g = parseInt(hex.substring(2, 4), 16);
            const b = parseInt(hex.substring(4, 6), 16);

            const toHex = value =>
                Math.round(value * factor)
                    .toString(16)
                    .padStart(2, '0');

            return '#' + toHex(r) + toHex(g) + toHex(b);
        }

        function addPing(position) {

            if (!pingLayer) return;

            pingLayer.ping(
                [position.lng, position.lat],
                'origin'
            );

            const pings = pingLayer.data();

            if (pings.length) {
                const ping = pings[pings.length - 1];

                ping.c
                    .attr('fill', pingColor)
                    .attr('stroke', darkenColor(pingColor));
            }
        }

        function startPing(position) {

            if (!pingLayer) return;

            clearPing();

            pingLayer.addTo(map);
            addPing(position);

            pingTimer = setInterval(() => {

                let currentPosition = position;

                // Im Backend aktuelle Eingabefelder berücksichtigen
                if (canEdit) {

                    const currentLat = parseFloat(latField.value);
                    const currentLng = parseFloat(lngField.value);

                    if (
                        !Number.isFinite(currentLat) ||
                        !Number.isFinite(currentLng)
                    ) {
                        return;
                    }

                    currentPosition = {
                        lat: currentLat,
                        lng: currentLng
                    };
                }

                addPing(currentPosition);

            }, 2500);
        }

        // Vorhandene Position anzeigen
        if (hasPosition) {
            startPing({
                lat: initialLat,
                lng: initialLng
            });
        }

        // --------------------------------------------------
        // Ab hier ausschließlich Admin-Funktionen
        // --------------------------------------------------

        if (canEdit) {

            let clearButton = null;
            let searchInput = null;
            let searchResults = null;
            let searchTimer = null;
            let searchController = null;

            // --------------------------------------------------
            // Ortssuche als Leaflet-Control
            // --------------------------------------------------

            const SearchControl = L.Control.extend({

                options: {
                    position: 'topright'
                },

                onAdd: () => {

                    const container = L.DomUtil.create(
                        'div',
                        'hk-origin-search-control'
                    );

                    searchInput = L.DomUtil.create(
                        'input',
                        '',
                        container
                    );

                    searchInput.type = 'search';
                    searchInput.id = 'hk-origin-search-input';
                    searchInput.placeholder = 'Ort oder Adresse suchen …';
                    searchInput.autocomplete = 'off';

                    clearButton = L.DomUtil.create(
                        'button',
                        'hk-origin-clear',
                        container
                    );

                    clearButton.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="19" height="19"
                            viewBox="0 0 24 24"
                            stroke="#c62828"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M3 6h18"/>
                            <path d="M8 6V4h8v2"/>
                            <path d="M19 6l-1 14H6L5 6"/>
                            <path d="M10 11v6"/>
                            <path d="M14 11v6"/>
                        </svg>`;

                    clearButton.type = 'button';
                    clearButton.title = 'Geoposition löschen';

                    clearButton.setAttribute(
                        'aria-label',
                        'Geoposition löschen'
                    );

                    clearButton.hidden = !hasPosition;

                    searchResults = L.DomUtil.create(
                        'div',
                        '',
                        container
                    );

                    searchResults.id = 'hk-origin-search-results';

                    L.DomEvent.disableClickPropagation(container);
                    L.DomEvent.disableScrollPropagation(container);

                    L.DomEvent.on(
                        clearButton,
                        'click',
                        clearPosition
                    );

                    return container;
                }
            });

            map.addControl(new SearchControl());

            // --------------------------------------------------
            // Position setzen
            // --------------------------------------------------

            function setPosition(position) {

                clearPing();

                latField.value = position.lat.toFixed(6);
                lngField.value = position.lng.toFixed(6);

                mapContainer.classList.remove('is-inactive');
                clearButton.hidden = false;

                map.setView(
                    [position.lat, position.lng],
                    Math.max(map.getZoom(), 13),
                    { animate: false }
                );

                requestAnimationFrame(() => startPing(position));
            }

            // --------------------------------------------------
            // Position löschen
            // --------------------------------------------------

            function clearPosition() {

                clearPing();

                latField.value = '';
                lngField.value = '';

                if (zoomField) {
                    zoomField.value = 6;
                }

                searchInput.value = '';
                searchResults.innerHTML = '';

                mapContainer.classList.add('is-inactive');
                clearButton.hidden = true;

                map.setView(STANDARDPOSITION, 6);
            }

            // --------------------------------------------------
            // Photon-Ortssuche
            // --------------------------------------------------

            searchInput.addEventListener('input', () => {

                clearPing();
                clearTimeout(searchTimer);

                const searchTerm = searchInput.value.trim();

                if (searchTerm.length < 3) {
                    searchResults.innerHTML = '';
                    return;
                }

                searchTimer = setTimeout(
                    () => getPosition(searchTerm),
                    350
                );
            });

            searchInput.addEventListener('focus', () => {
                searchInput.value = '';
                searchResults.innerHTML = '';
            });

            async function getPosition(searchTerm) {

                if (searchController) {
                    searchController.abort();
                }

                const controller = new AbortController();
                searchController = controller;

                searchResults.innerHTML = `
                    <div class="hk-search-loading">
                        <span class="hk-search-spinner"></span>
                        <span>Suche läuft …</span>
                    </div>
                `;

                try {

                    const response = await fetch(
                        `https://photon.komoot.io/api/?q=${encodeURIComponent(searchTerm)}&limit=5&lang=de`,
                        { signal: controller.signal }
                    );

                    if (!response.ok) {
                        throw new Error(`HTTP-Fehler: ${response.status}`);
                    }

                    const data = await response.json();

                    if (searchController !== controller) return;

                    searchResults.innerHTML = '';

                    data.features.forEach(feature => {

                        const properties = feature.properties;
                        const coordinates = feature.geometry.coordinates;

                        const name = [
                            properties.name,
                            properties.street,
                            properties.housenumber,
                            properties.postcode,
                            properties.city,
                            properties.country
                        ].filter(Boolean).join(', ');

                        const item = document.createElement('div');

                        item.className = 'hk-search-result';
                        item.textContent = name;

                        item.addEventListener('click', event => {

                            L.DomEvent.stopPropagation(event);

                            const position = {
                                lat: coordinates[1],
                                lng: coordinates[0]
                            };

                            setPosition(position);

                            searchInput.value = name;
                            searchResults.innerHTML = '';
                        });

                        searchResults.appendChild(item);
                    });

                } catch (error) {

                    if (error.name !== 'AbortError') {

                        console.error('Fehler bei der Ortssuche:', error);

                        if (searchController === controller) {
                            searchResults.textContent =
                                'Die Suche ist fehlgeschlagen.';
                        }
                    }

                } finally {

                    if (searchController === controller) {
                        searchController = null;
                    }
                }
            }
        }

        // --------------------------------------------------
        // Größe nach dem Aufbau aktualisieren
        // --------------------------------------------------

        requestAnimationFrame(() => map.invalidateSize());

    }
});

// Abspeichern erst wenn etwas Sinnvolles eingetragen wurde
document.addEventListener('DOMContentLoaded', () => {
    console.log('Änderungssensor')
    const fields = document.querySelectorAll('.pickerfield');
    const saveButton = document.querySelector('#hk_save_fundort');

    if (!saveButton) return;
    console.log(fields)
    function updateSaveButton() {
        console.log('updateSaveButton()');
        const hasContent = Array.from(fields).some(field =>
            field.value.trim() !== ''
        );

        saveButton.disabled = !hasContent;
    }

    fields.forEach(field => {
        field.addEventListener('input', updateSaveButton);
        field.addEventListener('change', updateSaveButton);
    });

    updateSaveButton();

    // Für Änderungen durch Leaflet oder andere JavaScript-Funktionen
    window.updateSaveButton = updateSaveButton;
});
