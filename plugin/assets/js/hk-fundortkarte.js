
console.log("EINBINDUNG: hk-fundortkarte");
import * as L from "../vendor/leaflet/leaflet.esm.js";
import tileLayerProvider from "../vendor/leaflet/leaflet-providers.js";
import multiImageMarker from './multiimagemarker.js';
import multiImageMarkerEditor from './multiimagemarkereditor.js';

document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("hk-fundortkarte");

  if (!container) {
    console.warn("Kein Kartencontainer");
    return;
  }

  const multiImageMarkers = [];
  const circleMarkers = [];

  const editurl = container.dataset.editurl
    ? new URL(container.dataset.editurl)
    : null;

  // Im Admin-Editor mehr Platz für die Karte lassen
  const padding = editurl ? 300 : 40;

  const fundorte = JSON.parse(container.dataset.fundorte || "[]");
  const mapsettings = JSON.parse(container.dataset.mapsettings || "{}");
  const urneUrl = container.dataset.urne;

  // Karte initialisieren
  const map = L.map(container, {
    zoomControl: false,
    scrollWheelZoom: !!Number(mapsettings.allow_zoom),
    dragging: !!editurl || !!Number(mapsettings.allow_pan),
}).setView([53, 10], 6);

  map.getContainer()._leaflet_map = map;

  L.tileLayer.provider(mapsettings.tile_provider).addTo(map);

  // Editor-Referenz
  let editorControl = null;

  // Kartengrenzen
  const bounds = L.latLngBounds([]);

  // Kartengröße und Ansicht aktualisieren
  function refreshMap() {
    map.invalidateSize({
      pan: false,
      animate: false,
    });

    if (bounds.isValid()) {
      map.fitBounds(bounds, {
        padding: [padding, padding],
        maxZoom: 12,
      });
    }

    addEditorControl();
  }

  // Admin-Editor initialisieren
  function addEditorControl() {
    if (editorControl) {
      console.log('schon da!');
      return;
    }
    if (!editurl ) {
      console.log('da fehlt editurl')
      return;
    }
    if ( !L.control.multiImageMarkerEditor) {
      console.log('da fehlt multiImageMarkerEditor')
      return;
    }
    if (container.offsetWidth === 0 || container.offsetHeight === 0) {
      console.log('offsetproblem')
      return;
    }

    editorControl = L.control.multiImageMarkerEditor({
      position: "topright",

      multiimage: mapsettings.multiimage,
      nichtfundort: mapsettings.nichtfundort,

      onChange: (event) => {
        // Hier deinen bisherigen vollständigen onChange-Code einsetzen
      },

      onSave: (settings) => {
        saveMapSettings(settings);
      },
    });

    editorControl.addTo(map);
  }

  // Karteneinstellungen speichern
  function saveMapSettings(settings) {
    const formData = new FormData();

    formData.append("action", "hk_save_multiimage_settings");
    formData.append("nonce", hkMarkerSettings.nonce);
    formData.append("settings", JSON.stringify(settings));

    fetch(hkMarkerSettings.ajaxUrl, {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((result) => {
        if (!result.success) {
          throw new Error(result.data);
        }
      })
      .catch((error) => {
        console.error("Speichern fehlgeschlagen:", error);
      });
  }

  // Fundorte darstellen
  fundorte.forEach((fundort) => {
    const lat = Number(fundort.lat);
    const lng = Number(fundort.lng);

    const products = Array.isArray(fundort.products)
      ? fundort.products
      : [];

    // Ungültige Koordinaten überspringen
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
      console.warn("Ungültige Koordinaten:", fundort);
      return;
    }

    // Fundorte mit Produkten in die Kartengrenzen aufnehmen
    if (products.length > 0) {
      bounds.extend([lat, lng]);
    }

    // Produktbilder für Popup erzeugen
    const productsHtml = products
      .map(
        (product) => `
          <a class="hk-fundort-produkt"
             href="${product.url}"
             title="${product.name}">
            <img
              src="${product.image || urneUrl}"
              alt="${product.name}"
              loading="lazy"
            >
            <span>${product.name}</span>
          </a>
        `,
      )
      .join("");

    const html = `
      <b>${fundort.name}</b>

      <div class="hk-fundort-urnen hk-produktanzeige">
        ${
          products.length
            ? productsHtml
            : "<i>Derweil keine Urnen von diesem Standort</i>"
        }
      </div>

      ${
        editurl
          ? `
            <p class="hk-fundort-description">
              ${fundort.description || ""}
            </p>

            <button
              class="hk-fundort-edit button button-primary"
              data-id="${fundort.id}">
              Fundort bearbeiten
            </button>
          `
          : ""
      }
    `;

    // Marker mit Produkten
    if (products.length > 0) {
      const marker = L.multiImageMarker(
        [lat, lng],
        products.map((product) => product.image || urneUrl),
        mapsettings.multiimage,
      )
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .bindPopup(html, {
          autoPan: true,
        })
        .addTo(map);

      multiImageMarkers.push(marker);
    } else {
      // Circlemarker für Fundorte ohne Produkte
      const marker = L.circleMarker(
        [lat, lng],
        mapsettings.nichtfundort || {},
      );

      marker
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .bindPopup(html)
        .addTo(map);

      circleMarkers.push(marker);
    }
  });

  // Erste Darstellung nach Aufbau der Karte
  requestAnimationFrame(() => {
    requestAnimationFrame(refreshMap);
  });

  // Tabwechsel: Karte neu dimensionieren
  document.addEventListener("change", (event) => {
    if (!event.target.matches('.hk-tabs input[type="radio"]')) {
      return;
    }

    requestAnimationFrame(() => {
      requestAnimationFrame(refreshMap);
    });
  });
});
