const elements = [
    ...document.querySelectorAll(
        'script[id^="wp-script-module-data-"]'
    )
];

console.log(
    "WordPress-Modul-Datenelemente:",
    elements.map(el => ({
        id: el.id,
        content: el.textContent
    }))
);
import HolzPlayer from './modules/makingofplayer.js'
const dataElement = document.getElementById(
    'wp-script-module-data-hk-makingof-player'
);

let hkMakingOf = {};

if (dataElement instanceof HTMLScriptElement) {
    try {
        hkMakingOf = JSON.parse(dataElement.textContent);
    } catch (error) {
        console.error('hkMakingOf: JSON konnte nicht gelesen werden', error);
    }
}

console.log('hkMakingOf:', hkMakingOf);


document.addEventListener("DOMContentLoaded", () => {
  const selector =
    ".hk-making-of-list-preview, .hk-making-of, .hk-mediathek-preview";

  document.querySelectorAll(selector).forEach((element) => {
    
    // Keine doppelte Initialisierung
    if (element.dataset.playerInitialized === "true") {
      return;
    }

    const videoUrl = element.dataset.videoUrl;
    const posterUrl = element.dataset.posterUrl;

    if (!videoUrl || !posterUrl) {
      element.textContent = "Noch keine Videovorschau verfügbar.";
      return;
    }
    console.log(typeof window.hkMakingOf);
    const videoPlayer = new HolzPlayer(
      videoUrl,
      posterUrl,
      hkMakingOf?.svgplaybutton,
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



