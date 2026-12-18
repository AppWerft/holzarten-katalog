document.addEventListener("DOMContentLoaded", function () {
  //const STANDARDPOSITION = [51.3406751, 12.4256434];
  const STANDARDPOSITION = [53.1128979, 10.75017];
  const previewMap = document.getElementById("settings-preview-map");
  const previewWrapper = document.getElementById("settings-preview-wrapper");
  const heightInput = document.getElementById("hk-map-height");
  const widthInput = document.getElementById("hk-map-width");
  const radiusInput = document.getElementById("hk-map-radius");
  const positionSelect = document.getElementById("hk-map-position");

  const providerSelect = document.getElementById("hk-tile-provider");
  const pingcolorInput = document.getElementById("hk-map-pingcolor");
  const onlyareaInput = document.getElementById("hk-map-onlyarea");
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

  const createMask = (geojson) => {
    const outerRing = [
      [-180, -90],
      [180, -90],
      [180, 90],
      [-180, 90],
      [-180, -90],
    ];

    const holes = [];

    const features =
      geojson.type === "FeatureCollection" ? geojson.features : [geojson];

    features.forEach((feature) => {
      const geometry = feature.geometry;

      if (!geometry) return;

      if (geometry.type === "Polygon") {
        holes.push(...geometry.coordinates);
      } else if (geometry.type === "MultiPolygon") {
        geometry.coordinates.forEach((polygon) => {
          holes.push(...polygon);
        });
      }
    });

    return {
      type: "Feature",
      properties: {},
      geometry: {
        type: "Polygon",
        coordinates: [outerRing, ...holes],
      },
    };
  };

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

  // nur die Area darstellen (mittels geojson polygon)

  const onlyarea = onlyareaInput.checked;

  if (onlyarea) {
    const endpoint = previewFundortMap.dataset.geojson + ".zip";

    loadGeoJSON(endpoint)
      .then((geojson) => {
        kreisGeoJSON = geojson;

        const point = turf.point([STANDARDPOSITION[1], STANDARDPOSITION[0]]);

        const kreis = turf.circle(point, 30, {
          units: "kilometers",
          steps: 64,
        });

        // Alle Polygone im Umkreis oder mit enthaltenem Standort
        const polygons = geojson.features.filter((feature) => {
          const enthaeltPunkt = turf.booleanPointInPolygon(point, feature);
          const schneidetKreis = turf.booleanIntersects(feature, kreis);
          return enthaeltPunkt || schneidetKreis;
        });

        if (!polygons.length) {
          console.warn("Kein Polygon gefunden für:", STANDARDPOSITION);
          return;
        }

        const polygonCollection = {
          type: "FeatureCollection",
          features: polygons,
        };

        const bounds = L.geoJSON(polygonCollection).getBounds();

        map.fitBounds(bounds, {
          padding: [100, 15],
          maxZoom: 13,
        });
        // Erst nach abgeschlossener Kartenbewegung einblenden
        map.once("moveend", () => {
          tileLayer.setOpacity(1);
        });

        const mask = createMask(polygonCollection);

        maskLayer = L.geoJSON(mask, {
          style: {
            color: maskenfarbeInput.value,
            weight: 0,
            fillColor: maskenfarbeInput.value,
            fillOpacity: 1,
          },
        }).addTo(map);
      })
      .catch((error) => {
        console.error("GeoJSON-Ladefehler:", error);
      });
  }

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
  [showFundortInput, maskenfarbeInput, showHolztextInput, showMapInput].forEach(
    (input) => {
      input?.addEventListener("change", updateContentPreview);
    },
  );
  [maskenfarbeInput].forEach((input) => {
    input?.addEventListener("input", updateContentPreview);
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
