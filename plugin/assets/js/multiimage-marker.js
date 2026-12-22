L.MultiImageMarker = L.Marker.extend({

    options: {
        size: 90,
        fillColor: '#ffffff',
        fillOpacity: 0.8,
        strokeWidth: 1,
        strokeColor: '#ffffff',
        maxImages: 30,
        className: 'multi-image-marker'
    },

    initialize: function (latlng, images, options) {
        this._svgId = 'hk-mi-' + L.stamp(this);

        L.setOptions(this, options);
        this._images = images;
        const icon = this._createIcon();

        L.Marker.prototype.initialize.call(this, latlng, {
            ...this.options,
            icon: icon
        });
    },

    _createIcon: function () {

        const scale = (this.options.ringSize ?? 100) / 100;
        const svgSize = this.options.size * Math.max(1, scale);

        const svg = this._createSVG();

        return L.divIcon({
            html: svg,
            className: this.options.className,
            iconSize: [svgSize, svgSize],
            iconAnchor: [
                svgSize / 2,
                svgSize / 2
            ]
        });
    },  


    _createSVG: function () {
        const images = this._images.slice(0, this.options.maxImages);

        const size = this.options.size;
        const center = size / 2;

        const scale = (this.options.ringSize ?? 100) / 100;

        // SVG-Fläche an die Skalierung anpassen
        const svgSize = size * Math.max(1, scale);
        const offset = (svgSize - size) / 2;

        const svg = d3.create('svg')
            .attr('xmlns', 'http://www.w3.org/2000/svg')
            .attr('viewBox', `0 0 ${svgSize} ${svgSize}`)
            .attr('width', svgSize)
            .attr('height', svgSize);

        const group = svg.append('g')
            .attr(
                'transform',
                `translate(${offset + center * (1 - scale)}, ${offset + center * (1 - scale)}) scale(${scale})`
            );

        // Äußerer Kreis
        const outerRadius = center - this.options.strokeWidth / 2;

        group.append('circle')
            .attr('cx', center)
            .attr('cy', center)
            .attr('r', outerRadius)
            .attr('fill', this.options.fillColor)
            .attr('fill-opacity', this.options.fillOpacity)
            .attr('stroke', this.options.strokeColor)
            .attr('stroke-opacity', this.options.strokeOpacity ?? 1)
            .attr('stroke-width', this.options.strokeWidth);

        // Layout berechnen
        const layout = this._calculateLayout(images.length);

        // Gesamtes Layout auf den verfügbaren Platz skalieren
        const layoutScale = outerRadius / layout.radius;

        // Positionen und Radien skalieren und zentrieren
        const positions = layout.positions.map(position => ({
            x: center + position.x * layoutScale,
            y: center + position.y * layoutScale,
            r: position.r * layoutScale
        }));

        // Definitionen
        const defs = svg.append('defs');

        // ClipPaths
        positions.forEach((position, index) => {
            defs.append('clipPath')
                .attr('id', `${this._svgId}-${index}`)
                .append('circle')
                .attr('cx', position.x)
                .attr('cy', position.y)
                .attr('r', position.r);
        });

        // Produktbilder
        group.selectAll('image')
            .data(images)
            .enter()
            .append('image')
            .attr('href', d => d)
            .attr('x', (d, i) => positions[i].x - positions[i].r)
            .attr('y', (d, i) => positions[i].y - positions[i].r)
            .attr('width', (d, i) => positions[i].r * 2)
            .attr('height', (d, i) => positions[i].r * 2)
            .attr('preserveAspectRatio', 'xMidYMid slice')
            .attr('clip-path', (d, i) => `url(#${this._svgId}-${i})`);

        return svg.node().outerHTML;
    },

    setOption: function (event) {
        return this.setOptions({
            [event.option]: event.value
        });
    },

    setOptions: function (options) {
        L.setOptions(this, options);
        this.setIcon(this._createIcon());
        return this;
    },
    setImages: function (images) {
        this._images = images;
        this.setIcon(this._createIcon());
        return this;
    },

    _calculateLayout: function (count) {
        const data = {
            children: Array.from(
                { length: count },
                (_, i) => ({
                    id: i,
                    value: 1
                })
            )
        };
        const root = d3.hierarchy(data)
            .sum(d => d.value);
        const pack = d3.pack()
            .size([100, 100])
            .padding(2);
        pack(root);
        const result = {
            positions: root.leaves().map(d => ({
                x: d.x - root.x,
                y: d.y - root.y,
                r: d.r
            })),
            radius: root.r
        };
        return result;
    }
});
L.multiImageMarker = (latlng, images, options) => new L.MultiImageMarker(latlng, images, options);

export const MultiImageMarker = L.MultiImageMarker;
export const multiImageMarker = L.multiImageMarker;