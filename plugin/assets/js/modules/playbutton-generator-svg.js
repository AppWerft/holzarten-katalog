export function createPlaybuttonSVG(options = {}, editor = false) {
  const settings = {
    size: 100,
    background: "#222222",
    backgroundOpacity: 0.8,
    iconColor: "#ffffff",
    iconScale: 0.55,
    cornerRadius: 5,
    ringColor: "#ffffff",
    ringWidth: 1,
    iconRatio: 1,
    ...options,
  };

  const {
    size,
    background,
    backgroundOpacity,
    iconColor,
    iconScale,
    cornerRadius,
    ringColor,
    ringWidth,
    iconRatio,
  } = settings;

  const padding = Math.ceil(ringWidth / 2) + 1;
  const svgSize = size + padding * 2;

  const center = svgSize / 2;
  const radius = size / 2;

  const triangleWidth = size * iconScale;
  const triangleHeight = triangleWidth * iconRatio;

  // Dreieck
  const getTriangle = () => {
    const x = center - triangleWidth * 0.35;
    const y = center - triangleHeight / 2;

    const r = Math.min(cornerRadius, triangleHeight / 4, triangleWidth / 4);

    const leftTop = { x, y };
    const right = { x: x + triangleWidth, y: center };
    const leftBottom = { x, y: y + triangleHeight };

    const point = (a, b, distance) => {
      const length = Math.hypot(b.x - a.x, b.y - a.y);

      const factor = distance / length;

      return {
        x: a.x + (b.x - a.x) * factor,
        y: a.y + (b.y - a.y) * factor,
      };
    };

    const topStart = point(leftTop, right, r);
    const topEnd = point(right, leftTop, r);
    const bottomStart = point(right, leftBottom, r);
    const bottomEnd = point(leftBottom, right, r);
    const leftStart = point(leftBottom, leftTop, r);
    const leftEnd = point(leftTop, leftBottom, r);

    return `
                <path
                   style="${editor ? "cursor: crosshair" : ""}"
                    d="
                        M ${topStart.x} ${topStart.y}
                        L ${topEnd.x} ${topEnd.y}
                        Q ${right.x} ${right.y} ${bottomStart.x} ${bottomStart.y}
                        L ${bottomEnd.x} ${bottomEnd.y}
                        Q ${leftBottom.x} ${leftBottom.y} ${leftStart.x} ${leftStart.y}
                        L ${leftEnd.x} ${leftEnd.y}
                        Q ${leftTop.x} ${leftTop.y} ${topStart.x} ${topStart.y}
                        Z
                    "
                    fill="${iconColor}"
                    data-color-part="iconColor"
                >
                    <title>Dreieck: Rechtsklick öffnet den Farbpicker</title>
                </path>
            `;
  };

  // Hintergrundkreis
  const getFüllkreis = () => `
            <circle
               style="${editor ? "cursor: crosshair" : ""}"
                data-color-part="background"
                cx="${center}"
                cy="${center}"
                r="${radius}"
                fill="${background}"
                fill-opacity="${backgroundOpacity}"
            >
                <title>Füllkreis: Rechtsklick öffnet den Farbpicker</title>
            </circle>
        `;

  // Unsichtbarer, größerer Klickbereich für den Außenring
  const getRingHitArea = () => `
            <circle
                data-color-part="ringColor"
                cx="${center}"
                cy="${center}"
                r="${radius}"
                fill="none"
                stroke="transparent"
                stroke-width="12"
                pointer-events="stroke"
               style="${editor ? "cursor: crosshair" : ""}"
            >
                <title>Außenring: Rechtsklick öffnet den Farbpicker</title>
            </circle>
        `;

  // Sichtbarer Außenring
  const getAußenring = () => `
            <circle
                cx="${center}"
                cy="${center}"
                r="${radius}"
                fill="none"
                stroke="${ringColor}"
                stroke-width="${ringWidth}"
                pointer-events="none"
            />
        `;

  return `
            <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 ${svgSize} ${svgSize}"
                width="${svgSize}"
                height="${svgSize}"
            >
                ${getFüllkreis()}
                ${getRingHitArea()}
                ${getAußenring()}
                ${getTriangle()}
            </svg>
        `;
}
