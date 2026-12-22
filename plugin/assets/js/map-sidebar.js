export class MapSidebar {
  constructor(options = {}) {
    Object.assign(this, options);
  }

  render() {
    
    const sidebar = document.createElement("div");
    sidebar.id = "sidebar";
    sidebar.className = "leaflet-sidebar";

    sidebar.innerHTML = `
      <div class="leaflet-sidebar-content">
         Sidebar-Inhalt-zzzzzz saas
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