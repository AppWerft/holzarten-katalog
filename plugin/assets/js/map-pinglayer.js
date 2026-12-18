class MapPingLayer {
  constructor(map, latlng, interval = 3000, options = {}) {
    this.map = map;
    this.latlng = latlng;
    this.interval = interval;
    this.timer = null;
    this.color = options.color || "#5555ff";
    this.options = {
      duration: 1500,
      autostart: false,
      fps: 32,
      radiusRange: [5, 30],
      opacityRange: [0.8, 0],
      ...options,
    };
    this.layer = L.pingLayer(this.options).addTo(this.map);
    if (this.options.autostart) this.start();
  }

  ping() {
    this.layer.ping([...this.latlng].reverse(), "preview");

    const pings = this.layer.data();

    if (pings.length) {
      const ping = pings[pings.length - 1];

      ping.c
        .attr("fill", this.color)
        .attr("stroke", this.darkenColor(this.color, 0.75));
    }
  }

  start() {
    if (this.timer !== null) return;
    this.ping();
    console.log('started')
    this.timer = setInterval(() => {
      this.ping();
      console.log('intervalPing')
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
    this.latlng = latlng;
    if (this.timer !== null) {
      this.ping();
    }
  }
  setColor(color) {
    this.color = color;
    this.layer.data().forEach((ping) => {
      ping.c.attr("fill", color).attr("stroke", darkenColor(color, 0.75));
    });
  }
}

function darkenColor(hex, factor = 0.75) {
  hex = hex.replace("#", "").substring(0, 6);
  const r = parseInt(hex.substring(0, 2), 16),
    g = parseInt(hex.substring(2, 4), 16),
    b = parseInt(hex.substring(4, 6), 16),
    toHex = value =>
      Math.round(value * factor)
        .toString(16)
        .padStart(2, "0");

  return "#" + toHex(r) + toHex(g) + toHex(b);
}
