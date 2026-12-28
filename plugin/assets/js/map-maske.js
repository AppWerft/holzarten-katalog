//import * as L from "../vendor/leaflet/leaflet.esm.js";
import * as L from "../es6/leaflet.js";
import * as turf from "../vendor/turf.bundle.js";
import getNachbargemeinden from "./modules/getnachbargemeinden.js";

import "../vendor/jszip.min.js";
import MapMaskeCache from "./map-masken-cache.js";

const JSZip = window.JSZip;

class MapMaske {
  constructor(map, latlng, geojsonendpunkt, km = 20) {
    this.map = map;
    this.latlng = latlng;
    this.basisGemeinden = [];
    this.nachbarFeatures = [];
    this.ausgewaehlteNachbarn = new Map();
    this._nachbarCache = null;
    this.geojsonendpunkt = geojsonendpunkt.endsWith(".zip")
      ? geojsonendpunkt
      : `${geojsonendpunkt}.zip`;
    this.km = 50; //km;
    this.visible = true;
    this.geojson = null;
    this.maskLayer = null;
    this.maskenfarbe = "#ffffff";
    this.cache = new MapMaskeCache();
    this.ready = this.load();
  }
  getNachbargemeinden(latlng = this.latlng) {
    if (!latlng) {
      return {
        zentralgemeinden: [],
        nachbarn: [],
      };
    }

    const key = `${Number(latlng.lat)},${Number(latlng.lng)}`;

    // Cache prüfen
    let result;

    if (this._nachbarCache?.key === key) {
      result = this._nachbarCache.result;
    } else {
      // Beide Ergebnisse gemeinsam ermitteln
      result = getNachbargemeinden.call(this, latlng);

      this._nachbarCache = {
        key,
        result,
      };
    }

    // Ergebnisse in MapMaske verfügbar machen
    this.basisGemeinden = result.zentralgemeinden;
    this.nachbarFeatures = result.nachbarn;

    return result;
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
  setNachbarAuswahl(feature, selected) {
    const ags = String(feature.properties.AGS);

    if (selected) {
      this.ausgewaehlteNachbarn.set(ags, feature);
    } else {
      this.ausgewaehlteNachbarn.delete(ags);
    }

    // Zentralgemeinde + ausgewählte Nachbarn
    this.maskFeatures = this.getMaskFeatures();

    // Bestehende Maske neu erzeugen
    this.renderMask(this.maskFeatures);
  }
  setFundort(latlng) {
    const position = {
      lat: Number(latlng.lat),
      lng: Number(latlng.lng),
    };

    const changed =
      !this.latlng ||
      this.latlng.lat !== position.lat ||
      this.latlng.lng !== position.lng;

    this.latlng = position;

    if (!changed) return;

    // Alte Gemeindeauswahl zurücksetzen
    this._nachbarCache = null;
    this.basisGemeinden = [];
    this.nachbarFeatures = [];
    this.ausgewaehlteNachbarn.clear();
    this.maskFeatures = [];
  }
  getMaskFeatures() {
    return [...this.basisGemeinden, ...this.ausgewaehlteNachbarn.values()];
  }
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

    const kreis = turf.circle(point, 0.5, {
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

    // Tatsächliche Gemeinde bestimmen
    const polygons = kandidaten.filter((feature) =>
      turf.booleanPointInPolygon(point, feature),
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
