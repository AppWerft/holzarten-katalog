import osmtogeojson from "../../es6/osmtogeojson.js";
import * as turf from "../../vendor/turf.bundle.js";

const OVERPASS_ENDPOINTS = [
  "https://overpass-api.de/api/interpreter",
  "https://overpass.private.coffee/api/interpreter",
];

export default class OverpassAPI {
  constructor(endpoint = "https://overpass.private.coffee/api/interpreter") {
    this.endpoint = endpoint;
  }

  async query(query) {
    let lastError;

    for (const endpoint of OVERPASS_ENDPOINTS) {
      try {
        const response = await fetch(endpoint, {
          method: "POST",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
          },
          body: new URLSearchParams({ data: query }),
        });

        if (!response.ok) {
          throw new Error(`HTTP ${response.status} bei ${endpoint}`);
        }

        return await response.json();
      } catch (error) {
        lastError = error;
        console.warn("Overpass-Endpunkt fehlgeschlagen:", endpoint, error);
      }
    }

    throw lastError;
  }

  
  mergePolygonesAndGetFilter(polygons) {
    const buffered = polygons.map((coords) => {
      const ring = coords.map(([lat, lng]) => {
        lat = Number(lat);
        lng = Number(lng);

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
          throw new Error("Ungültige Polygonkoordinaten.");
        }

        return [lng, lat];
      });

      // Ring schließen
      if (ring[0][0] !== ring.at(-1)[0] || ring[0][1] !== ring.at(-1)[1]) {
        ring.push([...ring[0]]);
      }

      return turf.buffer(turf.polygon([ring]), 0.01, { units: "kilometers" });
    });

    const merged = union(featureCollection(buffered));

    if (!merged) {
      throw new Error("Gemeindepolygone konnten nicht vereinigt werden.");
    }

    const ring = merged.geometry.coordinates[0];

    const coordinates = ring.map(([lng, lat]) => `${lat} ${lng}`).join(" ");

    return `(poly:"${coordinates}")`;
  }

  /**
   * Waldgebiete suchen.
   *
   * Variante 1: getWaldgebiete(latlng, radius)
   * Variante 2: getWaldgebiete(polygons)
   */
  async getWaldgebiete(gebiet, options = {}) {
    console.log(gebiet);
    const { radius = 500, minarea = 10000 } = options;

    let filter;

    if (
      gebiet &&
      !Array.isArray(gebiet) &&
      "lat" in gebiet &&
      "lng" in gebiet
    ) {
      const lat = Number(gebiet.lat);
      const lng = Number(gebiet.lng);

      if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        !Number.isFinite(radius) ||
        radius <= 0
      ) {
        throw new Error("Ungültige Koordinaten oder Suchradius.");
      }
    } else {
      // Polygonabfrage:
      if (!Array.isArray(gebiet) || gebiet.length < 3) {
        throw new Error("Ungültiges Suchpolygon.");
      }

      filter = this.mergePolygonesAndGetFilter(gebiet);
    }

    const query = `
    [out:json][timeout:60];
    (
      way["landuse"="forest"]${filter};
      relation["landuse"="forest"]${filter};
      way["natural"="wood"]${filter};
      relation["natural"="wood"]${filter};
    );
    out geom;
  `;

    const result = await this.query(query);
    const geojson = osmtogeojson(result);
    console.log(
      "alle Wälder im Radius " + radius / 1000 + "km",
      geojson.features.length,
    );
    geojson.features = geojson.features.filter(
      (feature) =>
        ["Polygon", "MultiPolygon"].includes(feature.geometry?.type) &&
        turf.area(feature) >= minarea,
    );
    console.log(
      "alle Wälder > " + minarea / 10000 + "ha",
      geojson.features.length,
    );
    return geojson;
  }
}
