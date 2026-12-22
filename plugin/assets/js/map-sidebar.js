export class MapSidebar {
  constructor(options = {}) {
    Object.assign(this, options);
  }

  render() {
    alert()
    const sidebar = document.createElement("div");
    sidebar.id = "sidebar";
    sidebar.className = "leaflet-sidebar";

    sidebar.innerHTML = `
      <div class="leaflet-sidebar-content">
         Sidebar-Inhalt 
      </div>
    `;
    console.log(this.mapContainer.parentElement)
    this.mapContainer.parentElement.appendChild(sidebar);

    return sidebar;
  }
}