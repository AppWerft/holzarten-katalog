function renderMapMaske(map, latlng, endpunkt, km = 20) {
  async function loadGeoJSON(zipUrl) {
    const response = await fetch(zipUrl);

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

    return JSON.parse(await file.async("string"));
  }
  loadGeoJSON(endpunkt)
    .then((geojson) => {
      kreisGeoJSON = geojson;

      const point = turf.point([...latlng].reverse());

      const kreis = turf.circle(point, km, {
        units: "kilometers",
        steps: 64,
      });

      // Alle Polygone im Umkreis oder mit enthaltenem Standort
      const polygons = geojson.features.filter((feature) => {
        const enthaeltPunkt = turf.booleanPointInPolygon(point, feature);
        const schneidetKreis = turf.booleanIntersects(feature, kreis);
        return enthaeltPunkt || schneidetKreis;
      });

      if (!polygons.length) {
        console.warn("Kein Polygon gefunden für:", STANDARDPOSITION);
        return;
      }

      const polygonCollection = {
        type: "FeatureCollection",
        features: polygons,
      };

      const bounds = L.geoJSON(polygonCollection).getBounds();

      map.fitBounds(bounds, {
        padding: [100, 15],
        maxZoom: 13,
      });

      // Erst nach abgeschlossener Kartenbewegung einblenden
      map.once("moveend", () => tileLayer.setOpacity(1));

      const mask = createMask(polygonCollection);

      maskLayer = L.geoJSON(mask, {
        style: {
          color: maskenfarbeInput.value,
          weight: 0,
          fillColor: maskenfarbeInput.value,
          fillOpacity: 1,
        },
      }).addTo(map);
    })
    .catch((error) => {
      console.error("GeoJSON-Ladefehler:", error);
    });
}
