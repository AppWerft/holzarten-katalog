L.Control.MultiImageMarkerEditor = L.Control.extend({
  options: {
    position: "topright",

    multiimage: {
      fillColor: "#bbbbbb",
      fillOpacity: 0.8,
      strokeColor: "#ffffff",
      strokeOpacity: 1,
      ringSize: 100,
    },

    nichtfundort: {
      fillColor: "#5555ff",
      radius: 10,
      weight: 1,
      opacity: 0.7,
    },
  },

  onSave: function (settings) {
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

        console.log("Marker-Einstellungen gespeichert:", result.data);
      })
      .catch((error) => {
        console.error("Speichern fehlgeschlagen:", error);
      });
  },

  onAdd: function (map) {
    const getOptionData = (input) => {
      const option = input.dataset.option;
      if (!option) return null;

      const value = input.type === "range" ? Number(input.value) : input.value;

      let group;
      let key;

      if (option.startsWith("nichtfundort")) {
        group = "nichtfundort";
        key = option.replace("nichtfundort", "");
        key = key.charAt(0).toLowerCase() + key.slice(1);
      } else {
        group = "multiimage";
        key = option;
      }

      return { group, option: key, value };
    };
    const container = L.DomUtil.create("div", "leaflet-control-mi-editor");
    container.style.backgroundColor = "white";
    L.DomEvent.disableClickPropagation(container);
    L.DomEvent.disableScrollPropagation(container);
    // Standardwerte und gespeicherte Einstellungen zusammenführen
    this.options.multiimage = {
      ...L.Control.MultiImageMarkerEditor.prototype.options.multiimage,
      ...(this.options.multiimage || {}),
    };

    this.options.nichtfundort = {
      ...L.Control.MultiImageMarkerEditor.prototype.options.nichtfundort,
      ...(this.options.nichtfundort || {}),
    };
    this._render(container);

    // Live-Aktualisierung
    container.addEventListener("input", (event) => {
      const data = getOptionData(event.target);
      if (!data) return;
      this.options[data.group][data.option] = data.value;
      this.options.onChange?.(data);
    });

    // Persistieren nach Abschluss der Eingabe
    container.addEventListener("change", (event) => {
      const data = getOptionData(event.target);
      if (!data) return;
      this.options[data.group][data.option] = data.value;
      this.options.onSave?.({
        multiimage: { ...this.options.multiimage },
        nichtfundort: { ...this.options.nichtfundort },
      });
    });

    // Speichern
    /*container
      .querySelector(".save-button")
      .addEventListener("click", (event) => {
        event.preventDefault();

        const settings = {
          ...this.options.multiimage,
        };
        console.log(">>>SAVE BUTTON geklickt", settings);

        this.onSave(settings);
      });*/
    return container;
  },

  _render: function (container) {
    const settings = this.options;

    container.style.backgroundColor = "white";

    container.innerHTML = `
            <form>
                <div class="hk-mi-editor" 
                    style="border:1px dotted red;
                    background-color:white;
                    opacity:0.8 ">
                    <table>
                        <tr>
                            <th colspan="2">
                                Einstellung der Urnenfundortmarker
                            </th>
                        </tr>
                        <tr>
                            <td width="40%">Kreisfüllfarbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="fillColor"
                                    value="${settings.multiimage.fillColor}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Deckkraft</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="fillOpacity"
                                    min="0"
                                    max="1"
                                    step="0.05"
                                    value="${settings.multiimage.fillOpacity}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Ringfarbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="strokeColor"
                                    value="${settings.multiimage.strokeColor}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Ringdeckkraft</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="strokeOpacity"
                                    min="0"
                                    max="1"
                                    step="0.05"
                                    value="${settings.multiimage.strokeOpacity}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Gesamtgröße</td>
                            <td>
                                <input
                                    type="range"
                                    data-option="ringSize"
                                    min="50"
                                    max="200"
                                    step="5"
                                    value="${settings.multiimage.ringSize}"
                                >
                            </td>
                        </tr>
                         </table>
                        <br>
                         <table>
                         <tr>
                            <th colspan="2">
                                Einstellung der „blinden“ Fundorte
                            </th>
                        </tr>
                        <tr>
                            <td width="40%">Farbe</td>
                            <td>
                                <input
                                    type="color"
                                    data-option="nichtfundortFillColor"
                                    value="${settings.nichtfundort.fillColor}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td width="40%">Deckkraft</td>
                            <td>
                                <input
                                    type="range"
                                    min="0"
                                    max="1"
                                    step="0.1"

                                    data-option="nichtfundortOpacity"
                                    value="${settings.nichtfundort.opacity}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Radius</td>
                            <td>
                                <input
                                    type="range"
                                    min="5"
                                    max="50"
                                    step="3"
                                    data-option="nichtfundortRadius"
                                    value="${settings.nichtfundort.radius}"
                                >
                            </td>
                        </tr>
                        <tr>
                            <td>Randdicke</td>
                            <td>
                                <input
                                    type="range"
                                    min="0"
                                    max="5"
                                    step="1"
                                    data-option="nichtfundortWeight"
                                    value="${settings.nichtfundort.weight}"
                                >
                            </td>
                        </tr>
                    </table>

                    <!--<button 
                        type="button"
                        class="save-button button primary-button"
                    >
                        Einstellungen speichern
                    </button>-->
                </div>
            </form>
        `;
    console.log("Container:", container);
    console.log("Form:", container.querySelector("form"));
    console.log("Editor:", container.querySelector(".hk-mi-editor"));

    [
      container,
      container.querySelector("form"),
      container.querySelector(".hk-mi-editor"),
    ].forEach((el) => {
      console.log(
        el.tagName,
        el.className,
        getComputedStyle(el).backgroundColor,
        getComputedStyle(el).opacity,
      );
    });
  },
});

L.control.multiImageMarkerEditor = function (options) {
  return new L.Control.MultiImageMarkerEditor(options);
};
