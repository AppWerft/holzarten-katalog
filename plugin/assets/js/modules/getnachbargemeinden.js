import * as turf from "../../vendor/turf.bundle.js";

export default function getNachbargemeinden(latlng) {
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
  const lngDelta =
    100 / (111.32 * Math.cos((latlng.lat * Math.PI) / 180));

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
      const overlap = turf.lineOverlap(gemeinde, kandidat,{tolerance: 0.005});

      return overlap.features.length > 0;
    });
  });

  return {
    zentralgemeinden,
    nachbarn,
  };
}