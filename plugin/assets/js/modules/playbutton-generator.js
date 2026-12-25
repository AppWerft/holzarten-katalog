import { createPlaybuttonSVG } from "./playbutton-generator-svg.js";
export class PlaybuttonGenerator {
  static defaults = {
    size: 100,
    background: "#222222",
    backgroundOpacity: 0.8,
    iconColor: "#ffffff",
    iconScale: 0.55,
    cornerRadius: 5,
    ringColor: "#ffffff",
    ringWidth: 1,
    iconRatio: 1,
  };

  static MAXSIZE = 150;

  constructor(config = {}) {
    this.options = {
      ...PlaybuttonGenerator.defaults,
      ...(config.settings || {}),
    };

    this.editor = config.editor === true;
    this.ajaxUrl = config.ajaxUrl;
    this.backgroundVideo = config.background || null;
    this.nonce = config.nonce;
    this.widget = config.widget;
    this.onChange = config.onChange;

    if (this.editor) {
      this.container = config.container;
      this.initializeEditor(config);
      if (!this.container) {
        throw new Error(
          "PlaybuttonGenerator: Editor benötigt einen Container.",
        );
      }
    }
  }
  initializeBackground() {
    if (!this.backgroundVideo) return;

    const video = document.createElement("video");

    video.src = this.backgroundVideo;
    video.autoplay = true;
    video.muted = true;
    video.loop = true;
    video.playsInline = true;

    Object.assign(video.style, {
      position: "absolute",
      inset: "0",
      width: "100%",
      height: "100%",
      objectFit: "cover",
      pointerEvents: "none",
      zIndex: "0",
    });

    this.container.style.position = "relative";
    this.container.style.overflow = "hidden";

    this.container.appendChild(video);

    video.play().catch(() => {});
  }
  initializeEditor(config = {}) {
    // Wrapper
    this.wrapper = this.getWrapper();
    this.container.after(this.wrapper);

    // Linker SVG-Block: feste Breite
    this.container.style.flex = `0 0 ${PlaybuttonGenerator.MAXSIZE}px`;
    this.container.style.display = "flex";
    this.container.style.alignItems = "center";
    this.container.style.justifyContent = "center";

    /* this.container.style.width = PlaybuttonGenerator.MAXSIZE + "px";
    this.container.style.height = PlaybuttonGenerator.MAXSIZE + "px";
   */
    if (this.backgroundVideo) {
      this.container.style.flex = "1 1 auto";
      this.container.style.width = "100%";
      this.container.style.height = "auto";
      this.container.style.aspectRatio = "16 / 9";
    } else {
      this.container.style.flex = `0 0 ${PlaybuttonGenerator.MAXSIZE}px`;
      this.container.style.width = PlaybuttonGenerator.MAXSIZE + "px";
      this.container.style.height = PlaybuttonGenerator.MAXSIZE + "px";
    }
    this.container.style.boxSizing = "border-box";
    if (!!config.canvasbackground)
      this.container.style.backgroundImage = `url("${config.canvasbackground}")`;
    this.wrapper.appendChild(this.container);

    // Slider-Tabelle
    this.sliderContainer = document.createElement("div");
    this.sliderContainer.innerHTML = this.getSliderTable();
    this.wrapper.appendChild(this.sliderContainer);
    // Farbpicker
    this.controls = document.createElement("div");
    this.wrapper.appendChild(this.controls);
    this.colorInput = this.getColorpicker();
    this.controls.appendChild(this.colorInput);
    this.colorInput.jscolor = new JSColor(this.colorInput, {
      smartPosition: false,
      position: "left",
      closeButton: true,
      closeText: "Schließen",
      buttonColor: "blue",
      format: "rgba",
      //   hideOnLeave:false,
      width: 150,
      onChange: () => {
        console.log("onClose");
        // Persistierung via Ajax:
        this.save();
      },
    });
    // SVG initialisieren
    this.container.replaceChildren();

    this.initializeBackground();

    const svg = this.create();
    svg.style.position = "relative";
    svg.style.zIndex = "1";

    this.container.appendChild(svg);

    // Rechtsklick auf SVG-Element
    this.container.addEventListener("contextmenu", (event) => {
      event.preventDefault();
      const element = event.target.closest("[data-color-part]");
      if (!element || !this.container.contains(element)) {
        return;
      }
      this.activeColorOption = element.dataset.colorPart;
      // Walking Ants

      // Farbpicker
      const color = this.options[this.activeColorOption];
      this.colorInput.jscolor.fromString(color || "#ffffff");
      this.colorInput.jscolor.show();
    });
    // Farbänderung
    this.colorInput.addEventListener("input", () => {
      if (!this.activeColorOption) return;
      this.setOption(this.activeColorOption, this.colorInput.value);
    });
    // Slider-Änderung
    this.sliderContainer.addEventListener("input", (event) => {
      const input = event.target.closest('input[type="range"]');
      if (!input) return;
      const option = input.dataset.option;
      let value = Number(input.value);
      if (option === "iconScale") {
        value /= 100;
      }
      this.setOption(option, value);
    });
    // Slider losgelassen: Speichern
    this.sliderContainer.addEventListener("change", (event) => {
      const input = event.target.closest('input[type="range"]');
      if (input) this.save();
    });

    this.updateSliderValues();
    this.load();
  }

