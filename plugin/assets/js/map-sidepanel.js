import * as L from "../es6/leaflet.js";
import OverpassAPI from "./modules/overpass-api.js";
import tileLayerProvider from "../vendor/leaflet/leaflet-providers.js";

export class MapSidePanel {
  constructor(mapMaske, options = {}) {
    Object.assign(this, options);
    this.searchTimer = null;
    this.searchController = null;
    this.searchInput = null;
    this.searchResults = null;
    this.clearButton = null;
    this.mapMaske = mapMaske;
    this.waldLayer = null;
    this.overpassapi = new OverpassAPI();
  }

  render() {
    const { mapContainer, hasPosition } = this;

    const sidepanel = document.createElement("div");

    sidepanel.id = "sidepanel";
    sidepanel.className = "sidepanel sidepanel-right closed";

    sidepanel.innerHTML = `
      <div class="sidepanel-inner-wrapper">
        <div class="sidepanel-content-wrapper">
       
          <div class="sidepanel-content">
           <h3>Fundortsuche</h3>
          </div>
        </div>
      </div>

      <div class="sidepanel-toggle-container">
        <button
          class="sidepanel-toggle-button"
          type="button"
          aria-label="Seitenleiste öffnen oder schließen">
        </button>
      </div>
      
    `;

    mapContainer.appendChild(sidepanel);

    this.renderSearch(
      sidepanel.querySelector(".sidepanel-content"),
      hasPosition,
    );

    return sidepanel;
  }

  renderSearch(container, hasPosition) {
    const searchContainer = document.createElement("div");
    searchContainer.className = "hk-origin-search-control";
    container.appendChild(searchContainer);

    // Sucheingabe
    this.searchInput = document.createElement("input");
    this.searchInput.type = "search";
    this.searchInput.id = "hk-origin-search-input";
    this.searchInput.placeholder = "Ort oder Adresse suchen …";
    this.searchInput.autocomplete = "off";
    searchContainer.appendChild(this.searchInput);

    // Suchergebnisse
    this.searchResults = document.createElement("div");
    this.searchResults.id = "hk-origin-search-results";
    searchContainer.appendChild(this.searchResults);
    // --------------------------------------------------
    // Minikarte für Nachbargemeinden
    // --------------------------------------------------

    this.neighborMapContainer = document.createElement("div");
    this.neighborMapContainer.id = "hk-neighbor-map";
    this.neighborMapContainer.className = "hk-neighbor-map";
    this.neighborMapContainer.style = "width:100%";

    this.neighborDescr = document.createElement("div");
    this.neighborDescr.id = "hk-neighbor-descr";
    this.neighborDescr.className = "hk-neighbor-descr";
    this.neighborDescr.style = "width:100%";
    this.neighborDescr.innerHTML =
      "<h3>Auswahl der Nachbargemeinden</h3><p>Durch Klick auf die Nachbargemeinden kann die Fläche des Fundorts angepasst werden.</p>";
    searchContainer.appendChild(this.neighborDescr);
    searchContainer.appendChild(this.neighborMapContainer);

    Object.assign(this.neighborMapContainer.style, {
      width: "110%",
      height: "260px",
      minHeight: "260px",
      marginTop: "15px",
      background: "#fff",
      position: "relative",
    });

    this.neighborMap = L.map(this.neighborMapContainer, {
      zoomControl: false,
      attributionControl: false,
      dragging: false,
      scrollWheelZoom: false,
      doubleClickZoom: false,
      boxZoom: false,
      keyboard: false,
      touchZoom: false,
    });
    L.tileLayer
      .provider("BaseMapDE.Grey", {
        opacity: 0.6,
      })
      .addTo(this.neighborMap);
    // --------------------------------------------------
    // Minikarte für Waldflächen
    // --------------------------------------------------

    this.forestMapContainer = document.createElement("div");
    this.forestMapContainer.id = "hk-forest-map";
    this.forestMapContainer.className = "hk-forest-map";

    this.forestMapDescrContainer = document.createElement("div");
    this.forestMapDescrContainer.id = "hk-forest-map-descr";
    this.forestMapDescrContainer.className = "hk-forest-map-descr";
    this.forestMapDescrContainer.innerHTML =
      "<h3>Waldflächenauswahl</h3><p>Durch Klick auf die Waldfläche kann der genaue Fundort angegeben werden.</p>";
    searchContainer.appendChild(this.forestMapDescrContainer);
    Object.assign(this.forestMapContainer.style, {
      width: "105%",
      height: "300px",
      minHeight: "260px",
      marginTop: "1px",
      background: "#fff",
      position: "relative",
    });
    Object.assign(this.forestMapContainer.style, {
      width: "105%",
      height: "300px",
      minHeight: "260px",
      marginTop: "1px",
      background: "#fff",
      position: "relative",
    });

    searchContainer.appendChild(this.forestMapContainer);

    this.forestMap = L.map(this.forestMapContainer, {
      zoomControl: false,
      attributionControl: false,
      dragging: true,
      scrollWheelZoom: false,
      doubleClickZoom: true,
      boxZoom: true,
      keyboard: false,
      touchZoom: false,
    });
    L.tileLayer
      .provider("BaseMapDE.Grey", {
        opacity: 0.5,
      })
      .addTo(this.forestMap);
    // Klicks und Scrollen nicht an übergeordnete Elemente weitergeben
    searchContainer.addEventListener("click", (event) => {
      event.stopPropagation();
    });

    searchContainer.addEventListener("dblclick", (event) => {
      event.stopPropagation();
    });

    searchContainer.addEventListener(
      "wheel",
      (event) => {
        event.stopPropagation();
      },
      { passive: true },
    );

    this.searchInput.addEventListener("input", () => {
      const searchTerm = this.searchInput.value.trim();

      clearTimeout(this.searchTimer);

      if (searchTerm.length < 3) {
        this.searchResults.innerHTML = "";
        this.searchController?.abort();
        return;
      }
      this.searchTimer = setTimeout(() => this.getPosition(searchTerm), 350);
    });

    this.searchInput.addEventListener("focus", () => {
      this.searchInput.value = "";
      this.searchResults.innerHTML = "";
    });
  }

