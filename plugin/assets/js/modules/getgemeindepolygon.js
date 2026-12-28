import * as turf from "../../vendor/turf.bundle.js";

export default function getGemeindePolygon(latlng,km=1){
  console.log(latlng)
const point = turf.point([latlng].reverse());
console.log(point)
    const kreis = turf.circle(point, 1, {
      units: "kilometers",
      steps: 32,
    });
    
    // Bounding-Box des Suchkreises
    const kreisBounds = turf.bbox(kreis);
    
    // --------------------------------------------------
    // Räumliche Vorauswahl über Bounding-Boxen
    // --------------------------------------------------

    const kandidaten = features.filter((feature) => {
      const [minLng, minLat, maxLng, maxLat] = feature._bounds;

      return (
        maxLng >= kreisBounds[0] &&
        minLng <= kreisBounds[2] &&
        maxLat >= kreisBounds[1] &&
        minLat <= kreisBounds[3]
      );
    });

    // --------------------------------------------------
    // Exakte geometrische Prüfung
    // --------------------------------------------------

    const polygons = kandidaten.filter(
      (feature) =>
        turf.booleanPointInPolygon(point, feature) ||
        turf.booleanIntersects(feature, kreis),
    );

    if (!polygons.length) {
      console.warn("Kein Polygon gefunden für:", this.latlng);
      this.maskLayer?.remove();
      this.maskLayer = null;

      return;
    }
    return polygons
  }