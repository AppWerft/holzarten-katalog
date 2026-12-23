import layoutVideos from "./modules/layoutvideos.js";
//import PlaybuttonGenerator from "./modules/playbutton-generator";

document.addEventListener("DOMContentLoaded", () => {
  const container = document.querySelector(".hk-mediathek");
  if (!container) return;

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
/*
    const generator = new PlaybuttonGenerator({
      settings: window.hkPlaybuttonSettings || {},
    });

    playbutton.innerHTML = generator.render();

    preview.appendChild(playbutton);*/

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

    const height = layoutVideos(
      videos,
      width,
      settings.gap,
      settings.targetHeight,
    );

    container.style.height = `${height}px`;
  }

  renderWall();

  const observer = new ResizeObserver(renderWall);
  observer.observe(container);
});
