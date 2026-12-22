import * as L from "../vendor/leaflet/leaflet.esm.js";

class MapSearchResults {
  constructor(map) {
    this.map = map;
    this.layer = null;
  }

  show(features) {
    console.log('MapSearchResults::show')
    if (!features?.length) return;
    this.clear();
    this.layer = L.geoJSON(
      {
        type: "FeatureCollection",
        features,
      },
      {
        pointToLayer: (feature, latlng) =>
          L.circleMarker(latlng, {
            radius: 7,
            color: "#fff",
            weight: 2,
            fillColor: "#3388ff",
            fillOpacity: 0.9,
          }),
      }
    ).addTo(this.map);

    const bounds = this.layer.getBounds();

    if (bounds.isValid()) {
      this.map.fitBounds(bounds, {
        padding: [30, 30],
        maxZoom: 14,
      });
    }
  }

  clear() {
    console.log('MapSearchResults::clear');
    this.layer?.remove();
    this.layer = null;
  }
}
export default MapSearchResults;