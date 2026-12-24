document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("watermark-preview");

  if (!container) return;

  // --------------------------------------------------
  // Konfiguration laden
  // --------------------------------------------------
  const configData = {
    ajaxUrl: container.dataset.ajaxUrl,
    nonce: container.dataset.nonce,
    widget: container.dataset.widget,
  };
  const defaults = {
    url: container.dataset.watermarkimage || "",
    width: 15,
    opacity: 0.7,
    x: 85,
    y: 85,
  };

  let config = {};

  try {
    config = {
      ...defaults,
      ...JSON.parse(container.dataset.config || "{}"),
    };
  } catch (error) {
    console.warn("Watermark-Konfiguration ungültig:", error);
    config = { ...defaults };
  }

  // --------------------------------------------------
  // Vorschau
  // --------------------------------------------------

  // --------------------------------------------------
  // Vorschau mit Hintergrundvideo
  // --------------------------------------------------

  container.innerHTML = "";

  container.style.display = "flex";
  container.style.gap = "24px";
  container.style.alignItems = "flex-start";

  const preview = document.createElement("div");

  Object.assign(preview.style, {
    position: "relative",
    width: "480px",
    maxWidth: "100%",
    aspectRatio: "16 / 9",
    overflow: "hidden",
    border: "1px solid #aaa",
    touchAction: "none",
    background: "#222",
  });

  // Hintergrundvideo
  const backgroundVideo = document.createElement("video");

  backgroundVideo.src = container.dataset.background;
  backgroundVideo.autoplay = true;
  backgroundVideo.muted = true;
  backgroundVideo.loop = true;
  backgroundVideo.playsInline = true;
  backgroundVideo.preload = "auto";

  Object.assign(backgroundVideo.style, {
    position: "absolute",
    inset: "0",
    width: "100%",
    height: "100%",
    objectFit: "cover",
    pointerEvents: "none",
  });

  // Watermark
  const watermark = document.createElement("img");

  watermark.src = config.url;
  watermark.draggable = false;

  Object.assign(watermark.style, {
    position: "absolute",
    width: `${config.width}%`,
    height: "auto",
    left: `${config.x}%`,
    top: `${config.y}%`,
    transform: "translate(-50%, -50%)",
    opacity: config.opacity,
    cursor: "move",
    userSelect: "none",
    maxWidth: "none",
  });

  preview.append(backgroundVideo, watermark);

  // Wiedergabe sicherheitshalber starten
  backgroundVideo.play().catch((error) => {
    console.warn("Hintergrundvideo konnte nicht gestartet werden:", error);
  });

  // --------------------------------------------------
  // Einsteller
  // --------------------------------------------------

  const controls = document.createElement("div");

  Object.assign(controls.style, {
    display: "flex",
    flexDirection: "column",
    gap: "14px",
    minWidth: "220px",
  });

  function addSlider(title, key, min, max, step, factor = 1) {
    const wrapper = document.createElement("label");

    const heading = document.createElement("div");
    heading.textContent = title;

    const slider = document.createElement("input");
    slider.type = "range";
    slider.min = min;
    slider.max = max;
    slider.step = step;
    slider.value = config[key] * factor;

    const value = document.createElement("span");

    function update() {
      config[key] = Number(slider.value) / factor;

      value.textContent = `${slider.value} %`;
      updatePreview();
      notifyChange();
    }

    slider.addEventListener("input", update);

    wrapper.append(heading, slider, value);
    controls.appendChild(wrapper);

    update();
  }

  function updatePreview() {
    watermark.style.width = `${config.width}%`;
    watermark.style.opacity = config.opacity;
    watermark.style.left = `${config.x}%`;
    watermark.style.top = `${config.y}%`;
  }

  function notifyChange() {
    container.dispatchEvent(
      new CustomEvent("watermarkchange", {
        detail: { ...config },
      }),
    );
  }

  addSlider("Größe", "width", 1, 50, 1);
  addSlider("Deckkraft", "opacity", 0, 100, 1, 100);
  addSlider("Horizontal", "x", 0, 100, 1);
  addSlider("Vertikal", "y", 0, 100, 1);

  // --------------------------------------------------
  // Drag & Drop
  // --------------------------------------------------

  let dragging = false;

  watermark.addEventListener("pointerdown", (event) => {
    event.preventDefault();

    dragging = true;
    watermark.setPointerCapture(event.pointerId);
  });

  watermark.addEventListener("pointermove", (event) => {
    if (!dragging) return;

    const rect = preview.getBoundingClientRect();

    config.x = Math.max(
      0,
      Math.min(100, ((event.clientX - rect.left) / rect.width) * 100),
    );

    config.y = Math.max(
      0,
      Math.min(100, ((event.clientY - rect.top) / rect.height) * 100),
    );

    updatePreview();
    notifyChange();
  });

  watermark.addEventListener("pointerup", () => {
    dragging = false;
  });

  watermark.addEventListener("pointercancel", () => {
    dragging = false;
  });

  // --------------------------------------------------
  // Zusammenbauen
  // --------------------------------------------------

  container.append(preview, controls);
  const saveButton = document.createElement("button");
  saveButton.type = "button";
  saveButton.className = "button-primary";

  saveButton.textContent = "Watermark speichern";

  saveButton.addEventListener("click", async () => {
    console.log("Watermark-Konfiguration:", JSON.stringify(config, null, 2));

    saveButton.disabled = true;
    saveButton.textContent = "Speichere ...";

    const body = new URLSearchParams({
      action: "hk_watermark_options",
      nonce: configData.nonce,
      widget: "watermark",
      options: JSON.stringify(config),
    });

    try {
      const response = await fetch(configData.ajaxUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body,
      });

      const result = await response.json();

      if (!result.success) {
        throw new Error(result.data || "Speichern fehlgeschlagen");
      }

      saveButton.textContent = "Gespeichert";
    } catch (error) {
      console.error(error);
      saveButton.textContent = "Fehler beim Speichern";
    } finally {
      saveButton.disabled = false;
    }
  });

  controls.appendChild(saveButton);
});
