import layoutVideos from "./modules/layoutvideos";

document.addEventListener("DOMContentLoaded", () => {
  const container = document.querySelector(".hk-mediathek");
  if (!container) return;

  const videos = [];

  container.querySelectorAll(".hk-mediathek-preview").forEach((v) => {
    videos.push({
      video_url: v.dataset.videourl,
      id: v.dataset.id,
      poster_url: v.dataset.posterurl,
      ratio: parseFloat(v.dataset.width) / parseFloat(v.dataset.height),
      value: 1,
    });
  });

  container.querySelector("#hk-preview-placeholder")?.remove();
  if (!videos.length) return;

  const settings = {
    gap: 4,
    targetHeight: 180,
  };

  // Mosaik-Container
  const wall = document.createElement("div");
  wall.className = "hk-video-wall";
  wall.style.position = "relative";
  wall.style.width = "100%";
  wall.style.overflow = "hidden";

  container.appendChild(wall);

  // Kacheln und Poster erzeugen
  videos.forEach((video) => {
    const item = container.querySelector(
      `.hk-mediathek-item[data-video-id="${CSS.escape(video.id)}"]`,
    );

    if (!item) return;

    const preview = item.querySelector(".hk-mediathek-preview");

    const poster = document.createElement("img");
    poster.src = video.poster_url;
    poster.alt = "";
    poster.loading = "lazy";

    Object.assign(poster.style, {
      display: "block",
      width: "100%",
      height: "100%",
      objectFit: "cover",
    });

    preview.appendChild(poster);

    Object.assign(item.style, {
      position: "absolute",
      overflow: "hidden",
    });

    video.element = item;
  });

  // D3-Treemap
  const root = d3
    .hierarchy({
      children: videos,
    })
    .sum((d) => d.value)
    .sort((a, b) => b.value - a.value);

  const treemap = d3
    .treemap()
    .tile(d3.treemapSquarify)
    .paddingInner(settings.gap)
    .round(true);

  function renderWall() {
    const width = wall.clientWidth;
    if (!width) return;

    const height = layoutVideos(
      videos,
      width,
      settings.gap,
      settings.targetHeight,
    );

    wall.style.height = `${height}px`;
  }

  renderWall();

  // Bei Änderungen der verfügbaren Breite neu berechnen
  const observer = new ResizeObserver(renderWall);
  observer.observe(container);
});
