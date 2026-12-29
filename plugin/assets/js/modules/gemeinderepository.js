import MapMaskeCache from "./mapmaske-cache.js";

export default class GemeindeRepository {
  constructor() {
    this.cache = new MapMaskeCache();

    this.geojson = null;
    this.loaded = false;
    this.indexed = false;

    this.featuresByAGS = new Map();
    this.genByAGS = new Map();
    this.travelDescByAGS = new Map();
    this.nachbarnByAGS = new Map();
  }


  // Laden und Cache
  async init(endpunkt) {
    if (this.initialized) return;

    const response = await fetch(endpunkt);

    if (!response.ok) {
      throw new Error(
        `Fehler beim Laden der Gemeindedaten: ${response.status}`,
      );
    }

    this.geojson = await response.json();

    if (
      !this.geojson ||
      this.geojson.type !== "FeatureCollection" ||
      !Array.isArray(this.geojson.features)
    ) {
      throw new Error("Ungültiges Gemeinde-GeoJSON");
    }

    this.initialized = true;
  }

  // Indizes aufbauen
  buildIndexes() {
    if (!this.geojson) {
      throw new Error("Gemeindedaten wurden nicht geladen.");
    }
    this.featuresByAGS.clear();
    this.genByAGS.clear();
    this.travelDescByAGS.clear();
    for (const feature of this.geojson.features) {
      const properties = feature.properties;
      const ags = properties?.AGS;
      if (!ags) continue;
      this.featuresByAGS.set(ags, feature);
      if (properties.GEN) {
        this.genByAGS.set(ags, properties.GEN);
      }
      const travelDesc = properties.destatis?.travel_desc;
      if (travelDesc) {
        this.travelDescByAGS.set(ags, travelDesc);
      }
    }
    this.indexed = true;
  }

  // Zugriff auf Gemeinden
  getFeatureByAGS(ags) {}
  getGENByAGS(ags) {}
  getTravelDesc(ags) {}

  // Nachbarschaft
  getNachbarnByAGS(ags) {}

  // Mehrere Gemeinden
  getFeaturesByAGS(agsList) {}
}
