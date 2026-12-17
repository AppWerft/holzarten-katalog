document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("hk-fundortkarte");
  if (!container) {
    console.warn("kein Kartencontainer");
    return;
  }
  const multiImageMarkers = [];
  const circleMarkers = [];

  const editurl = container.dataset.editurl
    ? new URL(container.dataset.editurl)
    : null;
  // Admin-Editor nur bei vorhandener Bearbeitungs-URL initialisieren
  let padding = 40;
  if (editurl) {
    padding = 250; // damit editor platz hat
    container.addEventListener("click", (event) => {
      const button = event.target.closest(".hk-fundort-edit");
      if (!button) {
        console.warn("kein button");
        return;
      }

      editurl.searchParams.set("edit", button.dataset.id);
      window.location.href = editurl.toString();
    });
  }

  const fundorte = JSON.parse(container.dataset.fundorte);
  const mapsettings = JSON.parse(container.dataset.mapsettings || "{}");
  const urneUrl = container.dataset.urne;

  console.log("fundorte", fundorte);
  // Karte initialisieren
  const map = L.map(container, {
    zoomControl: false,
    scrollWheelZoom: !!Number(mapsettings.allow_zoom),
    dragging: !!Number(mapsettings.allow_pan),
  }).setView([53, 10], 6);
  L.tileLayer.provider(mapsettings.tile_provider).addTo(map);

  if (container.dataset.editurl && L.control.multiImageMarkerEditor) {
    L.control
      .multiImageMarkerEditor({
        position: "topright",

        // Gespeicherte Einstellungen übernehmen
        multiimage: mapsettings.multiimage,

        onChange: (event) => {
          if (event.group === "multiimage") {
            multiImageMarkers.forEach((marker) => {
              marker.setOption({
                option: event.option,
                value: event.value,
              });
            });
          }

          if (event.group === "nichtfundort") {
            const optionMap = {
              fillColor: ["color", "fillColor"],
              radius: ["radius"],
              weight: ["weight"],
              opacity: ["opacity","fillOpacity"]
            };

            const options = {};

            (optionMap[event.option] || []).forEach((key) => {
              options[key] = event.value;
            });

            circleMarkers.forEach((marker) => marker.setStyle(options));
          }
        },

        onSave: (settings) => {
          saveMapSettings({
            multiimage: settings,
          });
        },
      })
      .addTo(map);
  }
  function saveMapSettings(settings) {
    const formData = new FormData();

    formData.append("action", "hk_save_multiimage_settings");
    formData.append("nonce", hkMarkerSettings.nonce);
    formData.append("settings", JSON.stringify(settings.multiimage));

    fetch(hkMarkerSettings.ajaxUrl, {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((result) => {
        if (!result.success) {
          throw new Error(result.data);
        }

        console.log("Map-Einstellungen gespeichert:", result.data);
      })
      .catch((error) => {
        console.error("Speichern fehlgeschlagen:", error);
      });
  }

  const bounds = L.latLngBounds([]);

  fundorte.forEach((fundort) => {
    const lat = Number(fundort.lat);
    const lng = Number(fundort.lng);
    const products = fundort.products;
    if (Number.isFinite(lat) && Number.isFinite(lng) && products.length > 0) {
      bounds.extend([lat, lng]);
    }
    // const position = [lat, lng];
    let html = "Inhalt des Popups";
    const productsHtml = fundort.products
      .map(
        (product) => `
                <a href="${product.url}" title="${product.name}">
                    <img
                        src="${product.image || urneUrl}"
                        alt="${product.name}"
                        loading="lazy"
                    >
                </a>`,
      )
      .join("");

    const urnenanzahl = fundort.products.length;
    if (editurl) {
      console.log("EDIT");
      html = `
                <b>${fundort.name}</b>
               <div class="hk-fundort-urnen hk-produktanzeige">
                  ${urnenanzahl ? productsHtml : "<i>Derweil keine Urnen von diesem Standort</i>"}   
            </div>
                <p class="hk-fundort-description">${fundort.description}</p>
                <button 
                    class="hk-fundort-edit button button-primary" 
                    data-id="${fundort.id}">
                 Fundort bearbeiten
                </button>
            `;
    } else if (Array.isArray(fundort.products) && fundort.products.length > 0) {
      const productsHtml = fundort.products
        .map(
          (product) => `
                <a href="${product.url}" title="${product.name}">
                    <img
                        src="${product.image || urneUrl}"
                        alt="${product.name}"
                        loading="lazy"
                    >
                </a>`,
        )
        .join("");

      html = `
                <b>${fundort.name}</b>
                <ul>${productsHtml}</ul>
            `;
    }
    if (fundort.products.length) {
      let marker = L.multiImageMarker(
        [fundort.lat, fundort.lng],
        fundort.products.map((p) => p.image),
        mapsettings.multiimage,
      )
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .bindPopup(html)
        .addTo(map);
      multiImageMarkers.push(marker);
    } else {
      // schlichte circlemarker
      let marker = L.circleMarker([fundort.lat, fundort.lng]);
      marker
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .addTo(map);
      circleMarkers.push(marker);
    }
  });
  console.log(circleMarkers);
  console.log(multiImageMarkers);
  // Karte hinschieben:

  if (bounds.isValid()) {
    map.fitBounds(bounds, {
      padding: [padding, padding],
      maxZoom: 14,
    });

    console.log("Zoom:", map.getZoom());
  } else error.warn("bounds not valid");
});
