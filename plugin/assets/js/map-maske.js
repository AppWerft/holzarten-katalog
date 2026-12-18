class MapMaske {
  constructor(map, latlng, endpunkt, km = 20, maskenfarbe = "#ffffffcc") {
    this.map = map;
    this.latlng = latlng;
    this.endpunkt = endpunkt;
    this.km = km;
    this.maskenfarbe = maskenfarbe;
    this.geojson = null;
    this.maskLayer = null;

    this.load();
  }
  createMask(geojson) {
    const outerRing = [
      [-180, -90],
      [180, -90],
      [180, 90],
      [-180, 90],
      [-180, -90],
    ];

    const holes = [];

    const features =
      geojson.type === "FeatureCollection" ? geojson.features : [geojson];

    features.forEach(({ geometry }) => {
      if (!geometry) return;

      if (geometry.type === "Polygon") {
        holes.push(...geometry.coordinates);
      } else if (geometry.type === "MultiPolygon") {
        geometry.coordinates.forEach((polygon) => {
          holes.push(...polygon);
        });
      }
    });

    return {
      type: "Feature",
      properties: {},
      geometry: {
        type: "Polygon",
        coordinates: [outerRing, ...holes],
      },
    };
  }
  async load() {
    const cacheKey = `mapmaske:${this.endpunkt}`;

    // 1. Zuerst LocalStorage prüfen
    const cached = localStorage.getItem(cacheKey);

    if (cached) {
      try {
        this.geojson = JSON.parse(cached);
        console.log("GeoJSON aus LocalStorage geladen");
        this.render();
        return;
      } catch (error) {
        console.warn("Ungültiger GeoJSON-Cache, lade neu.");
        localStorage.removeItem(cacheKey);
      }
    }

    // 2. Andernfalls ZIP laden und entpacken
    try {
      const response = await fetch(this.endpunkt);

      if (!response.ok) {
        throw new Error(`ZIP-Ladefehler: ${response.status}`);
      }

      const zip = await JSZip.loadAsync(await response.arrayBuffer());

      const file = Object.values(zip.files).find(
        (file) => file.name.endsWith(".json") && !file.dir,
      );

      if (!file) {
        throw new Error("Keine GeoJSON-Datei im ZIP gefunden");
      }

      this.geojson = JSON.parse(await file.async("string"));

      // 3. Im LocalStorage speichern
      try {
        localStorage.setItem(cacheKey, JSON.stringify(this.geojson));
        console.log("GeoJSON im LocalStorage gespeichert");
      } catch (error) {
        console.warn("GeoJSON konnte nicht gecacht werden:", error);
      }

      this.render();
    } catch (error) {
      console.error("GeoJSON-Ladefehler:", error);
    }
  }
}
