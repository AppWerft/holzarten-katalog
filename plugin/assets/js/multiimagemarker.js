console.log('MULTIIMAGEMARKER geladen', L.version);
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
        const count = images.length;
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
            .attr('stroke-width', this.options.strokeWidth);

        // Layout mit Einheitsradius berechnen
        let ballRadius=40;
        const layout = this._calculateLayout(count, ballRadius);

        const positions = layout.positions;
        const radius = layout.radius;
        const totalScale = layout.totalScale;

        // Gesamtes Layout auf den verfügbaren Platz skalieren
        const scale = (outerRadius / radius) * totalScale;

        const scaledBallRadius = ballRadius * scale;

        // Positionen auf den SVG-Mittelpunkt verschieben und skalieren
        const defs = svg.append('defs');

        // Kreise als ClipPaths
        positions.forEach((position, index) => {
            defs.append('clipPath')
                .attr('id', `${this._svgId}-${index}`)
                .append('circle')
                .attr('cx', position.x * scale)
                .attr('cy', position.y * scale)
                .attr('r', scaledBallRadius);
        });

        // Produktbilder
        svg.selectAll('image')
            .data(images)
            .enter()
            .append('image')
            .attr('href', d => d)
            .attr('x', (d, i) => positions[i].x * scale - scaledBallRadius)
            .attr('y', (d, i) => positions[i].y * scale - scaledBallRadius)
            .attr('width', scaledBallRadius * 2)
            .attr('height', scaledBallRadius * 2)
            .attr('preserveAspectRatio', 'xMidYMid slice')
            .attr('clip-path', (d, i) => `url(#${this._svgId}-${i})`);

        return svg.node().outerHTML;
    },

    setImages: function (images) {
        this._images = images;
        this.setIcon(this._createIcon());
        return this;
    },
    _calculateLayout: function (count, ballRadius) {
        const positions = [];
        let outerRadius = 0;
        let scale = 1;

        switch (count) {
            case 1:
                positions.push({ x: 0, y: 0 });
                outerRadius = ballRadius;
                break;

            case 2:
                positions.push({ x: -ballRadius, y: 0 });
                positions.push({ x: ballRadius, y: 0 });
                outerRadius = 2 * ballRadius;
                scale = 0.8
                break;
            case 3:
                // gleichseitiges Dreieck mit Kantenlänge 2r
                // R= halbe Mittelsenkrechte (was mit sqrt) 
                const h = Math.sqrt(3) * ballRadius;

                positions.push(
                    { x: 0, y: -2 * h / 3 },
                    { x: -ballRadius, y: h / 3 },
                    { x: ballRadius, y: h / 3 }
                );

                outerRadius = ballRadius + 2 * h / 3;
                scale = 0.7
                break;


            case 4:
                // Vier Bälle im Quadrat, Seitenlänge 2r
                positions.push(
                    { x: -ballRadius, y: -ballRadius },
                    { x: ballRadius, y: -ballRadius },
                    { x: -ballRadius, y: ballRadius },
                    { x: ballRadius, y: ballRadius }
                );

                outerRadius = ballRadius * (1 + Math.sqrt(2));
                scale = 0.6
                break;
            case 5: {
                const h = Math.sqrt(3) * ballRadius;

                positions.push(
                    // Drei Bälle unten
                    { x: -2 * ballRadius, y: 0 },
                    { x: 0, y: 0 },
                    { x: 2 * ballRadius, y: 0 },

                    // Zwei Bälle oben, versetzt
                    { x: -ballRadius, y: -h },
                    { x: ballRadius, y: -h }
                );

                outerRadius = 3 * ballRadius;
                scale = 0.5
                break;
            }
        }
        return {
            positions: positions,
            radius: outerRadius,
            totalScale: scale
        };
    },

});
L.multiImageMarker = (latlng, images, options) => new L.MultiImageMarker(latlng, images, options);