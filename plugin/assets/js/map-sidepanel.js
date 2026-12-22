export class MapSidePanel {
  constructor(options = {}) {
    Object.assign(this, options);

    this.searchTimer = null;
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
          <div class="sidepanel-content">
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

    if (canEdit) {
      this.renderSearch(
        sidepanel.querySelector(".sidepanel-content"),
        hasPosition
      );
    }

    return sidepanel;
  }

  renderSearch(container, hasPosition) {
    const { L } = this;

    const searchContainer = L.DomUtil.create(
      "div",
      "hk-origin-search-control",
      container
    );

    this.searchInput = L.DomUtil.create(
      "input",
      "",
      searchContainer
    );

    this.searchInput.type = "search";
    this.searchInput.id = "hk-origin-search-input";
    this.searchInput.placeholder = "Ort oder Adresse suchen …";
    this.searchInput.autocomplete = "off";

    this.clearButton = L.DomUtil.create(
      "button",
      "hk-origin-clear",
      searchContainer
    );

    this.clearButton.innerHTML = `
      <svg xmlns="http://www.w3.org/2000/svg"
        width="19" height="19"
        viewBox="0 0 24 24"
        stroke="#c62828"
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
    this.clearButton.setAttribute(
      "aria-label",
      "Geoposition löschen"
    );

    this.clearButton.hidden = !hasPosition;

    this.searchResults = L.DomUtil.create(
      "div",
      "",
      searchContainer
    );

    this.searchResults.id = "hk-origin-search-results";

    L.DomEvent.disableClickPropagation(searchContainer);
    L.DomEvent.disableScrollPropagation(searchContainer);

    L.DomEvent.on(
      this.clearButton,
      "click",
      () => this.clearPosition()
    );
  }
}