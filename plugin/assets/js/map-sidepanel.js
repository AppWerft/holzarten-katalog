export class MapSidePanel {
  constructor(mapMaske, options = {}) {
    Object.assign(this, options);
    this.searchTimer = null;
    this.searchController = null;
    this.searchInput = null;
    this.searchResults = null;
    this.clearButton = null;
    this.mapMaske = mapMaske;
  }

  render() {
    const { mapContainer, hasPosition } = this;

    const sidepanel = document.createElement("div");
    sidepanel.style.setProperty("--panel-width", "300px", "important");
    sidepanel.style.setProperty("opacity", "0.7");
    sidepanel.id = "sidepanel";
    sidepanel.className = "sidepanel sidepanel-right closed";

    sidepanel.innerHTML = `
      <div class="sidepanel-inner-wrapper">
        <div class="sidepanel-content-wrapper">
       
          <div class="sidepanel-content" style="margin-right:20px;width:360px;">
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

    // Löschen-Button
    this.clearButton = document.createElement("button");
    this.clearButton.innerHTML = "Fundort löschen";
    this.clearButton.type = "button";
    this.clearButton.className = "submit";
    this.clearButton.title = "Geoposition löschen";
    this.clearButton.hidden = !hasPosition;
    searchContainer.appendChild(this.clearButton);

    // Suchergebnisse
    this.searchResults = document.createElement("div");
    this.searchResults.id = "hk-origin-search-results";
    searchContainer.appendChild(this.searchResults);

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

    // Ereignisse
    this.clearButton.addEventListener("click", () => this.onClear());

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
  renderNachbargemeinden(nachbarn) {
    // Vorherige Liste entfernen
    this.neighborContainer?.remove();

    this.neighborContainer = document.createElement("div");
    this.neighborContainer.className = "hk-neighbor-municipalities";

    const heading = document.createElement("h4");
    heading.textContent = "Angrenzende Gemeinden";
    this.neighborContainer.appendChild(heading);

    nachbarn.forEach((feature) => {
      const properties = feature.properties;

      const label = document.createElement("label");
      label.className = "hk-neighbor-item";

      const checkbox = document.createElement("input");
      checkbox.type = "checkbox";
      checkbox.value = properties.AGS;

      const name = document.createElement("span");
      name.textContent = properties.GEN ?? "Unbekannte Gemeinde";

      label.append(checkbox, name);
      this.neighborContainer.appendChild(label);
    });

    this.searchResults.after(this.neighborContainer);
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

        item.addEventListener("click", (event) => {
          console.time("Clickroutine");
          event.stopPropagation();

          const position = {
            lat: coordinates[1],
            lng: coordinates[0],
          };

          console.time("onSelect");
          if (this.onSelect) {
            this.onSelect(position);
          }
          console.timeEnd("onSelect");

          console.time("getter");
          const nachbarn = this.mapMaske.getNachbargemeinden(position);
          console.timeEnd("getter");

          console.time("render");
          this.renderNachbargemeinden(nachbarn);

          this.searchInput.value = name;
          this.searchResults.innerHTML = "";
          console.timeEnd("render");

          console.timeEnd("Clickroutine");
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
