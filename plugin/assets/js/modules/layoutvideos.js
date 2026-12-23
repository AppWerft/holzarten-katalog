export default function layoutVideos(
  videos,
  width,
  gap = 4,
  targetHeight = 180,
) {
  if (!videos.length || !width) return 0;

  const n = videos.length;

  const rowCount = Math.min(n, Math.max(1, Math.ceil(1400 / width)));

  const rows = [];

  let start = 0;

  for (let i = 0; i < rowCount; i++) {
    const remaining = n - start;
    const remainingRows = rowCount - i;
    const size = Math.ceil(remaining / remainingRows);

    rows.push(videos.slice(start, start + size));
    start += size;
  }

  let top = 0;

  rows.forEach((row) => {
    const totalRatio = row.reduce(
      (sum, video) => sum + (video.ratio || 1),
      0
    );

    const availableWidth = width - gap * (row.length - 1);
    const height = availableWidth / totalRatio;

    // Einheitliche Playbutton-Größe für diese Reihe
    const playbuttonSize = height * 0.45;

    let left = 0;

    row.forEach((video) => {
      const itemWidth = height * (video.ratio || 1);

      Object.assign(video.element.style, {
        position: "absolute",
        left: `${left}px`,
        top: `${top}px`,
        width: `${itemWidth}px`,
        height: `${height}px`,
      });

      const playbutton = video.element.querySelector(
        ".hk-mediathek-playbutton"
      );

      if (playbutton) {
        playbutton.style.width = `${playbuttonSize}px`;
        playbutton.style.height = `${playbuttonSize}px`;
      }

      left += itemWidth + gap;
    });

    top += height + gap;
  });

  return top - gap;
}