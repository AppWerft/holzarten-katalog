document.addEventListener("DOMContentLoaded", () => {
  const container = document.querySelector(".hk-mediathek");
  if (!container) return;

  const videos = [];

  container.querySelectorAll(".hk-mediathek-preview").forEach((v) => {
    videos.push({
      video_url: v.dataset.videourl,
      id: v.dataset.id,
      poster_url: v.dataset.posterurl,
      width: parseFloat(v.dataset.width),
      height: parseFloat(v.dataset.height),
      ratio: parseFloat(v.dataset.width) / parseFloat(v.dataset.height),
      value: 1
    });
  });

  if (!videos.length) return;

  const settings = {
    columns: 5,
    gap: 4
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
    const item = document.createElement("div");
    item.className = "hk-video-item";

    Object.assign(item.style, {
      position: "absolute",
      overflow: "hidden"
    });

    const poster = document.createElement("img");
    poster.src = video.poster_url;
    poster.alt = "";
    poster.loading = "lazy";

    Object.assign(poster.style, {
      display: "block",
      width: "100%",
      height: "100%",
      objectFit: "cover"
    });

    item.appendChild(poster);
    wall.appendChild(item);

    video.element = item;
  });

  // D3-Treemap
  const root = d3.hierarchy({
    children: videos
  })
  .sum(d => d.value)
  .sort((a, b) => b.value - a.value);

  const treemap = d3.treemap()
    .tile(d3.treemapSquarify)
    .paddingInner(settings.gap)
    .round(true);

  function renderWall() {
    const width = wall.clientWidth;
    if (!width) return;

    const columns = Math.min(settings.columns, videos.length);
    const rows = Math.ceil(videos.length / columns);

    const tileSize = width / columns;
    const height = rows * tileSize;

    wall.style.height = `${height}px`;

    treemap.size([width, height])(root);

    root.leaves().forEach((leaf) => {
      const item = leaf.data.element;

      Object.assign(item.style, {
        left: `${leaf.x0}px`,
        top: `${leaf.y0}px`,
        width: `${leaf.x1 - leaf.x0}px`,
        height: `${leaf.y1 - leaf.y0}px`
      });
    });
  }

  renderWall();

  // Bei Änderungen der verfügbaren Breite neu berechnen
  const observer = new ResizeObserver(renderWall);
  observer.observe(container);
});