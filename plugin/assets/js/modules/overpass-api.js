import osmtogeojson from "../../es6/osmtogeojson.js";
import * as turf from "../../es6/turf.js";

const OVERPASS_ENDPOINTS = [
  "https://overpass.private.coffee/api/interpreter",
  "https://maps.mail.ru/osm/tools/overpass/api/interpreter",
  "https://overpass-api.de/api/interpreter",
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
          const details = await response.text();

          console.error("Overpass-Antwort:", {
            endpoint,
            status: response.status,
            details,
            query,
          });

          throw new Error(
            `HTTP ${response.status} bei ${endpoint}\n${details}`,
          );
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
    const buffered = polygons.map((feature) => {
      const geometry = feature.geometry;

      if (!geometry || !["Polygon", "MultiPolygon"].includes(geometry.type)) {
        throw new Error("Ungültige Gemeindegeometrie.");
      }

      return turf.buffer(feature, 0.01, {
        units: "kilometers",
      });
    });

    const merged = turf.union(turf.featureCollection(buffered));

    if (!merged) {
      throw new Error("Gemeindepolygone konnten nicht vereinigt werden.");
    }

    const simplified = turf.simplify(merged, {
      tolerance: 0.0002,
      highQuality: false,
    });

    const geometry = simplified.geometry;

    // Einheitliche Struktur: Array von Polygonen
    const polygonsArray =
      geometry.type === "Polygon"
        ? [geometry.coordinates]
        : geometry.coordinates;

    // Für jedes Polygon nur den Außenring verwenden
    return polygonsArray.map((polygon) => {
      const ring = polygon[0];

      const coordinates = ring.map(([lng, lat]) => `${lat} ${lng}`).join(" ");

      return `(poly:"${coordinates}")`;
    });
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

    let filters;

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

      // Suchkreis erzeugen
      const circle = turf.circle([lng, lat], radius / 1000, {
        steps: 32,
        units: "kilometers",
      });

      filters = this.mergePolygonesAndGetFilter([circle]);
    } else {
      // Array von GeoJSON-Features
      if (!Array.isArray(gebiet) || !gebiet.length) {
        throw new Error("Ungültiges Suchpolygon.");
      }

      filters = this.mergePolygonesAndGetFilter(gebiet);
    }

    const tags = [
      'way["landuse"="forest"]',
      'relation["landuse"="forest"]',
      'way["natural"="wood"]',
      'relation["natural"="wood"]',
    ];

    // Für jedes Teilpolygon eine eigene Abfrage erzeugen
    const queries = filters.flatMap((filter) =>
      tags.map((tag) => `${tag}${filter};`),
    );

    const query = `
    [out:json][timeout:60];
    (
      ${queries.join("\n")}
    );
    out geom;
  `;

    console.log("OVERPASS QUERY:\n" + query);

    const result = await this.query(query);
    const geojson = osmtogeojson(result);

    console.log("Wälder vor Flächenfilter:", geojson.features.length);

    geojson.features = geojson.features.filter(
      (feature) =>
        ["Polygon", "MultiPolygon"].includes(feature.geometry?.type) &&
        turf.area(feature) >= minarea,
    );

    console.log(
      "Wälder über " + minarea / 10000 + " ha:",
      geojson.features.length,
    );

    return geojson;
  }
}
