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

  /**
   * Waldgebiete suchen.
   *
   * Variante 1: getWaldgebiete(latlng, radius)
   * Variante 2: getWaldgebiete(polygon)
   */
  async getWaldgebiete(gebiet, radius) {
    console.log(gebiet)
    let filter;

    if (radius !== undefined) {
      const lat = Number(Array.isArray(gebiet) ? gebiet[0] : gebiet?.lat);
      const lng = Number(Array.isArray(gebiet) ? gebiet[1] : gebiet?.lng);
      console.log(lat,lng);
      if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        !Number.isFinite(radius) ||
        radius <= 0
      ) {
        throw new Error("Ungültige Koordinaten oder Suchradius.");
      }
      console.log('Filter')
      filter = `(around:${radius},${lat},${lng})`;
      console.log(filter)
    } else {
      if (!Array.isArray(gebiet) || gebiet.length < 3) {
        throw new Error("Ungültiges Suchpolygon.");
      }
      const coordinates = gebiet
        .map(([lat, lng]) => {
          lat = Number(lat);
          lng = Number(lng);

          if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            throw new Error("Ungültige Polygonkoordinaten.");
          }

          return `${lat} ${lng}`;
        })
        .join(" ");
      console.log(coordinates);  

      filter = `(poly:"${coordinates}")`;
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

const MIN_FLAECHE = 10000; // 1 ha

geojson.features = geojson.features.filter(feature =>
  ["Polygon", "MultiPolygon"].includes(feature.geometry?.type) &&
  turf.area(feature) >= MIN_FLAECHE
);

return geojson;
  }
}
