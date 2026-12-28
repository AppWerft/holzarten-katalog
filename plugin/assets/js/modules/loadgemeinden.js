import "../../vendor/jszip.min.js";

const JSZip = window.JSZip;

export class LoadGemeinden {
  constructor(geojsonendpunkt, cache) {
    this.geojsonendpunkt = geojsonendpunkt;
    this.cache = cache;
    this.geojson = null;

    // Promise für den abgeschlossenen Ladevorgang
    this.ready = this.load();
  }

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
        return this.geojson;
      }

      // ZIP laden
      const response = await fetch(this.geojsonendpunkt);

      if (!response.ok) {
        throw new Error(`Ladefehler: ${response.status}`);
      }

      const zip = await JSZip.loadAsync(
        await response.arrayBuffer()
      );

      const file = Object.values(zip.files).find(
        (entry) =>
          (entry.name.endsWith(".json") ||
            entry.name.endsWith(".geojson")) &&
          !entry.dir &&
          !entry.name.startsWith("__MACOSX/")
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

      return this.geojson;

    } catch (error) {
      console.error("GeoJSON-Ladefehler:", error);
      throw error;
    }
  }
}