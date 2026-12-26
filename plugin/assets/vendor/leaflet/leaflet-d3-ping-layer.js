/**
 * PingLayer extracted from @asymmetrik/leaflet-d3 4.4.0.
 * ES module wrapper for WordPress setups that load Leaflet and D3 as globals.
 *
 * Dependencies must be loaded before this module:
 *   - Leaflet (globalThis.L)
 *   - D3 v5 (globalThis.d3)
 */
import * as L from "./leaflet.esm.js";
import * as d3 from "../d3/d3v5.js";
console.log("PingLayer Initialisierung:", {
    L: globalThis.L,
    d3: globalThis.d3,
    scripts: [...document.scripts].map(s => s.src).filter(Boolean)
});
//const L = globalThis.L;
//const d3 = globalThis.d3;

if (!L) {
  throw new Error('PingLayer: Leaflet (globalThis.L) muss vor dem Modul geladen sein.');
}

if (!d3) {
  throw new Error('PingLayer: D3 (globalThis.d3) muss vor dem Modul geladen sein.');
}

const PingLayer = L.SVG.extend({
  includes: L.Evented || L.Mixin.Events,

  options: {
    duration: 800,
    fps: 32,
    opacityRange: [1, 0],
    radiusRange: [3, 15]
  },

  initialize(options) {
    L.setOptions(this, options);

    this._fn = {
      lng: d => d[0],
      lat: d => d[1],
      radiusScaleFactor: () => 1
    };

    this._scale = {
      radius: d3.scalePow().exponent(0.35),
      opacity: d3.scaleLinear()
    };

    this._lastUpdate = Date.now();
    this._fps = 0;

    this._scale.radius
      .domain([0, this.options.duration])
      .range(this.options.radiusRange)
      .clamp(true);

    this._scale.opacity
      .domain([0, this.options.duration])
      .range(this.options.opacityRange)
      .clamp(true);
  },

  onAdd(map) {
    L.SVG.prototype.onAdd.call(this);
    this._map = map;
    this._running = false;
    map.on({ move: this._updateContainer }, this);
  },

  onRemove(map) {
    L.SVG.prototype.onRemove.call(this);
    this._destroyContainer();
    map.off({ move: this._updateContainer }, this);
    this._map = null;
    this._data = null;
  },

  _initContainer() {
    L.SVG.prototype._initContainer.call(this);
    this._d3Container = d3.select(this._container).select('g');
  },

  _updateContainer() {
    this._updatePings(true);
  },

  _destroyContainer() {
    // Leaflet owns the SVG container; nothing additional to destroy here.
  },

  _getCircleCoords(geo) {
    const point = this._map.latLngToLayerPoint(geo);
    return { x: point.x, y: point.y };
  },

  _addPing(data, cssClass) {
    if (this._data == null) this._data = [];

    const geo = [this._fn.lat(data), this._fn.lng(data)];
    const coords = this._getCircleCoords(geo);

    const circle = {
      data,
      geo,
      ts: Date.now(),
      nts: 0
    };

    circle.c = this._d3Container.append('circle')
      .attr('class', cssClass != null ? `ping ${cssClass}` : 'ping')
      .attr('cx', coords.x)
      .attr('cy', coords.y)
      .attr('r', this._fn.radiusScaleFactor.call(this, data) * this._scale.radius.range()[0]);

    this._data.push(circle);
  },

  _updatePings(immediate) {
    const nowTs = Date.now();
    if (this._data == null) this._data = [];

    let maxIndex = -1;

    for (let i = 0; i < this._data.length; i++) {
      const d = this._data[i];
      const age = nowTs - d.ts;

      if (this.options.duration < age) {
        d.c.remove();
        maxIndex = i;
      } else if (immediate || d.nts < nowTs) {
        const coords = this._getCircleCoords(d.geo);

        d.c.attr('cx', coords.x)
          .attr('cy', coords.y)
          .attr('r', this._fn.radiusScaleFactor.call(this, d.data) * this._scale.radius(age))
          .attr('fill-opacity', this._scale.opacity(age))
          .attr('stroke-opacity', this._scale.opacity(age));

        d.nts = Math.round(nowTs + 1000 / this.options.fps);
      }
    }

    if (maxIndex > -1) {
      this._data.splice(0, maxIndex + 1);
    }

    this._running = this._data.length > 0;

    if (this._running) {
      this._fps = 1000 / (nowTs - this._lastUpdate);
      this._lastUpdate = nowTs;
    }

    return !this._running;
  },

  _expirePings() {
    let maxIndex = -1;
    const nowTs = Date.now();

    for (let i = 0; i < this._data.length; i++) {
      const d = this._data[i];
      const age = nowTs - d.ts;

      if (this.options.duration < age) {
        d.c.remove();
        maxIndex = i;
      } else {
        break;
      }
    }

    if (maxIndex > -1) {
      this._data.splice(0, maxIndex + 1);
    }
  },

  duration(value) {
    if (!arguments.length) return this.options.duration;
    this.options.duration = value;
    return this;
  },

  fps(value) {
    if (!arguments.length) return this.options.fps;
    this.options.fps = value;
    return this;
  },

  lng(value) {
    if (!arguments.length) return this._fn.lng;
    this._fn.lng = value;
    return this;
  },

  lat(value) {
    if (!arguments.length) return this._fn.lat;
    this._fn.lat = value;
    return this;
  },

  radiusRange(value) {
    if (!arguments.length) return this.options.radiusRange;
    this.options.radiusRange = value;
    this._scale.radius.range(value);
    return this;
  },

  opacityRange(value) {
    if (!arguments.length) return this.options.opacityRange;
    this.options.opacityRange = value;
    this._scale.opacity.range(value);
    return this;
  },

  radiusScale(value) {
    if (!arguments.length) return this._scale.radius;
    this._scale.radius = value;
    return this;
  },

  opacityScale(value) {
    if (!arguments.length) return this._scale.opacity;
    this._scale.opacity = value;
    return this;
  },

  radiusScaleFactor(value) {
    if (!arguments.length) return this._fn.radiusScaleFactor;
    this._fn.radiusScaleFactor = value;
    return this;
  },

  ping(data, cssClass) {
    this._addPing(data, cssClass);
    this._expirePings();

    if (!this._running && this._data.length > 0) {
      this._running = true;
      this._lastUpdate = Date.now();
      const that = this;
      d3.timer(() => that._updatePings.call(that, false));
    }

    return this;
  },

  getActualFps() {
    return this._fps;
  },

  data() {
    return this._data;
  }
});

// Keep the familiar Leaflet API for existing callers.
L.PingLayer = PingLayer;
L.pingLayer = options => new PingLayer(options);

// Named and default exports for ES-module consumers.
export { PingLayer };
export const pingLayer = options => new PingLayer(options);
export default PingLayer;