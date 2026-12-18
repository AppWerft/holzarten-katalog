class MapPingLayer {
  constructor(map, latlng, interval = 3000, options = {}) {
    this.map = map;
    this.latlng = latlng;
    this.interval = interval;
    this.timer = null;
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
    this.layer.ping([...this.latlng].reverse(), "origin");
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
    this.latlng = latlng;
    if (this.timer !== null) {
      this.ping();
    }
  }
}
