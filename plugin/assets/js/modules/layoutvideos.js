export default function layoutVideos(
  videos,
  width,
  gap = 4,
  targetHeight = 180,
) {
  if (!videos.length || !width) return 0;

  const rows = [];
  let row = [];
  let ratioSum = 0;

  // Optimale Zeilengruppierung über dynamische Programmierung
  const n = videos.length;
  const dp = Array(n + 1).fill(Infinity);
  const previous = Array(n + 1).fill(-1);

  dp[0] = 0;

  for (let i = 0; i < n; i++) {
    let sum = 0;

    for (let j = i; j < n; j++) {
      sum += videos[j].ratio || 1;

      const count = j - i + 1;
      const availableWidth = width - gap * (count - 1);

      if (availableWidth <= 0) break;

      const height = availableWidth / sum;


if (i === 0) {
  console.log(
    `Videos ${i}-${j}: ${count} Stück, Höhe ${height.toFixed(1)} px`
  );}

      // Kosten: Abweichung von der gewünschten Zeilenhöhe
      const heightCost = Math.pow(Math.log(height / targetHeight), 2);

      const rowPenalty = 0.8;

      const cost = heightCost + rowPenalty;

      if (dp[i] + cost < dp[j + 1]) {
        dp[j + 1] = dp[i] + cost;
        previous[j + 1] = i;
      }
    }
  }

  // Zeilen rekonstruieren
  let end = n;

  while (end > 0) {
    const start = previous[end];

    rows.unshift(videos.slice(start, end));
    end = start;
    console.log(
      "Layout-Zeilen:",
      rows.map((row) => row.map((video) => video.ratio)),
    );
  }

  // Kacheln positionieren

  console.log("Containerbreite:", width);
  let top = 0;

  rows.forEach((row) => {
    const totalRatio = row.reduce((sum, video) => sum + (video.ratio || 1), 0);

    const availableWidth = width - gap * (row.length - 1);
    const height = availableWidth / totalRatio;

    let left = 0;

    row.forEach((video) => {
      const itemWidth = height * (video.ratio || 1);

      Object.assign(video.element.style, {
        left: `${left}px`,
        top: `${top}px`,
        width: `${itemWidth}px`,
        height: `${height}px`,
      });

      left += itemWidth + gap;
    });

    top += height + gap;
  });

  return top - gap;
}
