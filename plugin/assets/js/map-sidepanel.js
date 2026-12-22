export class MapSidePanel {
  constructor(options = {}) {
    Object.assign(this, options);
  }

  render() {
    const sidepanel = document.createElement("div");
    sidepanel.id = "sidepanel";
    sidepanel.className = "sidepanel sidepanel-right closed";

    sidepanel.innerHTML = `
      <div class="sidepanel-inner-wrapper">
        <div class="sidepanel-content-wrapper">
          <div class="sidepanel-content">

            <div id="hk-origin-map-search">

              <label for="hk-origin-search-input">
                Ort oder Adresse suchen
              </label>

              <input
                type="search"
                id="hk-origin-search-input"
                placeholder="Ort oder Adresse suchen …"
                autocomplete="off"
              >

              <div id="hk-origin-search-results"></div>

              <button
                type="button"
                id="hk-origin-clear">
                Position löschen
              </button>

            </div>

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

    this.mapContainer.appendChild(sidepanel);

    return sidepanel;
  }
}