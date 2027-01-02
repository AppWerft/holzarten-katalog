import * as L from "../../es6/leaflet.js";

import tileLayerProvider from "../../vendor/leaflet/leaflet-providers.js";
import ForestMap from "../modules/forestmap.js";
import gemeindeRepository from "./gemeinderepository.js";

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
    this.waldstueckefolder = options.waldstueckefolder;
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

    // Muster: function ForestMap(getGemeinden, onSelect, waldstueckefolder)
    this.forestMapContainer = ForestMap(
      () => {
        const zentral = this.mapMaske.basisGemeinden ?? [];
        const nachbarn = [
          ...(this.mapMaske.ausgewaehlteNachbarn?.values() ?? []),
        ];
        return [...zentral, ...nachbarn];
      }, // onClick in ForestMap:
      (latlng) => {
        this.mapMaske.updatePingPosition(latlng);
      },
      this.waldstueckefolder,
    );

    searchContainer.appendChild(this.forestMapContainer);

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
      console.log("CLEAR!!");
      this.forestMap?.clearWaldflächen();
      this.searchInput.value = "";
      this.searchResults.innerHTML = "";
    });
  }
  refreshWaldgebiete() {
    this.forestMapContainer?.refresh?.();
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

  async getPosition(searchTerm) {
    this.searchController?.abort();
    // Bisherige Waldflächen entfernen
    this.forestMap?.clearWaldflächen();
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

      const groups = new Map();

      // 1. Photon-Treffer den Tourismusregionen zuordnen
      data.features.forEach((feature) => {
        const [lng, lat] = feature.geometry.coordinates;
        const gemeinden = gemeindeRepository.getAGByPosition([lat, lng]);
        const travelDesc =
          gemeinden[0]?.properties.destatis?.travel_desc ?? "Weitere Regionen";

        if (!groups.has(travelDesc)) {
          groups.set(travelDesc, []);
        }
        groups.get(travelDesc).push(feature);
      });

      // 2. Regionen alphabetisch sortieren
      const sortedGroups = [...groups.entries()].sort(([a], [b]) =>
        a.localeCompare(b, "de"),
      );

      // 3. Ergebnisliste aufbauen
      sortedGroups.forEach(([region, features]) => {
        // Treffer sortieren: Orte zuerst, Straßen danach
        // Treffer sortieren: Ortsnamen zuerst, Straßen danach
        features.sort((a, b) => {
          const getPriority = (feature) => {
            const p = feature.properties;

            // Eindeutige Ortsobjekte
            if (
              [
                "city",
                "town",
                "village",
                "municipality",
                "hamlet",
                "locality",
              ].includes(p.type)
            ) {
              return 0;
            }

            // Andere geografische Objekte
            if (["district", "suburb", "borough", "county"].includes(p.type)) {
              return 1;
            }

            // Straßen und Adressen
            if (p.street || p.housenumber || p.osm_value === "residential") {
              return 2;
            }

            return 1;
          };

          const priorityA = getPriority(a);
          const priorityB = getPriority(b);

          if (priorityA !== priorityB) {
            return priorityA - priorityB;
          }

          return (a.properties.name || "").localeCompare(
            b.properties.name || "",
            "de",
          );
        });
        // Zwischenüberschrift
        const heading = document.createElement("div");
        heading.className = "hk-search-region";
        heading.textContent = region;
        this.searchResults.appendChild(heading);

        // Treffer dieser Region
        features.forEach((feature) => {
          const properties = feature.properties;
          const coordinates = feature.geometry.coordinates;

          const name = [
            properties.name,
            properties.street,
            properties.housenumber,
            properties.postcode,
            properties.city,
          ]
            .filter(Boolean)
            .join(", ");

          if (!groups.has(region)) {
            groups.set(region, {
              features: [],
              names: new Set(),
            });
          }

          const group = groups.get(region);

          // Identische Anzeige innerhalb derselben Region vermeiden
          if (group.names.has(name)) return;

          group.names.add(name);
          group.features.push(feature);

          const item = document.createElement("div");

          item.className = "hk-search-result";
          item.textContent = name;

          // Klick auf Fundortauswahl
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

            // 3. Waldkarte mit neuem Gemeindegebiet aktualisieren
            this.mapMaske.onGemeindenChanged?.();

            // 4. Suchfeld aufräumen
            this.searchInput.value = name;
            this.searchResults.innerHTML = "";
          });

          this.searchResults.appendChild(item);
        });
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
}