  renderNachbargemeinden(zentralgemeinden, nachbarn = []) {
    if (!zentralgemeinden?.length) {
      console.warn("Keine Zentralgemeinde");
      return;
    }

    this.neighborLayer?.remove();

    const basisIds = new Set(
      zentralgemeinden.map((f) => String(f.properties.AGS)),
    );

    const features = [
      ...new Map(
        [...zentralgemeinden, ...nachbarn].map((feature) => [
          String(feature.properties.AGS),
          feature,
        ]),
      ).values(),
    ];

    const getStyle = (feature) => {
      const ags = String(feature.properties.AGS);
      const isBase = basisIds.has(ags);

      const selected = this.mapMaske.ausgewaehlteNachbarn?.has(ags) ?? false;

      return {
        color: isBase ? "#287A4C" : "#547B9B",
        weight: 1.5,
        dashArray: isBase ? null : "2, 3",
        fillColor: isBase ? "#55A978" : selected ? "#77A9D4" : "#DCE8F5",
        fillOpacity: 1,
      };
    };

    this.neighborLayer = L.geoJSON(
      {
        type: "FeatureCollection",
        features,
      },
      {
        style: getStyle,

        onEachFeature: (feature, layer) => {
          layer.bindTooltip(feature.properties.GEN ?? "", {
            permanent: false,
            direction: "center",
            className: "hk-neighbor-map-label",
          });

          layer.on("click", () => {
            const ags = String(feature.properties.AGS);

            if (basisIds.has(ags)) return;

            const selected = !this.mapMaske.ausgewaehlteNachbarn.has(ags);

            this.mapMaske.setNachbarAuswahl(feature, selected);

            this.neighborLayer.eachLayer((item) => {
              item.setStyle(getStyle(item.feature));
            });
          });
        },
      },
    );

    // Layer zur Minikarte hinzufügen
    this.neighborLayer.addTo(this.neighborMap);

    // Bounds der Gemeinden bestimmen
    const bounds = this.neighborLayer.getBounds();

    requestAnimationFrame(() => {
      this.neighborMap.invalidateSize({ pan: false });

      requestAnimationFrame(() => {
        if (bounds.isValid()) {
          this.neighborMap.fitBounds(bounds, {
            padding: [15, 15],
            maxZoom: 10,
          });
        }
      });
    });
  }
  renderWaldgebiete(waelder) {
    this.waldLayer?.remove();

    if (!waelder?.features?.length) {
      return;
    }

    this.waldLayer = L.geoJSON(waelder, {
      style: {
        color: "#267A38",
        weight: 1.5,
        fillColor: "#55A85B",
        fillOpacity: 0.4,
      },

      onEachFeature: (feature, layer) => {
        const name =
          feature.properties?.name ||
          feature.properties?.official_name ||
          "Unbenannter Wald";

        layer.bindTooltip(name, {
          sticky: true,
          direction: "auto",
        });

        layer.on("click", () => {
          const bounds = layer.getBounds();
          const center = bounds.getCenter();

          const latlng = {
            lat: center.lat,
            lng: center.lng,
          };

          console.log("Waldfläche ausgewählt:", name, latlng);

          this.onSelect?.(latlng);
        });
      },
    });

    this.waldLayer.addTo(this.forestMap);

    const bounds = this.waldLayer.getBounds();

    requestAnimationFrame(() => {
      this.forestMap.invalidateSize({ pan: false });

      requestAnimationFrame(() => {
        if (bounds.isValid()) {
          this.forestMap.fitBounds(bounds, {
            padding: [15, 15],
            maxZoom: 13,
          });
        }
      });
    });
  }

