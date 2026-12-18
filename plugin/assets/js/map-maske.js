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
      this.render();
    } catch (error) {
      console.error("GeoJSON-Ladefehler:", error);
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
  setKm(km) {
    this.km = Number(km);

    if (this.geojson) {
      this.render();
    }
  }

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

    this.maskLayer?.remove();

    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);

    this.map.fitBounds(bounds, {
      padding: [100, 15],
      maxZoom: 13,
    });

    this.map.once("moveend", () => this.map.setTileLayerOpacity(1));
  }
}