  // --------------------------------------------------
  // Wrapper
  // --------------------------------------------------

  getWrapper() {
    const wrapper = document.createElement("div");

    wrapper.style.display = "flex";
    wrapper.style.alignItems = "flex-start";
    wrapper.style.gap = "16px";

    return wrapper;
  }
  create() {
    const template = document.createElement("template");
    template.innerHTML = this.render().trim();

    return template.content.firstElementChild;
  }
  // --------------------------------------------------
  // Slider-Tabelle
  // --------------------------------------------------

  getSliderTable() {
    const sliders = [
      // Text, Handle, Option, Min, Max, Default, Step
      ["Relative Dreiecksgröße", "reltrianglesize", "iconScale", 0, 100, 70, 1],
      ["Ringdicke", "ringdicke", "ringWidth", 0, 10, 1, 1],
      // Ratio des Dreiecks
      // (Verhältnis senkrechter Kante zu beiden anderen Kanten)
      ["iconRatio", "iconratio", "iconRatio", 0.7, 1.5, 0.9, 0.1],

      [
        "Gesamtgröße",
        "totalsize",
        "size",
        50,
        PlaybuttonGenerator.MAXSIZE,
        100,
        5,
      ],
    ];

    return `
            <table class="hk-playbutton-sliders">
                ${sliders
                  .map(
                    ([text, handle, option, min, max, value, step]) => `
                    <tr>
                        <td>${text}</td>
                        <td>
                            <input
                                type="range"
                                name="${handle}"
                                data-option="${option}"
                                value="${value}"
                                min="${min}"
                                max="${max}"
                                step="${step}"
                            >
                        </td>
                        <td>
                            <span data-slider-value="${option}">${value}</span>
                        </td>
                    </tr>
                `,
                  )
                  .join("")}
        <tr><td colspan=2><br><i>Rechter Mausklick über die Segmente des Playbuttons (Dreieck, Füllkreis oder Umrandungskreis) öffnet Farbwähler</td></tr>
            </table>
        `;
  }

  updateSliderValues() {
    const values = {
      iconScale: this.options.iconScale * 100,
      ringWidth: this.options.ringWidth,
      size: this.options.size,
      iconRatio: this.options.iconRatio,
    };

    Object.entries(values).forEach(([option, value]) => {
      const input = this.sliderContainer.querySelector(
        `[data-option="${option}"]`,
      );

      if (input) {
        input.value = value;
      }

      const output = this.sliderContainer.querySelector(
        `[data-slider-value="${option}"]`,
      );

      if (output) {
        output.textContent =
          option === "iconScale" ? `${Math.round(Number(value))}%` : value;
      }
    });
  }

  // --------------------------------------------------
  // Farbpicker
  // --------------------------------------------------

  getColorpicker() {
    const colorInput = document.createElement("input");

    colorInput.value = this.options.background;

    colorInput.style.width = "1px";
    colorInput.style.height = "1px";
    colorInput.style.opacity = "0";
    colorInput.style.padding = "0";
    colorInput.style.border = "0";

    return colorInput;
  }

  // --------------------------------------------------
  // AJAX
  // --------------------------------------------------

  async load() {
    if (!this.widget) return;
    const params = new URLSearchParams({
      action: "hk_widget_options",
      nonce: this.nonce,
      widget: this.widget,
    });

    const url = `${this.ajaxUrl}?${params}`;
    const response = await fetch(url);
    const result = await response.json();
    if (result.success) {
      this.setOptions(result.data);
    }
    return result;
  }

  async save() {
    const data = new URLSearchParams();

    data.append("action", "hk_widget_options");
    data.append("nonce", this.nonce);
    data.append("widget", this.widget);
    data.append("options", JSON.stringify(this.getOptions()));
    console.log("SAVE – this.options:", this.options);
    console.log("SAVE – getOptions():", this.getOptions());
    console.log("SAVE – JSON:", JSON.stringify(this.getOptions()));
    const response = await fetch(this.ajaxUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: data,
    });

    const result = await response.json();
    console.log(result);

    return result;
  }

  // --------------------------------------------------
  // Optionen
  // --------------------------------------------------
  setOption(key, value) {
    this.options[key] = value;

    this.container.replaceChildren();

    this.initializeBackground();

    const svg = this.create();
    svg.style.position = "relative";
    svg.style.zIndex = "1";

    this.container.appendChild(svg);

    this.updateSliderValues();

    if (typeof this.onChange === "function") {
      this.onChange(this.getOptions());
    }
  }

  setOptions(options) {
    Object.assign(this.options, options);

    this.container.replaceChildren();

    this.initializeBackground();

    const svg = this.create();
    svg.style.position = "relative";
    svg.style.zIndex = "1";

    this.container.appendChild(svg);

    this.updateSliderValues();

    if (typeof this.onChange === "function") {
      this.onChange(this.getOptions());
    }
  }
  getOptions() {
    return { ...this.options };
  }

  // --------------------------------------------------
  // SVG-Rendering
  // --------------------------------------------------

  render() {
    return createPlaybuttonSVG(this.options);
  }
}
export default PlaybuttonGenerator;
