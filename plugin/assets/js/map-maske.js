//import * as L from "../vendor/leaflet/leaflet.esm.js";
import * as L from "../es6/leaflet.js";
import * as turf from "../vendor/turf.bundle.js";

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
    this.km = 10; //km;
    this.visible = true;
    this.geojson = null;
    this.maskLayer = null;
    this.maskenfarbe = "#ffffff";
    this.cache = new MapMaskeCache();
    this.ready = this.load();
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

  getNachbargemeinden(latlng = this.latlng) {
    if (!this.geojson?.features?.length || !latlng) {
      return [];
    }

    const point = turf.point([latlng.lng, latlng.lat]);

    // Vorauswahl: Gemeinden im Umkreis von 100 km
    const suchkreis = turf.circle(point, 100, {
      units: "kilometers",
      steps: 32,
    });

    const kandidaten = this.geojson.features.filter((feature) =>
      turf.booleanIntersects(feature, suchkreis),
    );

    console.log(
      "Gemeinden gesamt:",
      this.geojson.features.length,
      "Kandidaten:",
      kandidaten.length,
    );

    // Gemeinde bestimmen, in der der Fundort liegt
    const gemeinden = kandidaten.filter((feature) =>
      turf.booleanPointInPolygon(point, feature),
    );

    if (!gemeinden.length) {
      console.warn("Keine Gemeinde am Fundort gefunden:", latlng);
      return [];
    }

    // Unmittelbar angrenzende Gemeinden ermitteln
    console.time("Nachbarschaftsprüfung");

    const nachbarn = kandidaten.filter((kandidat) => {
      if (gemeinden.includes(kandidat)) {
        return false;
      }

      const angrenzend = gemeinden.some((gemeinde) =>
        turf.booleanTouches(gemeinde, kandidat),
      );

      if (angrenzend) {
        console.log("Nachbar:", {
          name: kandidat.properties.GEN,
          ags: kandidat.properties.AGS,
        });
      }

      return angrenzend;
    });

    console.timeEnd("Nachbarschaftsprüfung");

    console.log("Gefundene Nachbargemeinden:", nachbarn.length);

    return nachbarn;
  }

  // --------------------------------------------------
  // Darstellung
  // --------------------------------------------------

  render() {
    ender() {
  if (!this.visible) return;

  console.time("render gesamt");

  const point = turf.point([...this.latlng].reverse());

  console.time("Kreis");
  const kreis = turf.circle(point, this.km, {
    units: "kilometers",
    steps: 64,
  });
  console.timeEnd("Kreis");

  console.time("Polygonfilter");
  const polygons = this.geojson.features.filter(
    (feature) =>
      turf.booleanPointInPolygon(point, feature) ||
      turf.booleanIntersects(feature, kreis),
  );
  console.timeEnd("Polygonfilter");

  console.log("Polygone:", polygons.length);
    if (!polygons.length) {
      console.warn("Kein Polygon gefunden für:", this.latlng);
      this.maskLayer?.remove();
      return;
    }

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

    // Alte Maske entfernen
    this.maskLayer?.remove();

    // Neue Maske zeichnen
    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);

    const container = this.map.getContainer();

    // Kartenbreite bestimmen
    const width = container.clientWidth;

    if (!width) {
      console.warn("Kartencontainer hat noch keine Breite");
      return;
    }

    // Höhe anhand des Seitenverhältnisses berechnen
    const maxHeight = 900;
    const height = Math.min(width / ratio, maxHeight);

    container.style.height = `${height}px`;

    // Leaflet an die neue Containergröße anpassen
    this.map.invalidateSize({ pan: false });

    // Geometrie in den sichtbaren Kartenausschnitt einpassen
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
