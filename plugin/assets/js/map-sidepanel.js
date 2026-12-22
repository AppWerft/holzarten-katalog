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
            SidePanel-Inhalt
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