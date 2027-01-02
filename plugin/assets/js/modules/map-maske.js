import * as L from "../../es6/leaflet.js";
import gemeindeRepository from "./gemeinderepository.js";

class MapMaske {
  constructor(
    map,
    pingLayer,
    latlng,
    geojsonendpunkt,
    onGemeindenChanged = null, 
  ) {
    this.map = map;
    this.pingLayer = pingLayer;
   

    this.latlng = this.normalizeLatLng(latlng);
    this.basisGemeinden = [];
    this.nachbarFeatures = [];
    this.ausgewaehlteNachbarn = new Map();

    this.maskFeatures = [];
    this.maskLayer = null;

    this.visible = true;
    this.maskenfarbe = "#ffffff";
    this.onGemeindenChanged = onGemeindenChanged;
    this.ready = this.init(geojsonendpunkt);
    
  }

  // --------------------------------------------------
  // Initialisierung
  // --------------------------------------------------

  async init(endpunkt) {
    await gemeindeRepository.init(endpunkt);
   // console.log(gemeindeRepository.getAlleReisegebiete()) ;
    this.restoreSelection();
    this.render();
    // this.onGemeindenChanged?.();
  }
  restoreSelection() {
    const field = document.getElementById("_hk_origin_ags");
    if (!field?.value) return;
    let savedAGS;
    try {
      savedAGS = JSON.parse(field.value);
    } catch (error) {
      console.warn("Ungültige AGS-Liste:", error);
      return;
    }
    if (!Array.isArray(savedAGS)) return;
    // Zentralgemeinden anhand der Koordinaten ermitteln
    this.basisGemeinden = this.getAGByPosition();

    const zentraleAGS = new Set(
      this.basisGemeinden.map((feature) => String(feature.properties.AGS)),
    );

    this.ausgewaehlteNachbarn.clear();
    // Gespeicherte Nachbargemeinden wiederherstellen
    for (const ags of savedAGS) {
      const id = String(ags);
      if (zentraleAGS.has(id)) continue;
      const feature = gemeindeRepository.featuresByAGS.get(id);
      if (feature) {
        this.ausgewaehlteNachbarn.set(id, feature);
      }
    }

    this.maskFeatures = this.getMaskFeatures();
  }
  normalizeLatLng(latlng) {
    if (!latlng) return null;

    return {
      lat: Number(Array.isArray(latlng) ? latlng[0] : latlng.lat),
      lng: Number(Array.isArray(latlng) ? latlng[1] : latlng.lng),
    };
  }

  // --------------------------------------------------
  // Gemeindeermittlung
  // --------------------------------------------------

  getNachbargemeinden(latlng = this.latlng) {
    const position = this.normalizeLatLng(latlng);

    if (
      !position ||
      !Number.isFinite(position.lat) ||
      !Number.isFinite(position.lng)
    ) {
      return {
        zentralgemeinden: [],
        nachbarn: [],
      };
    }

    const result = gemeindeRepository.getNachbargemeinden(position);

    this.basisGemeinden = result.zentralgemeinden;
    this.nachbarFeatures = result.nachbarn;

    return result;
  }

  getAGByPosition(latlng = this.latlng) {
    return gemeindeRepository.getAGByPosition(this.normalizeLatLng(latlng));
  }

  // --------------------------------------------------
  // Sichtbarkeit
  // --------------------------------------------------

  hide() {
    this.visible = false;
    this.maskLayer?.remove();
    this.maskLayer = null;
  }

  show() {
    this.visible = true;
    this.render();
  }

  updatePingPosition(latlng) {
    
    console.log('updatePingPosition::',this.pingLayer)
    const position = this.normalizeLatLng(latlng);

    if (
      !position ||
      !Number.isFinite(position.lat) ||
      !Number.isFinite(position.lng)
    ) {
      return;
    }

    // 1. Interne Position aktualisieren
    this.latlng = position;

    // 2. PingLayer verschieben
    this.pingLayer?.setPosition(position);

    // 3. Hidden-Felder aktualisieren
    const latInput = document.querySelector('[name="hk_fundort_lat"]');
    const lngInput = document.querySelector('[name="hk_fundort_lng"]');

    if (latInput) latInput.value = position.lat;
    if (lngInput) lngInput.value = position.lng;
  }

  setPosition(latlng) {
    this.latlng = this.normalizeLatLng(latlng);
    this.visible = true;

    this.render();
  }

  setFundort(latlng) {
    const position = this.normalizeLatLng(latlng);

    if (!position) return;

    const changed =
      !this.latlng ||
      this.latlng.lat !== position.lat ||
      this.latlng.lng !== position.lng;

    this.latlng = position;

    if (!changed) return;

    this.basisGemeinden = [];
    this.nachbarFeatures = [];
    this.ausgewaehlteNachbarn.clear();
    this.maskFeatures = [];
  }

  // --------------------------------------------------
  // Maskenauswahl
  // --------------------------------------------------

