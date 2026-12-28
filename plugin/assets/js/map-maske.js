//import * as L from "../vendor/leaflet/leaflet.esm.js";
import * as L from "../es6/leaflet.js";
import * as turf from "../vendor/turf.bundle.js";
import getNachbargemeinden from "./modules/getnachbargemeinden.js";

import "../vendor/jszip.min.js";
import MapMaskeCache from "./map-masken-cache.js";

const JSZip = window.JSZip;

class MapMaske {
  constructor(map, latlng, geojsonendpunkt, km = 10) {
    this.map = map;
    this.latlng = latlng;
    this.geojsonendpunkt = geojsonendpunkt.endsWith(".zip")
      ? geojsonendpunkt
      : `${geojsonendpunkt}.zip`;
    this.km = 5; //km;
    this.visible = true;
    this.geojson = null;
    this.maskLayer = null;
    this.maskenfarbe = "#ffffff";
    this.cache = new MapMaskeCache();
    this.ready = this.load();
  }
  getNachbargemeinden(latlng = this.latlng) {
    if (!latlng) return [];

    const key = `${Number(latlng.lat)},${Number(latlng.lng)}`;

    // Bereits für diese Position berechnet?
    if (this._nachbarCache?.key === key) {
      return this._nachbarCache.features;
    }

    // Nachbarn einmalig ermitteln
    const features = getNachbargemeinden.call(this, latlng);

    this._nachbarCache = {
      key,
      features,
    };

    this.nachbarFeatures = features;
    this.renderNachbarn(this.nachbarFeatures);
    return features;
  }
  renderNachbarn(nachbarfeatures = []) {
    return;
    // Alte Nachbarpolygone entfernen
    this.nachbarnLayer?.remove();
    // Eigenen Pane für Nachbargemeinden erstellen
    if (!this.map.getPane("nachbarnPane")) {
      this.map.createPane("nachbarnPane");
      this.map.getPane("nachbarnPane").style.zIndex = "450";
    }
    this.nachbarnLayer = L.geoJSON(
      {
        type: "FeatureCollection",
        features: nachbarfeatures,
      },
      {
        pane: "nachbarnPane",

        style: {
          color: "red",
          weight: 1,
          fillOpacity: 0.3,
          dashArray: "1, 5",
          lineCap: "round",
        },

        onEachFeature: (feature, layer) => {
          layer.on("click", () => {
            console.log(feature.properties.GEN);
          });
        },
      },
    ).addTo(this.map);
  }
  // Maske weg, Karte zu sehen
  hide() {
    this.visible = false;
    this.maskLayer?.remove();
    this.maskLayer = null;
  }

  show() {
    this.visible = true;

    if (this.geojson) {
      this.render();
    }
  }
  setPosition(latlng) {
    this.latlng = Array.isArray(latlng) ? latlng : [latlng.lat, latlng.lng];
    this.visible = true;

    if (this.geojson) {
      this.render();
    }
  }
  // --------------------------------------------------
  // GeoJSON laden
  // --------------------------------------------------

  async load() {
    const cacheKey = this.geojsonendpunkt;
    try {
      // Cache prüfen
      let cached = null;

      try {
        cached = await this.cache.get(cacheKey);
      } catch (error) {
        console.warn("IndexedDB-Cache nicht verfügbar:", error);
      }

      if (cached) {
        this.geojson = cached;

        this.render();
        return;
      }

      // ZIP laden

      const response = await fetch(this.geojsonendpunkt);

      if (!response.ok) {
        throw new Error(`Ladefehler: ${response.status}`);
      }

      const zip = await JSZip.loadAsync(await response.arrayBuffer());

      const file = Object.values(zip.files).find(
        (entry) =>
          (entry.name.endsWith(".json") || entry.name.endsWith(".geojson")) &&
          !entry.dir,
      );

      if (!file) {
        throw new Error("Keine GeoJSON-Datei im ZIP gefunden");
      }

      this.geojson = JSON.parse(await file.async("text"));

      // Cache speichern
      try {
        await this.cache.set(cacheKey, this.geojson);
      } catch (error) {
        console.warn("GeoJSON konnte nicht gecacht werden:", error);
      }

      this.render();
    } catch (error) {
      console.error("GeoJSON-Ladefehler:", error);
      throw error;
    }
  }

  // --------------------------------------------------
  // Maske erzeugen
  // --------------------------------------------------

