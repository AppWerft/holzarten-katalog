export function registerSidebar(L) {
  L.Control.Sidebar = L.Control.extend({
    includes: L.Evented.prototype,

    options: {
      closeButton: true,
      position: "left",
      autoPan: true,
    },

    initialize: function (placeholder, options) {
      L.setOptions(this, options);

      // Content-Element suchen
      const content = (this._contentContainer = L.DomUtil.get(placeholder));

      if (!content) {
        throw new Error(
          `Leaflet Sidebar: Element "${placeholder}" wurde nicht gefunden.`,
        );
      }

      // Sidebar-Container erzeugen
      const container = (this._container = L.DomUtil.create(
        "div",
        `leaflet-sidebar ${this.options.position}`,
      ));

      // Content verschieben
      L.DomUtil.addClass(content, "leaflet-control");
      container.appendChild(content);

      // Schließen-Button
      if (this.options.closeButton) {
        const close = (this._closeButton = L.DomUtil.create(
          "a",
          "close",
          container,
        ));

        close.href = "#";
        close.innerHTML = "&times;";
      }
    },

    onAdd: function (map) {
      const container = this._container;
      const content = this._contentContainer;

      this._map = map;

      if (this.options.closeButton) {
        L.DomEvent.on(this._closeButton, "click", this.hide, this);
      }

      L.DomEvent.on(
        container,
        "transitionend",
        this._handleTransitionEvent,
        this,
      ).on(container, "webkitTransitionEnd", this._handleTransitionEvent, this);

      // Interaktionen in der Sidebar nicht an die Karte weitergeben
      const stop = L.DomEvent.stopPropagation;
      const fakeStop = L.DomEvent._fakeStop || stop;

      L.DomEvent.on(content, "contextmenu", stop)
        .on(content, "click", fakeStop)
        .on(content, "mousedown", stop)
        .on(content, "touchstart", stop)
        .on(content, "dblclick", fakeStop)
        .on(content, "mousewheel", stop)
        .on(content, "wheel", stop)
        .on(content, "scroll", stop)
        .on(content, "MozMousePixelScroll", stop);

      return container;
    },

    onRemove: function (map) {
      this.hide();

      const container = this._container;
      const content = this._contentContainer;

      const stop = L.DomEvent.stopPropagation;
      const fakeStop = L.DomEvent._fakeStop || stop;

      L.DomEvent.off(content, "contextmenu", stop)
        .off(content, "click", fakeStop)
        .off(content, "mousedown", stop)
        .off(content, "touchstart", stop)
        .off(content, "dblclick", fakeStop)
        .off(content, "mousewheel", stop)
        .off(content, "wheel", stop)
        .off(content, "scroll", stop)
        .off(content, "MozMousePixelScroll", stop);

      L.DomEvent.off(
        container,
        "transitionend",
        this._handleTransitionEvent,
        this,
      ).off(
        container,
        "webkitTransitionEnd",
        this._handleTransitionEvent,
        this,
      );

      if (this._closeButton) {
        L.DomEvent.off(this._closeButton, "click", this.hide, this);
      }

      this._map = null;
    },

    isVisible: function () {
      return L.DomUtil.hasClass(this._container, "visible");
    },

    show: function () {
      if (!this.isVisible()) {
        L.DomUtil.addClass(this._container, "visible");

        if (this.options.autoPan && this._map) {
          this._map.panBy([-this.getOffset() / 2, 0], {
            duration: 0.5,
          });
        }

        this.fire("show");
      }

      return this;
    },

    hide: function (e) {
      if (this.isVisible()) {
        L.DomUtil.removeClass(this._container, "visible");

        if (this.options.autoPan && this._map) {
          this._map.panBy([this.getOffset() / 2, 0], {
            duration: 0.5,
          });
        }

        this.fire("hide");
      }

      if (e) {
        L.DomEvent.stopPropagation(e);
        L.DomEvent.preventDefault(e);
      }

      return this;
    },

    toggle: function () {
      return this.isVisible() ? this.hide() : this.show();
    },

    getContainer: function () {
      return this._contentContainer;
    },

    getCloseButton: function () {
      return this._closeButton;
    },

    setContent: function (content) {
      const container = this.getContainer();

      if (typeof content === "string") {
        container.innerHTML = content;
      } else {
        while (container.firstChild) {
          container.removeChild(container.firstChild);
        }

        if (content) {
          container.appendChild(content);
        }
      }

      return this;
    },
    getPosition: function () {
      return "topright";
    },
    getOffset: function () {
      return this.options.position === "right"
        ? -this._container.offsetWidth
        : this._container.offsetWidth;
    },

    _handleTransitionEvent: function (e) {
      if (e.propertyName === "left" || e.propertyName === "right") {
        this.fire(this.isVisible() ? "shown" : "hidden");
      }
    },
  });

  L.control.sidebar = function (placeholder, options) {
    return new L.Control.Sidebar(placeholder, options);
  };
}
