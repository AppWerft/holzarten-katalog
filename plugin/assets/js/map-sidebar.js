export class MapSidebar {
  constructor(options = {}) {
    this.L = options.L;
    this.map = options.map;
    this.mapPingLayer = options.mapPingLayer;
    this.latField = options.latField;
    this.lngField = options.lngField;
    this.zoomField = options.zoomField;
    this.mapContainer = options.mapContainer;
  }

  render() {
    // Sidebar-Inhalt erzeugen
  }
}