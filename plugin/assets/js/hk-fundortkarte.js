document.addEventListener('DOMContentLoaded', () => {

    const container = document.getElementById('hk-fundortkarte');

    if (!container) {
        return;
    }

    const fundorte = JSON.parse(container.dataset.fundorte);
    const mapsettings = JSON.parse(container.dataset.mapsettings);
   
    console.log(fundorte);
    /*
[
    {
        "id": "a8b50a70-7e7c-4611-9252-6514809cff8e",
        "name": "Wald Vollradisroda",
        "description": "Wald bei Vollradisroda. Wunderbares Laubholz.",
        "lat": 50.912125,
        "lng": 11.493071,
        "zoom": 13
    },
    {
        "id": "10637db2-3931-47ce-866a-f70922d6175e",
        "name": "Leipziger Auenwald",
        "description": "Das Holz stammt aus dem Leipziger Auenwald, einer einzigartigen Naturlandschaft entlang der Weißen Elster, der Pleiße und ihrer Nebenflüsse. Der Auenwald gehört zu den bedeutendsten zusammenhängenden Auwaldgebieten Mitteleuropas und ist geprägt von einer außergewöhnlichen Vielfalt heimischer Baumarten.\r\n\r\nHier wachsen unter anderem Eschen, Stieleichen, Feldahorne, Ulmen, Hainbuchen und verschiedene Weiden- und Pappelarten. Die wechselnden Wasserstände, fruchtbaren Böden und besonderen Standortbedingungen verleihen den Bäumen charakteristische Wuchsformen und Eigenschaften.\r\n\r\nHolz aus dem Leipziger Auenwald verbindet damit ein Stück regionaler Natur- und Landschaftsgeschichte mit einem vielseitigen natürlichen Werkstoff. Jedes Stück erzählt von seinem Standort, den Lebensbedingungen des Baumes und den Jahrzehnten oder Jahrhunderten seines Wachstums.\r\n\r\nEin Stück Leipziger Natur – gewachsen im Rhythmus der Aue.",
        "lat": 51.340632,
        "lng": 12.374733,
        "zoom": 13
    }
 ]
    */
    console.log(mapsettings);
    /*
   
    "radius": 15,
    "readonly": 0,
    
    "pingcolor": "#7a82f5",
    "tile_provider": "OpenStreetMap.DE",
    "apikey_key": "",
    "apikey": "",
    "allow_zoom": 0,
    "allow_pan": 1,
    
}*/
     const map = L.map(container, {
        zoomControl: false,

    }).setView([53,10], 13);
    let tileProvider = L.tileLayer.provider(mapsettings.tile_provider);
    L.tileLayer(tileProvider.url, tileProvider.options).addTo(map);

});