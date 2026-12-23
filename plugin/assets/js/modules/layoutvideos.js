export default function layoutVideos(
  videos,
  width,
  gap = 4,
  targetHeight = 180
) {
  if (!videos.length || !width) return 0;

  const n = videos.length;

  // Vorläufig drei Zeilen, höchstens so viele wie Videos
  const rowCount = Math.min(3, n);
  const rows = [];

  let start = 0;

  for (let i = 0; i < rowCount; i++) {
    const remaining = n - start;
    const remainingRows = rowCount - i;
    const size = Math.ceil(remaining / remainingRows);

    rows.push(videos.slice(start, start + size));
    start += size;
  }

  console.log(
    "Zeilenverteilung:",
    rows.map(row => row.map(video => video.ratio))
  );

  // Kacheln positionieren
  let top = 0;

  rows.forEach(row => {
    const totalRatio = row.reduce(
      (sum, video) => sum + (video.ratio || 1),
      0
    );

    const availableWidth = width - gap * (row.length - 1);
    const height = availableWidth / totalRatio;

    let left = 0;

    row.forEach(video => {
      const itemWidth = height * (video.ratio || 1);

      Object.assign(video.element.style, {
        position: "absolute",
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