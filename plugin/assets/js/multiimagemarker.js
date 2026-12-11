console.log('MULTIIMAGEMARKER geladen', L.version);
L.MultiImageMarker = L.Marker.extend({
    options: {
        size: 90,
        fillColor: '#ff0000',
        fillOpacity: 0.8,
        strokeWidth: 1,
        strokeColor: '#ff0000',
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

        if (!images.length) {
            return '';
        }

        const svg = d3.create('svg')
            .attr('xmlns', 'http://www.w3.org/2000/svg')
            .attr('viewBox', `0 0 ${size} ${size}`)
            .attr('width', size)
            .attr('height', size);

        const center = size / 2;
        svg.append('circle')
            .attr('cx', center)
            .attr('cy', center)
            .attr('r', center - this.options.strokeWidth / 2)
            .attr('fill', this.options.fillColor)
            .attr('fill-opacity', this.options.fillOpacity)
            .attr('stroke', this.options.strokeColor)
            .attr('stroke-width', this.options.strokeWidth);
        // Layout zunächst mit gleich großen Kreisen
        const outerRadius = center - this.options.strokeWidth / 2;

        let radius;

        if (images.length === 1) {
            radius = outerRadius;
        } else if (images.length === 2) {
            radius = outerRadius / 2;
        } else {
            // Drei oder vier Bilder
            radius = outerRadius / (1 + Math.SQRT2)*1.2;
        }   
        const positions = this._getPositions(images.length, center, radius);

        const defs = svg.append('defs');

        // Kreise als ClipPaths
        positions.forEach((position, index) => {
            defs.append('clipPath')
                .attr('id', `${this._svgId}-${index}`)
                .append('circle')
                .attr('cx', position.x)
                .attr('cy', position.y)
                .attr('r', radius);
        });

        // Produktbilder
        svg.selectAll('image')
            .data(images)
            .enter()
            .append('image')
            .attr('href', d => d)
            .attr('x', (d, i) => positions[i].x - radius)
            .attr('y', (d, i) => positions[i].y - radius)
            .attr('width', radius * 2)
            .attr('height', radius * 2)
            .attr('preserveAspectRatio', 'xMidYMid slice')
            .attr('clip-path', (d, i) => `url(#${this._svgId}-${i})`);

        return svg.node().outerHTML;
    },

    setImages: function (images) {
        this._images = images;
        this.setIcon(this._createIcon());
        return this;
    },
    _getPositions: function (count, center, radius) {
        const positions = [];
        if (count === 1) {
            return [{ x: center, y: center }];
        }
        if (count <= 4) {
            const offset = radius;
            const layouts = {
                2: [[-1, 0], [1, 0]],
                3: [[0, -1], [-1, 1], [1, 1]],
                4: [[-1, -1], [1, -1], [-1, 1], [1, 1]]
            };
            layouts[count].forEach(([x, y]) => {
                positions.push({
                    x: center + x * offset,
                    y: center + y * offset
                });
            });
            return positions;
        }

        // Mittelpunkt
        positions.push({ x: center, y: center });

        // Außenring
        const outerCount = count - 1;
        const distance = radius * 2;

        for (let i = 0; i < outerCount; i++) {

            const angle = (2 * Math.PI * i) / outerCount;

            positions.push({
                x: center + Math.cos(angle) * distance,
                y: center + Math.sin(angle) * distance
            });
        }

        return positions;
    },
});
L.multiImageMarker = (latlng, images, options) => new L.MultiImageMarker(latlng, images, options);