  getMaskFeatures() {
    return [...this.basisGemeinden, ...this.ausgewaehlteNachbarn.values()];
  }
  getSelectedAGS() {
    return this.getMaskFeatures().map((feature) =>
      String(feature.properties.AGS),
    );
  }
  setNachbarAuswahl(feature, selected) {
    const ags = String(feature.properties.AGS);

    if (selected) {
      this.ausgewaehlteNachbarn.set(ags, feature);
    } else {
      this.ausgewaehlteNachbarn.delete(ags);
    }

    this.maskFeatures = this.getMaskFeatures();
    const field = document.getElementById("_hk_origin_ags");

    if (field) {
      field.value = JSON.stringify(this.getSelectedAGS());
    }
    this.renderMask(this.maskFeatures);

    // Waldflächen entsprechend der neuen Gemeindeauswahl laden
    this.onGemeindenChanged?.();
  }

  // --------------------------------------------------
  // Maskengeometrie erzeugen
  // --------------------------------------------------

  createMask(geojson) {
    const outerRing = [
      [-180, -90],
      [180, -90],
      [180, 90],
      [-180, 90],
      [-180, -90],
    ];

    const holes = [];
    const bounds = L.latLngBounds([]);

    const features =
      geojson.type === "FeatureCollection" ? geojson.features : [geojson];

    features.forEach(({ geometry }) => {
      if (!geometry) return;

      if (geometry.type === "Polygon") {
        holes.push(...geometry.coordinates);

        geometry.coordinates.forEach((ring) => {
          ring.forEach(([lng, lat]) => {
            bounds.extend([lat, lng]);
          });
        });
      } else if (geometry.type === "MultiPolygon") {
        geometry.coordinates.forEach((polygon) => {
          holes.push(...polygon);

          polygon.forEach((ring) => {
            ring.forEach(([lng, lat]) => {
              bounds.extend([lat, lng]);
            });
          });
        });
      }
    });

    this.dataBounds = bounds;

    if (!bounds.isValid()) {
      throw new Error("Keine gültigen Gemeindegeometrien");
    }

    const sw = bounds.getSouthWest();
    const ne = bounds.getNorthEast();

    const width = L.CRS.EPSG3857.distance(
      L.latLng(sw.lat, sw.lng),
      L.latLng(sw.lat, ne.lng),
    );

    const height = L.CRS.EPSG3857.distance(
      L.latLng(sw.lat, sw.lng),
      L.latLng(ne.lat, sw.lng),
    );

    const ratio = height > 0 ? width / height : 1;

    return {
      type: "Feature",
      properties: { ratio },
      geometry: {
        type: "Polygon",
        coordinates: [outerRing, ...holes],
      },
    };
  }

  // --------------------------------------------------
  // Einstellungen
  // --------------------------------------------------

  setMaskenfarbe(farbe) {
    this.maskenfarbe = farbe;

    if (this.maskLayer) {
      this.maskLayer.setStyle({
        color: farbe,
        fillColor: farbe,
      });
    }
  }

  // --------------------------------------------------
  // Rendering
  // --------------------------------------------------

  render() {
    if (!this.visible || !gemeindeRepository.loaded || !this.latlng) {
      return;
    }

    this.basisGemeinden = this.getAGByPosition();

    if (!this.basisGemeinden.length) {
      console.warn("Keine Gemeinde gefunden:", this.latlng);
      this.maskLayer?.remove();
      this.maskLayer = null;
      return;
    }

    this.maskFeatures = this.getMaskFeatures();

    this.renderMask(this.maskFeatures);
  }

  renderMask(polygons) {
    if (!polygons?.length) return;

    const polygonCollection = {
      type: "FeatureCollection",
      features: polygons,
    };

    const mask = this.createMask(polygonCollection);
    const bounds = this.dataBounds;

    const ratio = mask.properties.ratio;

    if (!Number.isFinite(ratio) || ratio <= 0) {
      console.error("Ungültiges Seitenverhältnis:", ratio);
      return;
    }

    // Alte Maske entfernen
    this.maskLayer?.remove();

    // Neue Maske zeichnen
    this.maskLayer = L.geoJSON(mask, {
      style: {
        color: this.maskenfarbe,
        weight: 0,
        fillColor: this.maskenfarbe,
        fillOpacity: 1,
      },
    }).addTo(this.map);

    // Kartenhöhe anpassen
    const container = this.map.getContainer();
    const width = container.clientWidth;

    if (!width) {
      console.warn("Kartencontainer hat noch keine Breite");
      return;
    }

    const minHeight = 350;
    const maxHeight = 900;

    const height = Math.max(minHeight, Math.min(width / ratio, maxHeight));

    container.style.height = `${height}px`;

    // Leaflet aktualisieren
    this.map.invalidateSize({ pan: false });

    const sw = bounds.getSouthWest();
    const ne = bounds.getNorthEast();

    this.map.fitBounds(
      [
        [sw.lat, sw.lng],
        [ne.lat, ne.lng],
      ],
      {
        padding: [0, 0],
        maxZoom: 18,
      },
    );

    container.style.visibility = "visible";
  }
}

export default MapMaske;
