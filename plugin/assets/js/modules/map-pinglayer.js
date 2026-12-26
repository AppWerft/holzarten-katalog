import { pingLayer } from "../../vendor/leaflet/leaflet-d3-ping-layer.js";

class MapPingLayer {
  constructor(map, latlng, interval = 3000, options = {}) {
    this.map = map;
    this.editable = !!options.editable;
    this.dragMarker = null;
    this.latlng = latlng;
    this.interval = interval;
    this.timer = null;
    this.pingcolor = options.pingcolor || options.color || "#5555ff";
    this.radius = options.size || 20;
    console.log("options: ", options);
    this.pingcolor = "#ff0000";
    console.log("this.pingcolor", this.pingcolor);
    const α =
      options.color?.length === 9
        ? parseInt(options.color.substring(7, 9), 16) / 255
        : 1;
    this.options = {
      duration: 1500,
      autostart: false,
      fps: 32,
      radiusRange: [5, this.radius],
      opacityRange: [α, 0],
      ...options,
      fillColor: this.pingcolor.substring(0, 7),
      strokeColor: darkenColor(this.pingcolor, 0.75),
      opacityRange: [α, 0],
    };
    this.layer = pingLayer(this.options).addTo(this.map);
    if (this.options.autostart) this.start();
  }

  enableDrag() {
    console.log("enableDrag aufgerufen", this.latlng);

    const color = this.pingcolor.substring(0, 7);

    this.dragMarker = L.circleMarker(this.latlng, {
      radius: 8,
      color: darkenColor(this.pingcolor, 0.75),
      fillColor: color,
      fillOpacity: 1,
      opacity: 1,
      weight: 2,
      interactive: true,
    }).addTo(this.map);

    this.dragMarker.on("mousedown", () => {
      this.map.dragging.disable();
    });

    this.dragMarker.on("mouseup", () => {
      this.map.dragging.enable();
    });
  }

  ping() {
    this.layer.ping([...this.latlng].reverse(), "preview");
    const pings = this.layer.data();
    const ping = pings[pings.length - 1];
    

    console.log("Ping options:", this.layer.options);
    console.log("SVG fill attribute:", ping.c.attr("fill"));
    console.log("SVG fill style:", ping.c.style("fill"));
    console.log("SVG stroke attribute:", ping.c.attr("stroke"));
    console.log(
      "Computed fill:",
      ping.c.node() ? getComputedStyle(ping.c.node()).fill : "kein SVG-Element",
    );
    ping.c
      .style("fill", this.pingcolor.substring(0, 7))
      .style("stroke", darkenColor(this.pingcolor, 0.75))
      .style("pointer-events", "all")
      .style("cursor", this.editable ? "move" : "default")
      .on("click", () => {
        if (that.editable) that.enableDrag();
      });
  }

  start() {
    if (this.timer !== null) return;
    this.ping();
    this.timer = setInterval(() => {
      this.ping();
    }, this.interval);
  }

  stop() {
    if (this.timer !== null) {
      clearInterval(this.timer);
      this.timer = null;
    }
  }

  setInterval(interval) {
    this.interval = interval;
    if (this.timer !== null) {
      this.stop();
      this.start();
    }
  }
  setPosition(latlng) {
    if (Array.isArray(latlng)) this.latlng = latlng;
    else if (typeof latlng == "object") this.latlng = [latlng.lat, latlng.lng];
    if (this.timer !== null) {
      this.ping();
    }
    this.start();
  }
  setColor(color) {
    this.pingcolor = color;

    const α =
      color.length === 9 ? parseInt(color.substring(7, 9), 16) / 255 : 1;

    this.options.fillColor = color.substring(0, 7);
    this.options.strokeColor = darkenColor(color, 0.75);
    this.options.opacityRange = [α, 0];

    this.layer.options.fillColor = this.options.fillColor;
    this.layer.options.strokeColor = this.options.strokeColor;
    this.layer.opacityRange([α, 0]);

    this.layer.data()?.forEach((ping) => {
      ping.c
        .attr("fill", this.options.fillColor)
        .attr("stroke", this.options.strokeColor);
    });
  }
}

function darkenColor(hex, factor = 0.75) {
  hex = hex.replace("#", "").substring(0, 6);
  const r = parseInt(hex.substring(0, 2), 16),
    g = parseInt(hex.substring(2, 4), 16),
    b = parseInt(hex.substring(4, 6), 16),
    toHex = (value) =>
      Math.round(value * factor)
        .toString(16)
        .padStart(2, "0");

  return "#" + toHex(r) + toHex(g) + toHex(b);
}

export default MapPingLayer;
