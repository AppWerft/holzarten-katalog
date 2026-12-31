import * as L from "../es6/leaflet.js";
import { registerShortcodeInit } from "./hk-shortcode-init.js";

import tileLayerProvider from "../vendor/leaflet/leaflet-providers.js";
import { multiImageMarker } from "./modules/multiimage-marker.js";
import { multiImageMarkerEditor } from "./modules/multiimage-marker-editor.js";

function initFundortkarten(scope = document) {
  const containers = [
    ...(scope.matches?.("#hk-fundortkarte") ? [scope] : []),
    ...scope.querySelectorAll("#hk-fundortkarte"),
  ];

  containers.forEach((container) => {
    // Mehrfache Initialisierung verhindern
    if (container.dataset.initialized === "true") {
      return;
    }

    const multiImageMarkers = [];
    const circleMarkers = [];
    const ajaxurl = container.dataset.ajaxurl;
    const nonce = container.dataset.nonce;

    const editurl = container.dataset.editurl
      ? new URL(container.dataset.editurl)
      : null;

    // Im Admin-Editor mehr Platz für die Karte lassen
    const padding = editurl ? 300 : 40;

    // Fundorte mit Texten einlesen.
    const fundorte = JSON.parse(container.dataset.fundorte || "[]");
    const mapsettings = JSON.parse(container.dataset.mapsettings || "{}");
    const urneUrl = container.dataset.urne;

    // Karte initialisieren
    const map = L.map(container, {
      zoomControl: false,
      scrollWheelZoom: !!Number(mapsettings.allow_zoom),
      dragging: !!editurl || !!Number(mapsettings.allow_pan),
    }).setView([53, 10], 6);

    container.dataset.initialized = "true";

    map.getContainer()._leaflet_map = map;

    L.tileLayer.provider(mapsettings.tile_provider).addTo(map);

    let editorControl = null;
    let hasFitted = false;

    // Kartengrenzen
    const bounds = L.latLngBounds([]);

    // Kartengröße und Ansicht aktualisieren
    function refreshMap() {
      map.invalidateSize({
        pan: false,
        animate: false,
      });
      if (!hasFitted && bounds.isValid() && container.offsetWidth > 0) {
        map.fitBounds(bounds, {
          padding: [padding, padding],
          maxZoom: 12,
        });
        hasFitted = true;
      }
      addEditorControl();
    }

    // Admin-Editor initialisieren
    function addEditorControl() {
      if (editorControl || !editurl || !multiImageMarkerEditor) {
        return;
      }

      if (container.offsetWidth === 0 || container.offsetHeight === 0) {
        return;
      }

      editorControl = multiImageMarkerEditor({
        position: "topright",

        multiimage: mapsettings.multiimage,
        nichtfundort: mapsettings.nichtfundort,

        onChange: (data) => {
          if (data.group === "multiimage") {
            multiImageMarkers.forEach((marker) => {
              marker.setOptions({
                [data.option]: data.value,
              });
            });
          } else if (data.group === "nichtfundort") {
            circleMarkers.forEach((marker) => {
              marker.setStyle({
                [data.option]: data.value,
              });
            });
          }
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
      formData.append("nonce", nonce);
      formData.append("settings", JSON.stringify(settings));

      fetch(ajaxurl, {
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

      const products = Array.isArray(fundort.products) ? fundort.products : [];

      if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        console.warn("Ungültige Koordinaten:", fundort);
        return;
      }

      if (products.length > 0) {
        bounds.extend([lat, lng]);
      }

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
        console.log(fundort)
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

      if (products.length > 0) {
        const marker = multiImageMarker(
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

    // Erste Darstellung
    requestAnimationFrame(() => {
      requestAnimationFrame(refreshMap);
    });

    // Auch bei späterem Einblenden durch Elementor aktualisieren
    const resizeObserver = new ResizeObserver(() => {
      if (container.offsetWidth > 0 && container.offsetHeight > 0) {
        refreshMap();
      }
    });

    resizeObserver.observe(container);

    // Tabwechsel: Karte neu dimensionieren
    document.addEventListener("change", (event) => {
      if (!event.target.matches('.hk-tabs input[type="radio"]')) {
        return;
      }

      if (!container.isConnected) {
        return;
      }

      requestAnimationFrame(() => {
        requestAnimationFrame(refreshMap);
      });
    });
  });
}

registerShortcodeInit(initFundortkarten);
