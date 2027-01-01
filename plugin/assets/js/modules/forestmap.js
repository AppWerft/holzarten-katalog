import * as L from "../../es6/leaflet.js";
import { decode } from "../../es6/polyline-codec-entry.js";

export default function ForestMap(getGemeinden, onSelect, waldstueckefolder) {
  let waldLayer = null;
  let forestMap = null;
  console.log("Forestmap: ", waldstueckefolder);

  // Hauptcontainer
  const searchContainer = document.createElement("div");
  searchContainer.className = "hk-forest-search";
  searchContainer.id = "hk-forest-search";

  // Suchbutton
  const forestSearchButton = document.createElement("button");
  forestSearchButton.type = "button";
  forestSearchButton.textContent = "Waldgebiete in gewählten Gemeinden suchen";
  forestSearchButton.className = "button";

  searchContainer.appendChild(forestSearchButton);

  // Beschreibung
  let forestMapDescrContainer = null;

  // Kartencontainer
  let forestMapContainer = null;

  async function ladeWaldgebiete(ags) {
    const url = `${waldstueckefolder}/${ags}.json`;
    console.log(url);
    const response = await fetch(url);
    if (!response.ok) {
      throw new Error(`Fehler beim Laden von ${ags}: HTTP ${response.status}`);
    }
    return await response.json();
  }

  function clearWaldflächen() {
    // Wald-Layer entfernen
    if (waldLayer) {
      waldLayer.remove();
      waldLayer = null;
    }

    // Waldcontainer leeren
    const container = document.getElementById("hk-forest-search");

    if (container) {
      container.innerHTML = "";
      container.style.display = "none";
    } else console.warn("kein hk-forest-search");

    // Alte Ergebnisse zurücksetzen
    this.waldgebiete = [];
  }
  // Waldflächen rendern
  function renderWaldgebiete(waelder) {
    console.log(typeof waldLayer);
    console.log(waldLayer);
    waldLayer?.remove();
    waldLayer = null;
    if (!waelder?.features?.length) {
      return;
    }

    waldLayer = L.geoJSON(waelder, {
      style: {
        color: "#267A38",
        weight: 1.5,
        fillColor: "#55A85B",
        fillOpacity: 0.4,
      },

      onEachFeature: (feature, layer) => {
        const name =
          feature.properties?.name ||
          feature.properties?.official_name ||
          "Unbenannter Wald";

        layer.bindTooltip(name, {
          sticky: true,
          direction: "auto",
        });

        layer.on("click", () => {
          const bounds = layer.getBounds();
          const center = bounds.getCenter();

          const latlng = {
            lat: center.lat,
            lng: center.lng,
          };

          console.log("Waldfläche ausgewählt:", name, latlng);

          onSelect?.(latlng);
        });
      },
    });

    waldLayer.addTo(forestMap);
    const bounds = waldLayer.getBounds();
    requestAnimationFrame(() => {
      forestMap.invalidateSize({ pan: false });

      requestAnimationFrame(() => {
        if (bounds.isValid()) {
          forestMap.fitBounds(bounds, {
            padding: [15, 15],
            maxZoom: 13,
          });
        }
      });
    });
  }

  function decodeWaldgebiete(data) {
    const precision = data.precision ?? 5;

    for (const feature of data.features ?? []) {
      const geometry = feature.geometry;

      console.log("Kodierte Geometrie:", geometry);

      const decodeRing = (encoded) => {
        const result = decode(encoded, precision);

        console.log("Decoder-Ergebnis:", result);

        return result.map(([lat, lng]) => [lng, lat]);
      };

      if (geometry.type === "Polygon") {
        geometry.coordinates = geometry.coordinates.map(decodeRing);
      }

      if (geometry.type === "MultiPolygon") {
        geometry.coordinates = geometry.coordinates.map((polygon) =>
          polygon.map(decodeRing),
        );
      }

      console.log("Dekodierte Geometrie:", geometry);
    }

    return data;
  }

  // Suche starten
  async function searchForests() {
    forestSearchButton.disabled = true;
    forestSearchButton.textContent = "Waldflächen werden geladen …";

    try {
      const gemeinden = getGemeinden();

      const waelder = {
        type: "FeatureCollection",
        features: [],
      };

      for (const gemeinde of gemeinden) {
        const ags = gemeinde.properties.AGS;

        const daten = await ladeWaldgebiete(ags);

        // Encoded Polylines dekodieren
        decodeWaldgebiete(daten);

        if (daten.features?.length) {
          waelder.features.push(...daten.features);
        }
      }

      console.log("Geladene Waldflächen:", waelder.features.length);

      renderWaldgebiete(waelder);

      const count = waelder.features.length;

      forestMapDescrContainer.innerHTML = count
        ? `<h3>Waldflächenauswahl</h3>
         <p>${count} Waldflächen gefunden.
         Durch Klick auf eine Waldfläche kann der Fundort festgelegt werden.</p>`
        : "<p>Im ausgewählten Gebiet wurden keine passenden Waldflächen gefunden.</p>";
    } catch (error) {
      console.error("Waldsuche fehlgeschlagen:", error);

      forestMapDescrContainer.innerHTML =
        "<p>Die Waldsuche ist fehlgeschlagen. Bitte erneut versuchen.</p>";
    } finally {
      forestSearchButton.disabled = false;
      forestSearchButton.textContent =
        "Waldgebiete in ausgewählten Gemeinden suchen";
    }
  }

  // Karte erst beim ersten Klick erzeugen
  function initializeForestMap() {
    if (forestMap) return;

    forestMapDescrContainer = document.createElement("div");
    forestMapDescrContainer.id = "hk-forest-map-descr";
    forestMapDescrContainer.className = "hk-forest-map-descr";

    forestMapDescrContainer.innerHTML =
      "<h3>Waldflächenauswahl</h3>" +
      "<p>Suche nach Waldflächen im ausgewählten Gemeindegebiet.</p>";

    forestMapContainer = document.createElement("div");
    forestMapContainer.id = "hk-forest-map";
    forestMapContainer.className = "hk-forest-map";

    Object.assign(forestMapContainer.style, {
      width: "100%",
      height: "300px",
      minHeight: "260px",
      marginTop: "8px",
      background: "#fff",
      position: "relative",
    });

    searchContainer.appendChild(forestMapDescrContainer);
    searchContainer.appendChild(forestMapContainer);

    forestMap = L.map(forestMapContainer, {
      zoomControl: false,
      attributionControl: false,
      dragging: true,
      scrollWheelZoom: false,
      doubleClickZoom: true,
      boxZoom: true,
      keyboard: false,
      touchZoom: false,
    });

    L.tileLayer
      .provider("BaseMapDE.Grey", {
        opacity: 0.5,
      })
      .addTo(forestMap);
  }

  // Button-Ereignis
  forestSearchButton.addEventListener("click", async () => {
    initializeForestMap();

    await searchForests();
  });

  return searchContainer;
}
