document.addEventListener("DOMContentLoaded", () => {
 function layoutVideos(videos, width, gap = 4, targetHeight = 180) {
  const rows = [];
  let row = [];
  let ratioSum = 0;

  // Videos zunächst in ihrer ursprünglichen Reihenfolge verteilen
  videos.forEach(video => {
    const ratio = video.ratio || 1;

    const currentHeight =
      (width - gap * Math.max(0, row.length - 1)) /
      (ratioSum || 1);

    const nextHeight =
      (width - gap * row.length) /
      (ratioSum + ratio);

    if (row.length && currentHeight < targetHeight * 1.15 &&
        nextHeight < targetHeight * 0.85) {
      rows.push(row);
      row = [];
      ratioSum = 0;
    }

    row.push(video);
    ratioSum += ratio;
  });

  if (row.length) rows.push(row);

  let top = 0;

  rows.forEach((row, index) => {
    const availableWidth = width - gap * (row.length - 1);
    const totalRatio = row.reduce((sum, video) => sum + video.ratio, 0);
    const height = availableWidth / totalRatio;

    let left = 0;

    row.forEach(video => {
      const itemWidth = height * video.ratio;

      Object.assign(video.element.style, {
        left: `${left}px`,
        top: `${top}px`,
        width: `${itemWidth}px`,
        height: `${height}px`
      });

      left += itemWidth + gap;
    });

    top += height + gap;
  });

  return top - gap;
}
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
      value: 1,
    });
  });

  if (!videos.length) return;

  const settings = {
    columns: 5,
    gap: 4,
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
      overflow: "hidden",
    });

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

    item.appendChild(poster);
    wall.appendChild(item);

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

    const height = layoutVideos(videos, width, settings.gap);
    wall.style.height = `${height}px`;
  }

  renderWall();

  // Bei Änderungen der verfügbaren Breite neu berechnen
  const observer = new ResizeObserver(renderWall);
  observer.observe(container);
});
