function createPlaybutton({
    fillColor1 = '#ffffff',
    fillColor2 = '#d97706',
    lineColor1 = '#333333',
    lineColor2 = '#713f12'
} = {}) {

    const svg = d3.create('svg')
        .attr('xmlns', 'http://www.w3.org/2000/svg')
        .attr('viewBox', '0 0 100 100');

    svg.append('circle')
        .attr('cx', 50)
        .attr('cy', 50)
        .attr('r', 40)
        .attr('fill', fillColor1)
        .attr('stroke', lineColor1)
        .attr('stroke-width', 3);

    svg.append('path')
        .attr('d', 'M42,30 L72,50 L42,70 Z')
        .attr('fill', fillColor2)
        .attr('stroke', lineColor2)
        .attr('stroke-width', 3)
        .attr('stroke-linejoin', 'round');

    const svgString = new XMLSerializer()
        .serializeToString(svg.node());



    const radius = 40;
    const scale = triangleScale ?? 0.8;

    const triangleRadius = radius * scale;

    const points = d3.range(3).map(i => {
        const angle = -Math.PI / 2 + i * 2 * Math.PI / 3;

        return [
            50 + triangleRadius * Math.cos(angle),
            50 + triangleRadius * Math.sin(angle)
        ];
    });

    const trianglePath = d3.line()(points) + 'Z';




    return 'data:image/svg+xml;base64,' +
        btoa(unescape(encodeURIComponent(svgString)));
}

/*
const playbuttonUrl = createPlaybutton({
    fillColor1: 'none',
    fillColor2: '#ffffff',
    lineColor1: 'none',
    lineColor2: '#333333'
});

setButtonUrl(playbuttonUrl);
*/