  createMask(geojson) {
    const outerRing = [
      [-180, -90],
      [180, -90],
      [180, 90],
      [-180, 90],
      [-180, -90],
    ];

    const holes = [];
    const bounds = L.latLngBounds([]);

    const features =
      geojson.type === "FeatureCollection" ? geojson.features : [geojson];

    features.forEach(({ geometry }) => {
      if (!geometry) return;

      if (geometry.type === "Polygon") {
        holes.push(...geometry.coordinates);

        geometry.coordinates.forEach((ring) => {
          ring.forEach(([lng, lat]) => {
            bounds.extend([lat, lng]);
          });
        });
      } else if (geometry.type === "MultiPolygon") {
        geometry.coordinates.forEach((polygon) => {
          holes.push(...polygon);

          polygon.forEach((ring) => {
            ring.forEach(([lng, lat]) => {
              bounds.extend([lat, lng]);
            });
          });
        });
      }
    });

    // Boundingbox in Meter umrechnen
    const sw = bounds.getSouthWest();
    const ne = bounds.getNorthEast();

    const width = L.CRS.EPSG3857.distance(
      L.latLng(sw.lat, sw.lng),
      L.latLng(sw.lat, ne.lng),
    );

    const height = L.CRS.EPSG3857.distance(
      L.latLng(sw.lat, sw.lng),
      L.latLng(ne.lat, sw.lng),
    );

    const ratio = width / height;
    this.dataBounds = bounds;
    return {
      type: "Feature",
      properties: { ratio },
      geometry: {
        type: "Polygon",
        coordinates: [outerRing, ...holes],
      },
    };
  }

  // --------------------------------------------------
  // Einstellungen
  // --------------------------------------------------

  setKm(km) {
    this.km = Number(km);

    if (this.geojson) {
      this.render();
    }
  }

  setMaskenfarbe(farbe) {
    this.maskenfarbe = farbe;

    if (this.maskLayer) {
      this.maskLayer.setStyle({
        color: farbe,
        fillColor: farbe,
      });
    }
  }

  // --------------------------------------------------
  // Unmittelbar angrenzende Gemeinden ermitteln
  // --------------------------------------------------

  // --------------------------------------------------
  // Darstellung
  // --------------------------------------------------

  render() {
    if (!this.visible || !this.geojson?.features?.length) return;

    const features = this.geojson.features;

    // --------------------------------------------------
    // Bounding-Boxen einmalig vorbereiten
    // --------------------------------------------------

    features.forEach((feature) => {
      if (!feature._bounds) {
        feature._bounds = turf.bbox(feature);
      }
    });

    // --------------------------------------------------
    // Suchkreis erstellen
    // --------------------------------------------------

    const point = turf.point([...this.latlng].reverse());

    const kreis = turf.circle(point, 15.0, {
      units: "kilometers",
      steps: 64,
    });

    // Bounding-Box des Suchkreises
    const kreisBounds = turf.bbox(kreis);

    // --------------------------------------------------
    // Räumliche Vorauswahl über Bounding-Boxen
    // --------------------------------------------------

    const kandidaten = features.filter((feature) => {
      const [minLng, minLat, maxLng, maxLat] = feature._bounds;

      return (
        maxLng >= kreisBounds[0] &&
        minLng <= kreisBounds[2] &&
        maxLat >= kreisBounds[1] &&
        minLat <= kreisBounds[3]
      );
    });

    // --------------------------------------------------
    // Exakte geometrische Prüfung
    // --------------------------------------------------

    const polygons = kandidaten.filter(
      (feature) =>
        turf.booleanPointInPolygon(point, feature) ||
        turf.booleanIntersects(feature, kreis),
    );

    if (!polygons.length) {
      console.warn("Kein Polygon gefunden für:", this.latlng);
      this.maskLayer?.remove();
      this.maskLayer = null;

      return;
    }

    // --------------------------------------------------
    // Maskengeometrie erstellen
    // --------------------------------------------------

    const polygonCollection = {
      type: "FeatureCollection",
      features: polygons,
    };

    const mask = this.createMask(polygonCollection);
    const bounds = this.dataBounds;

    if (!bounds.isValid()) {
      console.error("Ungültige Bounds:", polygonCollection);

      return;
    }

    const ratio = mask.properties.ratio;

    if (!Number.isFinite(ratio) || ratio <= 0) {
      console.error("Ungültiges Seitenverhältnis:", ratio);

      return;
    }

    // --------------------------------------------------
    // Alte Maske entfernen
    // --------------------------------------------------

    this.maskLayer?.remove();
    this.maskLayer = null;

    // --------------------------------------------------
    // Neue Maske zeichnen
    // --------------------------------------------------

console.log("Ausgewählte Polygon-Features:", polygons);

console.log(
  "Bounds der ausgewählten Gemeinden:",
  turf.bbox(polygonCollection)
);



console.log("Erzeugte Maskengeometrie:", mask);



    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);

    // --------------------------------------------------
    // Kartenhöhe anpassen
    // --------------------------------------------------

    const container = this.map.getContainer();

    const width = container.clientWidth;

    if (!width) {
      console.warn("Kartencontainer hat noch keine Breite");

      return;
    }

    const maxHeight = 900;
    const height = Math.min(width / ratio, maxHeight);

    container.style.height = `${height}px`;

    // --------------------------------------------------
    // Leaflet aktualisieren
    // --------------------------------------------------

    this.map.invalidateSize({ pan: false });

    const sw = bounds.getSouthWest();
    const ne = bounds.getNorthEast();

    this.map.fitBounds(
      [
        [sw.lat, sw.lng],
        [ne.lat, ne.lng],
      ],
      {
        padding: [0, 0],
        maxZoom: 18,
      },
    );
  }
}

export default MapMaske;
