import osmtogeojson from "../../es6/osmtogeojson.js";

export default class OverpassAPI {
  constructor(endpoint = "https://overpass.private.coffee/api/interpreter") {
    this.endpoint = endpoint;
  }

  async query(query, timeout = 30000) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeout);

    try {
      const response = await fetch(this.endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: new URLSearchParams({ data: query }),
        signal: controller.signal,
      });

      if (!response.ok) {
        throw new Error(`Overpass API Fehler: HTTP ${response.status}`);
      }

      const data = await response.json();

      if (data.remark) {
        throw new Error(`Overpass API: ${data.remark}`);
      }

      return data;
    } catch (error) {
      if (error.name === "AbortError") {
        throw new Error("Overpass-Abfrage: Zeitüberschreitung.");
      }
      throw error;
    } finally {
      clearTimeout(timer);
    }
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
          way["landuse"="forest"](around:${radius},${lat},${lng});
          relation["landuse"="forest"](around:${radius},${lat},${lng});

          way["natural"="wood"](around:${radius},${lat},${lng});
          relation["natural"="wood"](around:${radius},${lat},${lng});
        );
        out geom;
      `;
      console.log(query)

    const result = await this.query(query);

    return osmtogeojson(result);
  }
}
