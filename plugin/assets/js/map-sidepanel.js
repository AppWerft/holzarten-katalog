export class MapSidePanel {
  constructor(options = {}) {
    Object.assign(this, options);
  }

  render() {
    
    const sidebar = document.createElement("div");
    sidebar.id = "sidebar";
    sidebar.className = "leaflet-sidebar";

    sidebar.innerHTML = `
      <div class="leaflet-sidebar-content">
         SidePanel-Inhalt erscheint nicht im Panel (als rechts in der Karte, sondern rechts neben der Karte)
         sasas
         sasas


      </div>
      <div class="sidepanel-toggle-container">
    <button
        class="sidepanel-toggle-button"
        type="button"
        aria-label="Seitenleiste öffnen oder schließen">
    </button>
</div>
    `;
    console.log(this.mapContainer.parentElement)
    this.mapContainer.parentElement.appendChild(sidebar);

    return sidebar;
  }
}