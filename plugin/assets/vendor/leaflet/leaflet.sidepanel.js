
import * as L from "./leaflet.esm.js";

export class SidePanel extends L.Control {
    constructor(element, options) {
        if (options ||= {}, Object.keys(options).forEach((key) => {
            options[key] === undefined && delete options[key];
        }), options.position) {
            let message = "Leaflet.SidePanel: You cannot set the `position` option. It is controlled by the `panelPosition` option.";
            options.panelPosition ? console.warn(message) : console.error(message);
        }

        options.panelPosition &&
            !["left", "right"].includes(options.panelPosition) &&
            (console.error('Leaflet.SidePanel: The `panelPosition` option must be either "left" or "right".'),
            options.panelPosition = "left");

        options.tabsPosition &&
            !["top", "bottom", "left", "right"].includes(options.tabsPosition) &&
            (console.error('Leaflet.SidePanel: The `tabsPosition` option must be either "top", "bottom", "left", or "right".'),
            options.tabsPosition = "top");

        super(options);

        this.options = {
            panelPosition: "left",
            hasTabs: true,
            tabsPosition: "top",
            darkMode: false,
            pushControls: false,
            defaultTab: 1,
            size: "400px",
            onTabClick: () => {},
            onToggle: () => {},
            ...options
        };

        this._panel = L.DomUtil.get(element);
        this._panel.style.setProperty("--panel-width", this.options.size);

        L.setOptions(this, options);
    }

    addTo(map) {
        this._map = map;

        L.DomUtil.addClass(
            this._panel,
            "sidepanel-" + this.options.panelPosition
        );

        if (this.options.darkMode) {
            L.DomUtil.addClass(this._panel, "sidepanel-dark");
        }

        L.DomEvent.disableScrollPropagation(this._panel);
        L.DomEvent.disableClickPropagation(this._panel);

        if (this.options.pushControls) {
            let container = this._map.getContainer()
                .querySelector(".leaflet-control-container");

            L.DomUtil.addClass(
                container,
                "leaflet-animate-control-container"
            );

            container.style.setProperty(
                "--panel-width-" + this.options.panelPosition,
                this.options.size
            );
        }

        if (this.options.hasTabs) {
            this._initTabs(this.options.tabsPosition);
        } else {
            this._initContent();
        }

        return this;
    }

    _initContent() {
        this._toggleButton();
    }

    _initTabs(position) {
        L.DomUtil.addClass(this._panel, "tabs-" + position);

        let tabs = this._panel.querySelectorAll("a.sidebar-tab-link");
        let contents = this._panel.querySelectorAll(".sidepanel-tab-content");

        tabs.forEach((tab, index) => {
            let active = false;
            let content;

            if (
                typeof this.options.defaultTab === "number" &&
                this.options.defaultTab - 1 === index
            ) {
                active = true;
                content = contents[index];
            }

            if (
                typeof this.options.defaultTab === "string" &&
                this.options.defaultTab === tab.dataset.tabLink
            ) {
                active = true;
                content = this._panel.querySelector(
                    `.sidepanel-tab-content[data-tab-content="${this.options.defaultTab}"]`
                );
            }

            if (active) {
                L.DomUtil.addClass(tab, "active");
                L.DomUtil.addClass(content, "active");
            }

            L.DomEvent.on(tab, "click", (event) => {
                L.DomEvent.preventDefault(event);

                tabs.forEach((item) =>
                    L.DomUtil.removeClass(item, "active")
                );

                L.DomUtil.addClass(tab, "active");

                contents.forEach((item) => {
                    tab.dataset.tabLink === item.dataset.tabContent
                        ? L.DomUtil.addClass(item, "active")
                        : L.DomUtil.removeClass(item, "active");
                });

                this.options.onTabClick(tab);
            }, tab);
        });

        this._toggleButton();
    }

    toggle() {
        let open = true;
        let isOpened = L.DomUtil.hasClass(this._panel, "opened");
        let isClosed = L.DomUtil.hasClass(this._panel, "closed");

        if (!isOpened && !isClosed) {
            L.DomUtil.addClass(this._panel, "opened");
        } else if (!isOpened && isClosed) {
            L.DomUtil.addClass(this._panel, "opened");
            L.DomUtil.removeClass(this._panel, "closed");
        } else if (isOpened && !isClosed) {
            open = false;
            L.DomUtil.removeClass(this._panel, "opened");
            L.DomUtil.addClass(this._panel, "closed");
        }

        if (this.options.pushControls) {
            if (this._map) {
                let container = this._map.getContainer()
                    .querySelector(".leaflet-control-container");

                if (open) {
                    L.DomUtil.removeClass(
                        container,
                        this.options.panelPosition + "-closed"
                    );
                    L.DomUtil.addClass(
                        container,
                        this.options.panelPosition + "-opened"
                    );
                } else {
                    L.DomUtil.removeClass(
                        container,
                        this.options.panelPosition + "-opened"
                    );
                    L.DomUtil.addClass(
                        container,
                        this.options.panelPosition + "-closed"
                    );
                }
            } else {
                console.error("Leaflet.SidePanel: You must add the SidePanel to the map before setting the `pushControls` option.");
            }
        }

        this.options.onToggle(open);
    }

    isOpened() {
        return L.DomUtil.hasClass(this._panel, "opened");
    }

    open() {
        this.isOpened() || this.toggle();
    }

    close() {
        this.isOpened() && this.toggle();
    }

    _toggleButton() {
        let container = this._panel.querySelector(
            ".sidepanel-toggle-container"
        );

        let button = container.querySelector(
            ".sidepanel-toggle-button"
        );

        L.DomEvent.on(button, "click", (event) => {
            this.toggle(event);
        }, container);
    }
}

// Registrierung bei Leaflet
L.Control.SidePanel = SidePanel;

L.control.sidepanel = function (element, options) {
    return new SidePanel(element, options);
};

export default SidePanel;
