export default function getNachbargemeinden(latlng = this.latlng) {
    console.time("100km filter");
    if (!this.geojson?.features?.length || !latlng) {
      return [];
    }

    const point = turf.point([latlng.lng, latlng.lat]);

    // Vorauswahl: Gemeinden im Umkreis von 100 km
    const suchkreis = turf.circle(point, 100, {
      units: "kilometers",
      steps: 32,
    });

    const kandidaten = this.geojson.features.filter((feature) =>
      turf.booleanIntersects(feature, suchkreis),
    );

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