import * as L from "../es6/leaflet.js";
import tileLayerProvider from "../vendor/leaflet/leaflet-providers.js";
import MapPingLayer from "./modules/map-pinglayer.js";
import { MapSidePanel } from "./modules/map-sidepanel.js";
import { SidePanel } from "../vendor/leaflet/leaflet.sidepanel.js";
import MapMaske from "./modules/map-maske.js";
import MapSearchResults from "./modules/map-search-results.js";

document.addEventListener("DOMContentLoaded", () => {
  const STANDARDPOSITION = [51.33, 12.42];
  // ID bleibt aus Kompatibilitätsgründen ebenfalls berücksichtigt.
  document
    .querySelectorAll(".hk-origin-map, #hk-origin-map")
    .forEach(initOriginMap);

  async function initOriginMap(mapContainer) {
    const options = JSON.parse(mapContainer.dataset.options || "{}");
    const isAdmin = Number(options.admin) === 1;
    console.log(options);
    // --------------------------------------------------
    // Admin-Felder (existieren nur im Backend)
    // --------------------------------------------------

    const latField = isAdmin ? document.getElementById("_hk_origin_lat") : null;
    const lngField = isAdmin ? document.getElementById("_hk_origin_lng") : null;
    const agsField = isAdmin ? document.getElementById("_hk_origin_ags") : null;

    const zoomField = isAdmin
      ? document.getElementById("_hk_origin_zoom")
      : null;

    const canEdit = isAdmin && latField && lngField;

    // --------------------------------------------------
    // Einstellungen
    // --------------------------------------------------

    const pingColor = options.pingcolor || "#4285F4";
    const tileProvider = options.tile_provider || "OpenStreetMap.Mapnik";

    const height = parseInt(options.height, 10) || 200;
    const width = options.width ?? 100;
    const radius = parseInt(options.radius, 10) || 0;
    const position = options.position || "left";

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
      const geo = (mapContainer.dataset.geo || "")
        .split(",")
        .map((value) => parseFloat(value.trim()));

      initialLat = geo[0];
      initialLng = geo[1];
    }

    const hasPosition =
      Number.isFinite(initialLat) && Number.isFinite(initialLng);

    const fieldZoom = zoomField ? parseInt(zoomField.value, 10) : NaN;

    const initialZoom = Number.isFinite(fieldZoom) ? fieldZoom : optionZoom;

    const lat = hasPosition ? initialLat : STANDARDPOSITION[0];

    const lng = hasPosition ? initialLng : STANDARDPOSITION[1];

    // --------------------------------------------------
    // Kartencontainer gestalten
    // --------------------------------------------------

    mapContainer.classList.toggle("is-inactive", !hasPosition);

    mapContainer.style.height = `${height}px`;
    mapContainer.style.width = String(width).endsWith("%")
      ? width
      : `${width}%`;

    mapContainer.style.borderRadius = `${radius}px`;

    const mapWrapper =
      mapContainer.closest(".download_gemeinden_json-wrapper") ||
      document.getElementById("download_gemeinden_json-wrapper");

    if (mapWrapper) {
      mapWrapper.style.display = "flex";
      mapWrapper.style.justifyContent =
        position === "right"
          ? "flex-end"
          : position === "center"
            ? "center"
            : "flex-start";
    }

    // --------------------------------------------------
    // Interaktivität
    // --------------------------------------------------

    let allowZoom = isAdmin || Number(options.allow_zoom) === 1;
    let allowPan = isAdmin || Number(options.allow_pan) === 1;

    // --------------------------------------------------
    // Karte initialisieren
    // --------------------------------------------------
    mapContainer.style.visibility = "hidden";
    allowZoom = false;
    allowPan = false;
    const map = L.map(mapContainer, {
      scrollWheelZoom: allowZoom,
      doubleClickZoom: allowZoom,
      touchZoom: allowZoom,
      boxZoom: allowZoom,
      keyboard: allowZoom,
      dragging: true,
      zoomControl: allowZoom,
    }).setView([lat, lng], initialZoom);

    L.tileLayer.provider(tileProvider).addTo(map);

    // Zoomänderung nur im Admin speichern
    // Kartenposition und Zoom im Admin speichern

    if (canEdit) {
      function updateMapFields() {
        zoomField.value = map.getZoom();
        if (typeof window.updateSaveButton === "function") {
          window.updateSaveButton();
        }
      }

      map.on("moveend", updateMapFields);
      map.on("zoomend", updateMapFields);
    }

    // --------------------------------------------------
    // PingLayer
    // --------------------------------------------------

    if (canEdit || true) {
      const mapPingLayer = new MapPingLayer(map, [lat, lng], 2500, {
        color: pingColor,
        duration: 2500,
        fps: 32,
        editable: true,
        radiusRange: [5, 130],
      });
      if (hasPosition) {
        mapPingLayer.start();
      }
      const mapSearchResults = new MapSearchResults(map);
      let sidePanelContent = null;
      const mapMaske = new MapMaske(
        map,
        [lat, lng],
        options.geojsonendpunkt,
        () => {
          console.log("Callback sidePanelContent:", sidePanelContent);
          console.log(
            "Callback-Methode:",
            typeof sidePanelContent?.refreshWaldgebiete,
          );

          if (typeof sidePanelContent?.refreshWaldgebiete === "function") {
            sidePanelContent.refreshWaldgebiete();
          }
        },
        // () => sidePanelContent?.refreshWaldgebiete(),
      );

      console.log("hk-origin-map: ", options.waldstueckefolder);

      sidePanelContent = new MapSidePanel(mapMaske, {
        map,
        mapPingLayer,
        latField,
        lngField,
        zoomField,
        hasPosition,
        mapContainer,
        waldstueckefolder: options.waldstueckefolder,

        onFound: (features) => {},
        onClear: () => mapSearchResults.clear(),

        // Normale Ortssuche: vollständige Positionsänderung
        onSelect: (latlng) => {
          setPosition(latlng);
          mapMaske.latlng = latlng;
          mapSearchResults.clear();
        },

        // Waldgebiet: nur Fundort aktualisieren
        onSelectWaldgebiet: (latlng) => {
          latField.value = latlng.lat;
          lngField.value = latlng.lng;

          mapMaske.latlng = latlng;
          mapSearchResults.clear();
        },
      });

      console.log("SidePanel-Instanz:", sidePanelContent);
      console.log("Methode:", typeof sidePanelContent.refreshWaldgebiete);
      console.log(
        "Prototyp:",
        Object.getOwnPropertyNames(Object.getPrototypeOf(sidePanelContent)),
      );
      const sidePanelElement = sidePanelContent.render();

      const sidePanel = new SidePanel(sidePanelElement, {
        panelPosition: "right",
        hasTabs: false,
        pushControls: true,
      });
      if (canEdit) {
        sidePanel.addTo(map);
        sidePanel.open();
      }

      function showMap() {
        requestAnimationFrame(() => {
          map.invalidateSize({ pan: false });
          mapContainer.style.visibility = "";
        });
      }

      mapMaske.ready
        .then(() => {
          const raw = mapMaske.latlng;

          if (!raw) {
            console.warn("Kein gespeicherter Fundort");
            return;
          }

          const position = Array.isArray(raw)
            ? { lat: raw[0], lng: raw[1] }
            : { lat: raw.lat, lng: raw.lng };

          const { zentralgemeinden, nachbarn } =
            mapMaske.getNachbargemeinden(position);

          sidePanelContent.renderNachbargemeinden(zentralgemeinden, nachbarn);

          requestAnimationFrame(() => {
            sidePanelContent.neighborMap.invalidateSize();
          });
        })
        .catch((error) => {
          console.error("Initialisierung fehlgeschlagen:", error);
        });

      // --------------------------------------------------
      // Position setzen
      // --------------------------------------------------

      function setPosition(position) {
        mapMaske.setFundort(position);
        mapPingLayer.stop();

        latField.value = position.lat.toFixed(5);
        lngField.value = position.lng.toFixed(5);

        mapContainer.classList.remove("is-inactive");

        map.setView([position.lat, position.lng], Math.max(map.getZoom(), 13), {
          animate: false,
        });

        mapMaske.setPosition([position.lat, position.lng]);

        requestAnimationFrame(() => {
          mapPingLayer.setPosition(position);
          mapPingLayer.start();
        });
      }

      // --------------------------------------------------
      // Position löschen
      // --------------------------------------------------

      function clearPosition() {
        mapPingLayer.stop();

        latField.value = "";
        lngField.value = "";

        if (zoomField) {
          zoomField.value = 6;
        }

        searchInput.value = "";
        // searchResults.innerHTML = "";

        mapContainer.classList.add("is-inactive");
        clearButton.hidden = true;

        map.setView(STANDARDPOSITION, 6);
      }
    }

    // --------------------------------------------------
    // Größe nach dem Aufbau aktualisieren
    // --------------------------------------------------

    requestAnimationFrame(() => map.invalidateSize());
  }
});

// Abspeichern erst wenn etwas Sinnvolles eingetragen wurde
document.addEventListener("DOMContentLoaded", () => {
  const fields = document.querySelectorAll(".pickerfield");
  const saveButton = document.querySelector("#hk_save_fundort");

  if (!saveButton) return;

  function updateSaveButton() {
    const hasContent = Array.from(fields).some(
      (field) => field.value.trim() !== "",
    );

    saveButton.disabled = !hasContent;
  }

  fields.forEach((field) => {
    field.addEventListener("input", updateSaveButton);
    field.addEventListener("change", updateSaveButton);
  });

  updateSaveButton();

  // Für Änderungen durch Leaflet oder andere JavaScript-Funktionen
  window.updateSaveButton = updateSaveButton;
});
