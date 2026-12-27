import * as turf from "../../vendor/turf.bundle.js";

export default function getNachbargemeinden(latlng) {
  if (!this.geojson?.features?.length || !latlng) {
    return [];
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
 console.timer("100km filter");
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

  console.log(
    "Gemeinden gesamt:",
    this.geojson.features.length,
    "Kandidaten:",
    kandidaten.length,
  );

  // Gemeinde bestimmen, in der der Fundort liegt
  const gemeinden = kandidaten.filter((feature) =>
    turf.booleanPointInPolygon(point, feature),
  );

  if (!gemeinden.length) {
    console.warn("Keine Gemeinde am Fundort gefunden:", latlng);
    return [];
  }
  console.timeEnd("100km filter");
  // Unmittelbar angrenzende Gemeinden ermitteln
  console.time("Nachbarschaftsprüfung");

  const nachbarn = kandidaten.filter((kandidat) => {
    if (gemeinden.includes(kandidat)) {
      return false;
    }

    const angrenzend = gemeinden.some((gemeinde) =>
      turf.booleanTouches(gemeinde, kandidat),
    );

    if (angrenzend) {
      console.log("Nachbar:", {
        name: kandidat.properties.GEN,
        ags: kandidat.properties.AGS,
      });
    }

    return angrenzend;
  });

  console.timeEnd("Nachbarschaftsprüfung");

  console.log("Gefundene Nachbargemeinden:", nachbarn.length);

  return nachbarn;
}
