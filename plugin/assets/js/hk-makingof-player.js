console.log("Einbindung hk-makingof-player.js");
import HolzPlayer from "./modules/holzvideoplayer.js";

const dataElement = document.getElementById(
  "wp-script-module-data-hk-makingof-player",
);

document.addEventListener("DOMContentLoaded", () => {
  const selector = ".hk-making-of-list-preview, .hk-making-of";

  document.querySelectorAll(selector).forEach((element) => {
    // Keine doppelte Initialisierung
    if (element.dataset.playerInitialized === "true") {
      return;
    }

    console.log(element.dataset)
    const settings = JSON.parse(element.dataset.settings);
    const videoUrl = element.dataset.videoUrl;
    const posterUrl = element.dataset.posterUrl;
    
    console.log(settings);

    console.log("watermark=", settings  ?.watermark);
    
    const videoPlayer = new HolzPlayer(
      videoUrl,
      posterUrl,
      settings?.svgplaybutton,
      settings?.watermark,
    );

    element.appendChild(videoPlayer.element);
    element.dataset.playerInitialized = "true";
  });

  function setButtonUrl(url) {
    document.querySelectorAll(".hk-video-playbutton").forEach((button) => {
      button.src = url;
    });
  }

  function setButtonSize(size) {
    document.querySelectorAll(".hk-video-playbutton").forEach((button) => {
      button.style.width = size + "px";
      button.style.height = size + "px";
    });
  }

  // Playbutton-Auswahl
  document
    .querySelectorAll('input[name="hk_player_settings[playbutton]"]')
    .forEach((radio) => {
      radio.addEventListener("change", function () {
        if (this.checked) {
          setButtonUrl(this.dataset.url);
        }
      });
    });

  // Playbutton-Größe
  document
    .querySelectorAll('input[name="hk_player_settings[playbutton_size]"]')
    .forEach((slider) => {
      slider.addEventListener("input", function () {
        setButtonSize(this.value);
      });
    });
});
