console.log("EINBINDUNG: hk-fundortkarte");
document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("hk-fundortkarte");

  if (!container) {
    console.warn("Kein Kartencontainer");
    return;
  }

  const multiImageMarkers = [];
  const circleMarkers = [];

  const editurl = container.dataset.editurl
    ? new URL(container.dataset.editurl)
    : null;

  // Im Admin-Editor mehr Platz für die Karte lassen
  const padding = editurl ? 300 : 40;

  const fundorte = JSON.parse(container.dataset.fundorte || "[]");
  const mapsettings = JSON.parse(container.dataset.mapsettings || "{}");
  const urneUrl = container.dataset.urne;

  // Karte initialisieren
  const map = L.map(container, {
    zoomControl: false,
    scrollWheelZoom: !!Number(mapsettings.allow_zoom),
    dragging: !!Number(mapsettings.allow_pan),
  }).setView([53, 10], 6);
  map.getContainer()._leaflet_map = map;
  requestAnimationFrame(() => {
    requestAnimationFrame(refreshMap);
  });
  L.tileLayer.provider(mapsettings.tile_provider).addTo(map);

  // Admin-Editor nur bei vorhandener Bearbeitungs-URL initialisieren
  function refreshMap() {
    map.invalidateSize({
      pan: false,
      animate: false,
    });

    map._hkRefresh?.();

    if (container.offsetWidth > 0 && container.offsetHeight > 0) {
      addEditorControl();
    }
  }
  function addEditorControl() {
    if (editurl && L.control.multiImageMarkerEditor) {
      L.control
        .multiImageMarkerEditor({
          position: "topright",

          // Gespeicherte Einstellungen übernehmen
          multiimage: mapsettings.multiimage,
          nichtfundort: mapsettings.nichtfundort,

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
                opacity: ["opacity", "fillOpacity"],
              };

              const options = Object.fromEntries(
                (optionMap[event.option] || []).map((key) => [
                  key,
                  event.value,
                ]),
              );

              circleMarkers.forEach((marker) => {
                marker.setStyle(options);
              });
            }
          },

          onSave: (settings) => {
            saveMapSettings(settings);
          },
        })
        .addTo(map);
    }
  }
  // Karteneinstellungen speichern
  function saveMapSettings(settings) {
    const formData = new FormData();

    formData.append("action", "hk_save_multiimage_settings");
    formData.append("nonce", hkMarkerSettings.nonce);
    formData.append("settings", JSON.stringify(settings));

    fetch(hkMarkerSettings.ajaxUrl, {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((result) => {
        if (!result.success) {
          throw new Error(result.data);
        }
      })
      .catch((error) => {
        console.error("Speichern fehlgeschlagen:", error);
      });
  }

  const bounds = L.latLngBounds([]);

  // Fundorte darstellen
  fundorte.forEach((fundort) => {
    const lat = Number(fundort.lat);
    const lng = Number(fundort.lng);
    const products = Array.isArray(fundort.products) ? fundort.products : [];

    // Gültige Koordinaten mit Produkten in die Kartengrenzen aufnehmen
    if (Number.isFinite(lat) && Number.isFinite(lng) && products.length > 0) {
      bounds.extend([lat, lng]);
    }

    // Produktbilder für das Popup erzeugen
    const productsHtml = products
      .map(
        (product) => `
      <a class="hk-fundort-produkt"
         href="${product.url}"
         title="${product.name}">
        <img
          src="${product.image || urneUrl}"
          alt="${product.name}"
          loading="lazy"
        >
        <span>${product.name}</span>
      </a>`,
      )
      .join("");

    const urnenanzahl = products.length;

    // Einheitliches Popup für Frontend und Admin
    const html = `
      <b>${fundort.name}</b>

      <div class="hk-fundort-urnen hk-produktanzeige">
        ${
          urnenanzahl
            ? productsHtml
            : "<i>Derweil keine Urnen von diesem Standort</i>"
        }
      </div>

      ${
        editurl
          ? `
            <p class="hk-fundort-description">${fundort.description || ""}</p>

            <button
              class="hk-fundort-edit button button-primary"
              data-id="${fundort.id}">
              Fundort bearbeiten
            </button>
          `
          : ""
      }
    `;

    // Marker mit Produkten
    if (products.length > 0) {
      const marker = L.multiImageMarker(
        [lat, lng],
        products.map((product) => product.image || urneUrl),
        mapsettings.multiimage,
      )
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .bindPopup(html, { autoPan: false })
        .addTo(map);

      multiImageMarkers.push(marker);
    } else {
      // Schlichte Circlemarker für Fundorte ohne Produkte
      const marker = L.circleMarker([lat, lng], mapsettings.nichtfundort || {});

      marker
        .bindTooltip(fundort.name, {
          direction: "top",
          offset: [0, -8],
          opacity: 1,
        })
        .bindPopup(html)
        .addTo(map);

      circleMarkers.push(marker);
    }
  });

  // Kartenansicht aktualisieren
  map._hkRefresh = () => {
    map.invalidateSize({
      pan: false,
      animate: false,
    });

    if (bounds.isValid()) {
      map.fitBounds(bounds, {
        padding: [padding, padding],
        maxZoom: 12,
      });
    }
  };

  // Erste Darstellung
  map._hkRefresh();
});

// bei Tabwechsel erfrischen:
document.addEventListener("change", (event) => {
    if (!event.target.matches('.hk-tabs input[type="radio"]')) return;

    requestAnimationFrame(() => {
        requestAnimationFrame(refreshMap);
    });
});
