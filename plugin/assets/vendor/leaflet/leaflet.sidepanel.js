import * as e from "leaflet";
// src/leaflet-sidepanel.ts
var t = class extends e.Control {
	constructor(t, n) {
		if (n ||= {}, Object.keys(n).forEach((e) => {
			n[e] === void 0 && delete n[e];
		}), n.position) {
			let e = "Leaflet.SidePanel: You cannot set the position option. It is controlled by the panelPosition option.";
			n.panelPosition ? console.warn(e) : console.error(e);
		}
		n.panelPosition && !["left", "right"].includes(n.panelPosition) && (console.error("Leaflet.SidePanel: The panelPosition option must be either \"left\" or \"right\"."), n.panelPosition = "left"), n.tabsPosition && ![
			"top",
			"bottom",
			"left",
			"right"
		].includes(n.tabsPosition) && (console.error("Leaflet.SidePanel: The tabsPosition option must be either \"top\", \"bottom\", \"left\", or \"right\"."), n.tabsPosition = "top"), super(n), this.options = {
			panelPosition: "left",
			hasTabs: !0,
			tabsPosition: "top",
			darkMode: !1,
			pushControls: !1,
			defaultTab: 1,
			size: "400px",
			onTabClick: () => {},
			onToggle: () => {},
			...n
		}, this._panel = e.DomUtil.get(t), this._panel.style.setProperty("--panel-width", this.options.size), e.setOptions(this, n);
	}
	addTo(t) {
		if (this._map = t, e.DomUtil.addClass(this._panel, "sidepanel-" + this.options.panelPosition), this.options.darkMode && e.DomUtil.addClass(this._panel, "sidepanel-dark"), e.DomEvent.disableScrollPropagation(this._panel), e.DomEvent.disableClickPropagation(this._panel), this.options.pushControls) {
			let t = this._map, n = (t instanceof e.Map ? t.getContainer() : t).querySelector(".leaflet-control-container");
			e.DomUtil.addClass(n, "leaflet-animate-control-container"), n.style.setProperty(--panel-width-${this.options.panelPosition}, this.options.size);
		}
		return this.options.hasTabs ? this._initTabs(this.options.tabsPosition) : this._initContent(), this;
	}
	_initContent() {
		this._toggleButton();
	}
	_initTabs(t) {
		e.DomUtil.addClass(this._panel, "tabs-" + t);
		let n = this._panel.querySelectorAll("a.sidebar-tab-link"), r = this._panel.querySelectorAll(".sidepanel-tab-content");
		n.forEach((t, i) => {
			let a = !1, o;
			typeof this.options.defaultTab == "number" && this.options.defaultTab - 1 === i && (a = !0, o = r[i]), typeof this.options.defaultTab == "string" && this.options.defaultTab === t.dataset.tabLink && (a = !0, o = this._panel.querySelector(.sidepanel-tab-content[data-tab-content="${this.options.defaultTab}"])), a && (e.DomUtil.addClass(t, "active"), e.DomUtil.addClass(o, "active")), e.DomEvent.on(t, "click", (i) => {
				e.DomEvent.preventDefault(i), n.forEach((t) => e.DomUtil.removeClass(t, "active")), e.DomUtil.addClass(t, "active"), r.forEach((n) => {
					t.dataset.tabLink === n.dataset.tabContent ? e.DomUtil.addClass(n, "active") : e.DomUtil.removeClass(n, "active");
				}), this.options.onTabClick(t);
			}, t);
		}), this._toggleButton();
	}
	toggle(t) {
		let n = !0, r = e.DomUtil.hasClass(this._panel, "opened"), i = e.DomUtil.hasClass(this._panel, "closed");
		if (!r && !i ? e.DomUtil.addClass(this._panel, "opened") : !r && i ? (e.DomUtil.addClass(this._panel, "opened"), e.DomUtil.removeClass(this._panel, "closed")) : r && !i && (n = !1, e.DomUtil.removeClass(this._panel, "opened"), e.DomUtil.addClass(this._panel, "closed")), this.options.pushControls) {
			let t = this._map;
			if (t) {
				let r = (t instanceof e.Map ? t.getContainer() : t).querySelector(".leaflet-control-container");
				n ? (e.DomUtil.removeClass(r, this.options.panelPosition + "-closed"), e.DomUtil.addClass(r, this.options.panelPosition + "-opened")) : (e.DomUtil.removeClass(r, this.options.panelPosition + "-opened"), e.DomUtil.addClass(r, this.options.panelPosition + "-closed"));
			} else console.error("Leaflet.SidePanel: You must add the SidePanel to the map before setting the pushControls option.");
		}
		this.options.onToggle(n);
	}
	isOpened() {
		return e.DomUtil.hasClass(this._panel, "opened");
	}
	open() {
		this.isOpened() || this.toggle();
	}
	close() {
		this.isOpened() && this.toggle();
	}
	_toggleButton() {
		let t = this._panel.querySelector(".sidepanel-toggle-container"), n = t.querySelector(".sidepanel-toggle-button");
		e.DomEvent.on(n, "click", (e) => {
			this.toggle(e);
		}, t);
	}
};
e.Control.SidePanel = t, e.control.sidepanel = function(e, n) {
	return new t(e, n);
};

export { t as SidePanel };

export function registerSidePanel(L) {
    L.Control.SidePanel = t;

    L.control.sidepanel = function (element, options) {
        return new t(element, options);
    };
}