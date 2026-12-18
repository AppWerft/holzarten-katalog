document.addEventListener("DOMContentLoaded", function () {
  //const STANDARDPOSITION = [51.3406751, 12.4256434];

  const STANDARDPOSITION = [50.912125, 11.493071];
  const previewMap = document.getElementById("settings-preview-map");
  const previewWrapper = document.getElementById("settings-preview-wrapper");
  const heightInput = document.getElementById("hk-map-height");
  const widthInput = document.getElementById("hk-map-width");
  const radiusInput = document.getElementById("hk-map-radius");
  const positionSelect = document.getElementById("hk-map-position");

  const providerSelect = document.getElementById("hk-tile-provider");
  const pingcolorInput = document.getElementById("hk-map-pingcolor");
  const kmInput = document.getElementById("hk-map-km");
  const maskenfarbeInput = document.getElementById("hk-map-maskenfarbe");

  // Formularschalter
  const showFundortInput = document.getElementById("hk-anzeigefundort");
  const showMapInput = document.getElementById("hk-anzeigekarte");
  const showHolztextInput = document.getElementById("hk-anzeigeholztext");

  // Vorschau-Elemente
  const previewFundortText = document.getElementById("preview-fundort-text");
  const previewFundortMap = document.getElementById("preview-fundort-map");

  const previewHolzText = document.getElementById("preview-holz-text");

  if (!previewMap || !previewWrapper || !heightInput || !widthInput) {
    return;
  }
  let mapMaske = null;
  let maskLayer = null;
  let pingLayer = null;
  let pingTimer = null;
  let tileLayer = null;

  previewWrapper.style.display = "flex";
  previewWrapper.style.margin = "10px 0";
  async function loadGeoJSON(zipUrl) {
    const response = await fetch(zipUrl);

    if (!response.ok) {
      throw new Error(`ZIP-Ladefehler: ${response.status}`);
    }

    const zip = await JSZip.loadAsync(await response.arrayBuffer());

    const file = Object.values(zip.files).find(
      (file) => file.name.endsWith(".json") && !file.dir,
    );

    if (!file) {
      throw new Error("Keine GeoJSON-Datei im ZIP gefunden");
    }

    return JSON.parse(await file.async("string"));
  }

  // --------------------------------------------------
  // Vorschaugröße und Position
  // --------------------------------------------------

  const updatePreviewSize = () => {
    const width = parseInt(widthInput.value, 10) || 100;
    const height = parseInt(heightInput.value, 10) || 200;
    const radius = parseInt(radiusInput?.value, 10) || 0;

    previewMap.style.width = width + "%";
    previewMap.style.height = height + "px";
    previewMap.style.borderRadius = radius + "px";

    const position = positionSelect?.value || "left";

    previewWrapper.style.justifyContent =
      position === "right"
        ? "flex-end"
        : position === "center"
          ? "center"
          : "flex-start";
  };

  updatePreviewSize();

  // --------------------------------------------------
  // Leaflet-Karte
  // --------------------------------------------------

  const map = L.map(previewMap, {
    zoomControl: false,
    dragging: false,
    scrollWheelZoom: false,
    doubleClickZoom: false,
    touchZoom: false,
    boxZoom: false,
    keyboard: false,
  }).setView(STANDARDPOSITION, 11);
  map.setTileLayerOpacity = (opacity) => {
    tileLayer.setOpacity(opacity);
  };
  // --------------------------------------------------
  // Kartenanbieter
  // --------------------------------------------------

  const setTileProvider = (provider) => {
    if (tileLayer) {
      map.removeLayer(tileLayer);
    }

    tileLayer = L.tileLayer.provider(provider, {
      opacity: 0,
    });

    tileLayer.addTo(map);
  };

  setTileProvider(providerSelect?.value || "OpenStreetMap.Mapnik");

  // --------------------------------------------------
  // Kartenmaske
  // --------------------------------------------------

  const endpoint = previewFundortMap.dataset.geojson + ".zip";

  mapMaske = new MapMaske(
    map,
    STANDARDPOSITION,
    endpoint,
    Number(kmInput?.value) || 15,
    maskenfarbeInput.value,
  );

  // nur die Area darstellen (mittels geojson polygon)

  // --------------------------------------------------
  // PingLayer
  // --------------------------------------------------

  pingLayer = L.pingLayer({
    duration: 2500,
    fps: 32,
    radiusRange: [5, 130],
    opacityRange: [0.5, 0],
  });
  function darkenColor(hex, factor = 0.75) {
    hex = hex.replace("#", "");

    const r = parseInt(hex.substring(0, 2), 16);
    const g = parseInt(hex.substring(2, 4), 16);
    const b = parseInt(hex.substring(4, 6), 16);

    const toHex = (value) =>
      Math.round(value * factor)
        .toString(16)
        .padStart(2, "0");

    return "#" + toHex(r) + toHex(g) + toHex(b);
  }

  function addPing() {
    pingLayer.ping([STANDARDPOSITION[1], STANDARDPOSITION[0]], "preview");

    const pings = pingLayer.data();

    if (pings.length) {
      const ping = pings[pings.length - 1];
      const pingColor = pingcolorInput?.value || "#555555";

      ping.c
        .attr("fill", pingColor)
        .attr("stroke", darkenColor(pingColor, 0.75));
    }
  }

  pingLayer.addTo(map);

  addPing();

  pingTimer = setInterval(addPing, 2500);

  // Farbe unmittelbar aktualisieren
  pingcolorInput?.addEventListener("input", function () {
    const pingColor = this.value || "#555555";

    pingLayer.data().forEach((ping) => {
      ping.c.attr("fill", pingColor).attr("stroke", pingColor);
    });
  });

  // --------------------------------------------------
  // Inhalt der Vorschau ein-/ausblenden
  // --------------------------------------------------

  const updateContentPreview = () => {
    // Hintergrund des Lochpolygons einfärben mit
    // maskenfarbeInput.value
    if (maskLayer) {
      maskLayer.setStyle({
        fillColor: maskenfarbeInput.value,
      });
    }
    if (previewFundortText && showFundortInput) {
      previewFundortText.style.display = showFundortInput.checked ? "" : "none";
    }

    if (previewFundortMap && showMapInput) {
      previewFundortMap.style.display = showMapInput.checked ? "" : "none";
    }

    if (previewHolzText && showHolztextInput) {
      previewHolzText.style.display = showHolztextInput.checked ? "" : "none";
    }

    // Leaflet muss nach dem Einblenden seine Größe neu berechnen.
    requestAnimationFrame(() => {
      map.invalidateSize();
    });
  };

  // Auf Änderungen reagieren
  [showFundortInput, showHolztextInput, showMapInput].forEach(
    (input) => {
      input?.addEventListener("change", updateContentPreview);
    },
  );
  // Änderungen an der Maskenfarbe
  maskenfarbeInput?.addEventListener("input", () => {
    mapMaske.setMaskenfarbe(maskenfarbeInput.value);
  });

  // Anfangszustand übernehmen
  updateContentPreview();
  // --------------------------------------------------
  // Vorschau aktualisieren
  // --------------------------------------------------

  const updatePreview = () => {
    updatePreviewSize();

    requestAnimationFrame(() => {
      map.invalidateSize();
    });
  };

  heightInput.addEventListener("input", updatePreview);
  widthInput.addEventListener("input", updatePreview);
  radiusInput?.addEventListener("input", updatePreview);
  positionSelect?.addEventListener("change", updatePreview);
  function providerRequiresApiKey(providerName) {
    const providers = L.TileLayer.Provider.providers;

    // Provider-Hauptnamen ermitteln
    const baseName = providerName.split(".")[0];
    const provider = providers?.[baseName];

    if (!provider) {
      return null;
    }

    const match = (provider.url || "").match(
      /\{(key|apikey|apiKey|accessToken|subscriptionKey)\}/,
    );

    if (!match) {
      return null;
    }

    const key = match[1];

    return {
      key: key,
      value: provider.options?.[key] ?? null,
    };
  }
  function updateApiKeyField(providerName) {
    const key = providerRequiresApiKey(providerName);
    const tr = document.getElementById("hk-map-apikey-wrapper");
    if (tr) {
      tr.style.display = key ? "" : "none";
    }
    const keyname = document.getElementById("hk-map-apikey-key");
    if (keyname) {
      keyname.value = key?.key || "";
    }
    const keynameform = document.getElementById("hk-map-apikey-key-form");
    if (keynameform) {
      keynameform.value = key?.key || "";
    }
  }

  providerSelect?.addEventListener("change", function () {
    setTileProvider(this.value);
    updateApiKeyField(this.value);
  });

  // Initialisieren
  if (providerSelect) {
    updateApiKeyField(providerSelect.value);
  }

  setTimeout(() => map.invalidateSize(), 100);

  const detailSortable = document.getElementById("hk-detail-order");
  const detailOrderInput = document.getElementById("hk-detail-order-input");

  if (detailSortable && detailOrderInput) {
    // Aktuelle Reihenfolge beim Laden übernehmen
    updateDetailOrder();
    let draggedItem = null;

    detailSortable.querySelectorAll("li").forEach((item) => {
      item.addEventListener("dragstart", function (e) {
        draggedItem = this;
        this.classList.add("hk-dragging");

        e.dataTransfer.effectAllowed = "move";
        e.dataTransfer.setData("text/plain", this.dataset.key);
      });

      item.addEventListener("dragend", function () {
        this.classList.remove("hk-dragging");

        detailSortable.querySelectorAll("li").forEach((el) => {
          el.classList.remove("hk-drag-over");
        });

        updateDetailOrder();
      });

      item.addEventListener("dragover", function (e) {
        e.preventDefault();

        if (!draggedItem || draggedItem === this) {
          return;
        }

        const rect = this.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;

        detailSortable.insertBefore(
          draggedItem,
          after ? this.nextSibling : this,
        );
      });
    });

    function updateDetailOrder() {
      const order = Array.from(detailSortable.querySelectorAll("li")).map(
        (item) => item.dataset.key,
      );

      detailOrderInput.value = order.join(",");
    }
  }
});
