export class MapSidePanel {
  constructor(options = {}) {
    Object.assign(this, options);

    this.searchTimer = null;
    this.onSelect = options.onSelect;
    this.onFound = options.onFound;
    this.onClear=options.onClear;
    this.searchController = null;
    this.searchInput = null;
    this.searchResults = null;
    this.clearButton = null;
  }

  render() {
    const { L, mapContainer, canEdit, hasPosition } = this;

    const sidepanel = document.createElement("div");
    sidepanel.id = "sidepanel";
    sidepanel.className = "sidepanel sidepanel-right closed";

    sidepanel.innerHTML = `
      <div class="sidepanel-inner-wrapper">
        <div class="sidepanel-content-wrapper">
       
          <div class="sidepanel-content" style="margin-right:20px;width:360px;">
           <h3>Navigation zum Fundort durch Ortssuche</h3>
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
    //console.log(sidepanel.innerHTML)
    mapContainer.appendChild(sidepanel);

    this.renderSearch(
      sidepanel.querySelector(".sidepanel-content"),
      hasPosition,
    );

    return sidepanel;
  }

  renderSearch(container, hasPosition) {
    const { L } = this;
    console.log("renderSearch");
    const searchContainer = L.DomUtil.create(
      "div",
      "hk-origin-search-control",
      container,
    );

    this.searchInput = L.DomUtil.create("input", "", searchContainer);

    this.searchInput.type = "search";
    this.searchInput.id = "hk-origin-search-input";
    this.searchInput.placeholder = "Ort oder Adresse suchen …";
    this.searchInput.autocomplete = "off";
/*
    this.clearButton = L.DomUtil.create(
      "button",
      "hk-origin-clear",
      searchContainer,
    );
/*
    this.clearButton.innerHTML = `
    <svg xmlns="http://www.w3.org/2000/svg"
      width="19" height="19"
      viewBox="0 0 24 24"
      stroke="currentColor"
      fill="none"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round">
      <path d="M3 6h18"/>
      <path d="M8 6V4h8v2"/>
      <path d="M19 6l-1 14H6L5 6"/>
      <path d="M10 11v6"/>
      <path d="M14 11v6"/>
    </svg>`;

    this.clearButton.type = "button";
    this.clearButton.title = "Geoposition löschen";
    this.clearButton.setAttribute("aria-label", "Geoposition löschen");
    this.clearButton.hidden = !hasPosition;
*/
    this.searchResults = L.DomUtil.create("div", "", searchContainer);

    this.searchResults.id = "hk-origin-search-results";

    L.DomEvent.disableClickPropagation(searchContainer);
    L.DomEvent.disableScrollPropagation(searchContainer);

   // L.DomEvent.on(this.clearButton, "click", () => this.onClear());
/*
    this.searchInput.addEventListener("input", () => {
      const searchTerm = this.searchInput.value.trim();

      clearTimeout(this.searchTimer);

      if (searchTerm.length < 3) {
        this.searchResults.innerHTML = "";
        this.searchController?.abort();
        return;
      }

      this.searchTimer = setTimeout(() => this.getPosition(searchTerm), 350);
    });*/

    this.searchInput.addEventListener("focus", () => {
      this.searchInput.value = "";
      this.searchResults.innerHTML = "";
    });
  }

  async getPosition(searchTerm) {
    this.searchController?.abort();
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
        limit: "10",
        lang: "de",
        countrycode: "DE",
      });

      const response = await fetch(`https://photon.komoot.io/api/?${params}`, {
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

        item.addEventListener("click", (event) => {
          event.stopPropagation()

          const position = {
            lat: coordinates[1],
            lng: coordinates[0],
          };
          if (this.onSelect) this.onSelect(position);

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
}
