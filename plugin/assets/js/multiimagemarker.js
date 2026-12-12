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
        const svg = this._createSVG();
        return L.divIcon({
            html: svg,
            className: this.options.className,
            iconSize: [this.options.size, this.options.size],
            iconAnchor: [
                this.options.size / 2,
                this.options.size / 2
            ]
        });
    },

    _createSVG: function () {

        const size = this.options.size;
        const images = this._images.slice(0, this.options.maxImages);
        /* Mock
        const images = [
            'https://picsum.photos/id/1011/300/300',
            'https://picsum.photos/id/1012/300/300',
            'https://picsum.photos/id/1013/300/300',
            'https://picsum.photos/id/1015/300/300',
            'https://picsum.photos/id/1016/300/300',
            'https://picsum.photos/id/1020/300/300',
            'https://picsum.photos/id/1024/300/300'
        ];
        */


        if (!images.length) {
            return '';
        }

        const svg = d3.create('svg')
            .attr('xmlns', 'http://www.w3.org/2000/svg')
            .attr('viewBox', `0 0 ${size} ${size}`)
            .attr('width', size)
            .attr('height', size);

        const center = size / 2;

        // Äußerer Kreis
        const outerRadius = center - this.options.strokeWidth / 2;

        svg.append('circle')
            .attr('cx', center)
            .attr('cy', center)
            .attr('r', outerRadius)
            .attr('fill', this.options.fillColor)
            .attr('fill-opacity', this.options.fillOpacity)
            .attr('stroke', this.options.strokeColor)
            .attr('stroke-opacity', this.options.strokeOpacity ?? 1)
            .attr('stroke-width', this.options.strokeWidth);

        // Layout mit Einheitsradius berechnen
        // Layout berechnen
        const layout = this._calculateLayout(images.length);

        // Gesamtes Layout auf den verfügbaren Platz skalieren
        const scale = outerRadius / layout.radius;

        // Positionen und Radien skalieren und zentrieren
        const positions = layout.positions.map(position => ({
            x: center + position.x * scale,
            y: center + position.y * scale,
            r: position.r * scale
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
        svg.selectAll('image')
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