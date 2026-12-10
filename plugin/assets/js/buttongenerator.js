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

    return 'data:image/svg+xml;base64,' +
        btoa(unescape(encodeURIComponent(svgString)));
}