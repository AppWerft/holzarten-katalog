import * as turf from "../vendor/turf.bundle.js";
import "../vendor/jszip.min.js";
import MapMaskeCache from "./map-masken-cache.js";
const JSZip = window.JSZip;

class MapMaske {
  constructor(map, latlng, geojsonendpunkt, km = 50) {
    this.map = map;
    this.latlng = latlng;
    this.geojsonendpunkt = geojsonendpunkt;
    this.km = km; //km;

    this.geojson = null;
    this.maskLayer = null;
    this.maskenfarbe = "#ffffff";
    this.cache = new MapMaskeCache();
    this.load();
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
        console.log("GeoJSON aus IndexedDB geladen");
        this.render();
        return;
      }

      // ZIP laden
      const response = await fetch(this.geojsonendpunkt + ".zip");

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
        console.log("GeoJSON in IndexedDB gespeichert");
      } catch (error) {
        console.warn("GeoJSON konnte nicht gecacht werden:", error);
      }

      this.render();
    } catch (error) {
      console.error("GeoJSON-Ladefehler:", error);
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
    console.log("L:", L);
    console.log("Bounds:", bounds);
    console.log("Bounds-Typ:", bounds.constructor.name);
    console.log("Bounds-Prototyp:", Object.getPrototypeOf(bounds));
    console.log("L.latLngBounds:", L.latLngBounds);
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
  // Darstellung
  // --------------------------------------------------

  render() {
    const point = turf.point([...this.latlng].reverse());

    const kreis = turf.circle(point, this.km, {
      units: "kilometers",
      steps: 64,
    });

    const polygons = this.geojson.features.filter(
      (feature) =>
        turf.booleanPointInPolygon(point, feature) ||
        turf.booleanIntersects(feature, kreis),
    );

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

    console.log("Leaflet-Version:", L.version);
    console.log("Map-Bounds:", this.map.getBounds());
    console.log("Bounds-Konstruktor:", bounds.constructor);
    console.log("Map-Konstruktor:", this.map.constructor);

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

    console.log("Bounds:", {
      valid: bounds.isValid(),
      southWest: bounds.getSouthWest(),
      northEast: bounds.getNorthEast(),
      polygons: polygons.length,
      mapSize: this.map.getSize(),
    });
    console.log("dataBounds:", this.dataBounds);
    console.log("dataBounds-Typ:", this.dataBounds.constructor.name);
    console.log("SouthWest:", this.dataBounds.getSouthWest());
    console.log("NorthEast:", this.dataBounds.getNorthEast());
console.log(
  "Karte gehört zu globalem L:",
  this.map instanceof L.Map
);

console.log(
  "Bounds gehören zu globalem L:",
  bounds instanceof L.LatLngBounds
);
    // Geometrie in den sichtbaren Kartenausschnitt einpassen
    const sw = bounds.getSouthWest();
const ne = bounds.getNorthEast();

this.map.fitBounds(
  [
    [sw.lat, sw.lng],
    [ne.lat, ne.lng]
  ],
  {
    padding: [0, 0],
    maxZoom: 18
  }
);
  }
}
export default MapMaske;
