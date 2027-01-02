import MapMaskeCache from "./map-masken-cache.js";
import * as turf from "../../es6/turf.js";

class GemeindeRepository {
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
  buildIndex() {
    if (this.indexed || !this.geojson) return;

    for (const feature of this.geojson.features) {
      const properties = feature.properties;
      const ags = String(properties.AGS ?? "");

      if (!ags) continue;

      this.featuresByAGS.set(ags, feature);

      this.genByAGS.set(ags, properties.GEN ?? null);

      this.travelDescByAGS.set(ags, properties.TravelDesc ?? null);
    }

    this.indexed = true;
  }
  async init(endpunkt) {
    if (this.loaded) return;
    let geojson = await this.cache.get(endpunkt);

    if (!geojson) {
      const response = await fetch(endpunkt);

      if (!response.ok) {
        throw new Error(
          `Gemeindedaten konnten nicht geladen werden: ${response.status}`,
        );
      }

      geojson = await response.json();

      if (
        geojson?.type !== "FeatureCollection" ||
        !Array.isArray(geojson.features)
      ) {
        throw new Error("Ungültiges Gemeinde-GeoJSON");
      }

      await this.cache.set(endpunkt, geojson);
    }

    this.geojson = geojson;
    this.buildIndex();
    this.loaded = true;
  }
  // GEN = Ortsnamen
  getOrtsname(ags) {
    if (Array.isArray(ags)) {
      return ags.map((id) => this.genByAGS.get(id) ?? null);
    }

    return this.genByAGS.get(ags) ?? null;
  }

  // TravelDesc = Reisegebiet
  getReisegebiet(ags) {
    if (Array.isArray(ags)) {
      return ags.map((id) => this.travelDescByAGS.get(id) ?? null);
    }
    return this.travelDescByAGS.get(ags) ?? null;
  }

  // Nachbarschaft
  getNachbarnByAGS(ags) {
    return this.nachbarnByAGS.get(ags) ?? [];
  }

  getNachbargemeinden(latlng) {
    if (!this.geojson?.features?.length || !latlng) {
      return {
        zentralgemeinden: [],
        nachbarn: [],
      };
    }

    const features = this.geojson.features;

    // Bounding-Boxen einmalig berechnen und zwischenspeichern
    features.forEach((feature) => {
      if (!feature._bounds) {
        feature._bounds = turf.bbox(feature);
      }
    });

    const point = turf.point([latlng.lng, latlng.lat]);
    const latDelta = 100 / 111.32;
    const lngDelta = 100 / (111.32 * Math.cos((latlng.lat * Math.PI) / 180));

    const bbox = {
      minLat: latlng.lat - latDelta,
      maxLat: latlng.lat + latDelta,
      minLng: latlng.lng - lngDelta,
      maxLng: latlng.lng + lngDelta,
    };

    const kandidaten = features.filter((feature) => {
      const [minLng, minLat, maxLng, maxLat] = feature._bounds;

      return (
        maxLat >= bbox.minLat &&
        minLat <= bbox.maxLat &&
        maxLng >= bbox.minLng &&
        minLng <= bbox.maxLng
      );
    });

    // Zentralgemeinde bestimmen
    const zentralgemeinden = kandidaten.filter((feature) =>
      turf.booleanPointInPolygon(point, feature),
    );

    // Reisegebiet der Zentralgemeinde
    const reisegebiet = zentralgemeinden
      .map((gemeinde) => gemeinde.properties.destatis?.travel_desc)
      .filter(Boolean);

    console.log(reisegebiet.pop());

    if (!zentralgemeinden.length) {
      console.warn("Keine Gemeinde am Fundort gefunden:", latlng);
      return {
        zentralgemeinden: [],
        nachbarn: [],
      };
    }

    // Nachbargemeinden bestimmen
    const nachbarn = kandidaten.filter((kandidat) => {
      if (zentralgemeinden.includes(kandidat)) {
        return false;
      }
      return zentralgemeinden.some((gemeinde) => {
        const overlap = turf.lineOverlap(gemeinde, kandidat, {
          tolerance: 0.5,
        });

        return overlap.features.length > 0;
      });
    });
    // Nachbarschaften bidirektional speichern
    for (const gemeinde of zentralgemeinden) {
      const ags = String(gemeinde.properties.AGS);
      const ids = new Set(this.nachbarnByAGS.get(ags) ?? []);
      for (const nachbar of nachbarn) {
        ids.add(String(nachbar.properties.AGS));
      }

      this.nachbarnByAGS.set(ags, [...ids]);
    }
    return {
      zentralgemeinden,
      nachbarn,
    };
  }

  getAGByPosition(latlng, km = 50) {
    if (!this.loaded || !this.geojson) {
      throw new Error("Gemeindedaten sind noch nicht geladen.");
    }

    const lat = Number(Array.isArray(latlng) ? latlng[0] : latlng?.lat);
    const lng = Number(Array.isArray(latlng) ? latlng[1] : latlng?.lng);

    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
      console.warn("Ungültige Fundortkoordinaten:", latlng);
      return [];
    }

    const point = turf.point([lng, lat]);

    // Suchkreis um den Fundort
    const suchkreis = turf.circle(point, km, {
      units: "kilometers",
      steps: 32,
    });

    // Bounding Box des Suchkreises
    const bounds = turf.bbox(suchkreis);

    const kandidaten = this.geojson.features.filter((feature) => {
      if (!feature._bounds) {
        feature._bounds = turf.bbox(feature);
      }

      const [minLng, minLat, maxLng, maxLat] = feature._bounds;
      const [sMinLng, sMinLat, sMaxLng, sMaxLat] = bounds;

      return !(
        maxLng < sMinLng ||
        minLng > sMaxLng ||
        maxLat < sMinLat ||
        minLat > sMaxLat
      );
    });

    // Alle Gemeinden, die den Suchkreis schneiden
    return kandidaten.filter((feature) =>
      turf.booleanIntersects(suchkreis, feature),
    );
  }

  getAlleReisegebiete() {
    if (!this.geojson?.features) return [];

    return [
      ...new Set(
        this.geojson.features
          .map((feature) => feature.properties.destatis?.travel_desc)
          .filter(Boolean),
      ),
    ].sort((a, b) => a.localeCompare(b, "de"));
  }
}

const gemeindeRepository = new GemeindeRepository();

export default gemeindeRepository;
