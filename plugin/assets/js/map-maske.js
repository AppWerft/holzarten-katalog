import * as turf from "../vendor/turf.bundle.js";
import "../vendor/jszip.min.js";
const JSZip = window.JSZip;

class MapMaske {
  constructor(map, latlng, geojsonendpunkt, km = 50) {
    this.map = map;
    this.latlng = latlng;
    this.geojsonendpunkt = geojsonendpunkt;
    this.km = 30; //km;

    this.geojson = null;
    this.maskLayer = null;
    this.maskenfarbe = "#ffffff";

    this.load();
  }

  // --------------------------------------------------
  // IndexedDB Cache
  // --------------------------------------------------

  async getCache(key) {
    return new Promise((resolve, reject) => {
      const request = indexedDB.open("MapMaskeDB", 1);

      request.onupgradeneeded = () => {
        request.result.createObjectStore("geojsonendpoint");
      };

      request.onsuccess = () => {
        const db = request.result;
        const transaction = db.transaction("geojsonendpoint", "readonly");
        const getRequest = transaction.objectStore("geojson").get(key);

        getRequest.onsuccess = () => {
          resolve(getRequest.result || null);
          db.close();
        };

        getRequest.onerror = () => {
          reject(getRequest.error);
          db.close();
        };
      };

      request.onerror = () => reject(request.error);
    });
  }

  async setCache(key, value) {
    return new Promise((resolve, reject) => {

      const request = indexedDB.open("MapMaskeDB", 1);

      request.onupgradeneeded = () => {
        request.result.createObjectStore("geojsonendpoint");
      };

      request.onsuccess = () => {
        const db = request.result;
        const transaction = db.transaction("geojsonendpoint", "readwrite");

        transaction.objectStore("geojsonendpoint").put(value, key);

        transaction.oncomplete = () => {
          db.close();
          resolve();
        };

        transaction.onerror = () => {
          db.close();
          reject(transaction.error);
        };

        transaction.onabort = () => {
          db.close();
          reject(transaction.error);
        };
      };

      request.onerror = () => reject(request.error);
    });
  }

  // --------------------------------------------------
  // GeoJSON laden
  // --------------------------------------------------

  async load() {
    const cacheKey = this.geojsonendpunkt+'v2';
    console.log(this.geojsonendpunkt);
    try {
      // Zuerst IndexedDB prüfen
      try {
        const cached = await this.getCache(cacheKey);
        if (cached) {
          this.geojson = cached;
          console.log("GeoJSON aus IndexedDB geladen");
          this.render();
          return;
        }
      } catch (error) {
        console.warn("IndexedDB-Cache nicht verfügbar:", error);
      }
      console.log('DB fertig, nun holen')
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
        throw new Error("Keine GeoJSON-Datei im ZIP-Archiv gefunden");
      }

      // GeoJSON aus dem ZIP lesen und parsen
      this.geojson = JSON.parse(await file.async("text"));

      // Im Cache speichern
      try {
        await this.setCache(cacheKey, this.geojson);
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

    const bounds = L.geoJSON(polygonCollection).getBounds();
    const mask = this.createMask(polygonCollection);
    const ratio = mask.properties.ratio;
    console.log("ratio=" + ratio);
    this.maskLayer?.remove();

    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);
    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);

    const container = this.map.getContainer();

    // 1. Initial ausreichend große Karte
    container.style.width = "100%";
    container.style.height = "999px";
    console.log(container.style.width + "x" + container.style.height);
    this.map.invalidateSize();

    // 2. Endgültige Höhe anhand des Polygonverhältnisses
    const width = container.clientWidth;
    const maxHeight = 900;
    const height = Math.min(width / ratio, maxHeight);

    container.style.height = `${height}px`;
    //container.style.border = "1px dotted red";
    console.log(container.style.width + "x" + container.style.height);
    this.map.fitBounds(bounds, {
      padding: [0, 0],
      maxZoom: 18,
    });

    console.log({
      ratio,
      width,
      height,
      zoom: this.map.getZoom(),
      mapSize: this.map.getSize(),
    });
    this.map.invalidateSize();
  }
}
export default MapMaske;
