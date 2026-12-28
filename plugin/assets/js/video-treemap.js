import layoutVideos from "./modules/layoutvideos.js";
import { createPlaybuttonSVG } from "./modules/playbutton-generator-svg.js";
import HolzVideoplayer from "./modules/holzvideoplayer.js";

document.addEventListener("DOMContentLoaded", () => {
  const container = document.querySelector(".hk-mediathek");
  if (!container) return;

  let playersettings = {};

  try {
    playersettings = JSON.parse(container.dataset.playersettings || "{}");
  } catch (error) {
    console.error("Ungültige Player-Einstellungen:", error);
  }
  console.log(playersettings.svgplaybutton, playersettings.watermark);
  const svgPlaybuttonSettings = playersettings.svgplaybutton;
  const breakpoint = parseInt(container.dataset.breakpoint, 10) || 2500;
  const videos = [];
  container.querySelectorAll(".hk-mediathek-item").forEach((item) => {
    const preview = item.querySelector(".hk-mediathek-preview");
    if (!preview) return;

    const video = {
      id: preview.dataset.id,
      video_url: preview.dataset.videourl,
      poster_url: preview.dataset.posterurl,
      ratio: parseFloat(preview.dataset.ratio) || 1,
      element: item,
    };

    // Artikel zunächst von bisherigen Player-Inhalten befreien
    preview.replaceChildren();

    preview.addEventListener(
      "click",
      () => {
        const player = new HolzVideoplayer(
          video.video_url,
          video.poster_url,
          playersettings.svgplaybutton || {},
          playersettings.watermark || {},
        );
        // Player an die Größe der Videowall-Kachel anpassen
        Object.assign(player.element.style, {
          position: "relative",
          width: "100%",
          height: "100%",
          maxWidth: "none",
          overflow: "hidden",
          boxSizing: "border-box",
        });

        // Video füllt die Kachel und wird bei Bedarf beschnitten
        if (player.video) {
          Object.assign(player.video.style, {
            width: "100%",
            height: "100%",
            objectFit: "cover",
          });
        }

        // Poster ebenfalls auf die Kachelgröße bringen
        Object.assign(player.wrapper.style, {
          position: "absolute",
          inset: "0",
          width: "100%",
          height: "100%",
        });

        Object.assign(player.poster.style, {
          width: "100%",
          height: "100%",
          objectFit: "cover",
        });
        preview.replaceChildren(player.element);

        if (player.video) {
          player.video.style.display = "block";
          player.wrapper.style.display = "none";

          player.video.play().catch((error) => {
            console.warn("Video konnte nicht gestartet werden:", error);
            player.wrapper.style.display = "block";
            player.video.style.display = "none";
          });
        }
      },
      { once: true },
    );
    // Ausschließlich das Poster erzeugen
    const poster = document.createElement("img");
    poster.className = "hk-video-poster";
    poster.src = video.poster_url;
    poster.alt = "";
    poster.loading = "lazy";

    // Videodaten für die spätere Klickbehandlung
    poster.dataset.videoId = video.id;
    poster.dataset.videoUrl = video.video_url;
    poster.dataset.ratio = video.ratio;

    preview.appendChild(poster);

    const playbutton = document.createElement("div");
    playbutton.className = "hk-mediathek-playbutton";

    playbutton.innerHTML = createPlaybuttonSVG(svgPlaybuttonSettings || {});

    preview.appendChild(playbutton);

    Object.assign(item.style, {
      position: "absolute",
      overflow: "hidden",
    });

    videos.push(video);
  });

  if (!videos.length) return;

  const settings = {
    gap: 4,
    targetHeight: 180,
  };

  function renderWall() {
    const width = container.clientWidth;
    if (!width) return;

    // Zielhöhe abhängig von der verfügbaren Breite
    const targetHeight = Math.max(110, Math.min(180, width / 5));

    const height = layoutVideos(
      videos,
      width,
      settings.gap,
      targetHeight,
      breakpoint,
    );

    container.style.height = `${height}px`;
  }

  renderWall();

  const observer = new ResizeObserver(renderWall);
  observer.observe(container);
});
