import * as turf from "../../vendor/turf.bundle.js";

export default function getGemeindePolygon(features, latlng) {

  if (!features?.length || !latlng) return [];
  let point = null;
  if (Array.isArray(latlng)) point = turf.point([latlng].reverse());
  else point = turf.point([latlng.lng, latlng.lat]);

  // Räumliche Vorauswahl über Bounding-Boxen
  const kandidaten = features.filter((feature) => {
    const [minLng, minLat, maxLng, maxLat] =
      feature._bounds || turf.bbox(feature);

    return (
      latlng.lng >= minLng &&
      latlng.lng <= maxLng &&
      latlng.lat >= minLat &&
      latlng.lat <= maxLat
    );
  });

  // Tatsächliche Gemeinde bestimmen
  const polygons = kandidaten.filter((feature) =>
    turf.booleanPointInPolygon(point, feature)
  );

  if (!polygons.length) {
    console.warn("Keine Gemeinde gefunden:", latlng);

    this.maskLayer?.remove();
    this.maskLayer = null;

    return [];
  }

  return polygons;
}