  async getPosition(searchTerm) {
    this.searchController?.abort();
    // Bisherige Waldflächen entfernen
    this.waldLayer?.remove();
    this.waldLayer = null;
    const controller = new AbortController();
    this.searchController = controller;
    this.searchResults.innerHTML = `
    <div class="hk-search-loading">
      <span class="hk-search-spinner"></span>
      <span>Suche läuft …</span>
    </div>
  `;

    try {
      const params = new URLSearchParams({
        q: searchTerm,
        limit: "30",
        lang: "de",
        countrycode: "DE",
      });
      let url = `https://photon.komoot.io/api/?${params}`;

      const response = await fetch(url, {
        signal: controller.signal,
      });

      if (!response.ok) {
        throw new Error(`HTTP-Fehler: ${response.status}`);
      }
      const data = await response.json();
     
      if (this.searchController !== controller) return;
      this.searchResults.innerHTML = "";
      if (this.onFound) this.onFound(data.features);

      data.features.forEach((feature) => {
        const properties = feature.properties;
        const coordinates = feature.geometry.coordinates;

        const name = [
          properties.name,
          properties.street,
          properties.housenumber,
          properties.postcode,
          properties.city,
          properties.country,
        ]
          .filter(Boolean)
          .join(", ");

        const item = document.createElement("div");

        item.className = "hk-search-result";
        item.textContent = name;

        // Klick auf Fundortauswahl:
        item.addEventListener("click", async (event) => {
          event.stopPropagation();

          const latlng = {
            lat: coordinates[1],
            lng: coordinates[0],
          };

          // 1. Ursprüngliche Photon-Position übernehmen
          this.onSelect?.(latlng);

          // 2. Nachbargemeinden sofort ermitteln und rendern
          const { zentralgemeinden, nachbarn } =
            this.mapMaske.getNachbargemeinden(latlng);

          this.renderNachbargemeinden(zentralgemeinden, nachbarn);

          // 3. Suchfeld aufräumen
          this.searchInput.value = name;
          this.searchResults.innerHTML = "";

          
        });

        this.searchResults.appendChild(item);
      });
    } catch (error) {
      if (error.name !== "AbortError") {
        console.error("Fehler bei der Ortssuche:", error);

        if (this.searchController === controller) {
          this.searchResults.textContent = "Die Suche ist fehlgeschlagen.";
        }
      }
    } finally {
      if (this.searchController === controller) {
        this.searchController = null;
      }
    }
  }
  async searchWaldgebiete() {
    const zentralgemeinden = this.mapMaske.zentralgemeinden;
    const nachbarn = this.mapMaske.nachbarn ?? [];

    if (!zentralgemeinden?.length) {
      this.forestMapDescrContainer.innerHTML =
        "<p>Bitte zuerst einen Fundort auswählen.</p>";
      return;
    }

    this.forestSearchButton.disabled = true;
    this.forestSearchButton.textContent = "Waldflächen werden gesucht …";

    this.forestMapDescrContainer.innerHTML =
      "<p>Suche nach Waldflächen im ausgewählten Gebiet …</p>";

    try {
      const waelder = await this.overpassapi.getWaldgebiete(
        [...zentralgemeinden, ...nachbarn],
        {
          minarea: 5 * 10000,
        },
      );

      this.renderWaldgebiete(waelder);

      const count = waelder?.features?.length ?? 0;

      this.forestMapDescrContainer.innerHTML = count
        ? `<h3>Waldflächenauswahl</h3>
         <p>${count} Waldflächen gefunden. Durch Klick auf eine Waldfläche kann der Fundort festgelegt werden.</p>`
        : "<p>Im ausgewählten Gebiet wurden keine passenden Waldflächen gefunden.</p>";
    } catch (error) {
      console.error("Waldsuche fehlgeschlagen:", error);
      this.forestMapDescrContainer.innerHTML =
        "<p>Die Waldsuche ist fehlgeschlagen. Bitte erneut versuchen.</p>";
    } finally {
      this.forestSearchButton.disabled = false;
      this.forestSearchButton.textContent = "Fundort im Waldgebiet suchen";
    }
  }
}
