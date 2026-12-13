
class PlaybuttonGenerator {

    constructor(container, options = {}) {
        if (!container) {
            console.error('kein container!');
            return;
        }
        const sliders = [
            // Text, handle, min, max, default, step
            ['Relative Dreiecksgröße', 'reltrianglesize', 0, 100, 70, 1],
            ['Ringdicke', 'ringdicke', 0, 5, 1, 1],
            ['Gesamtgröße', 'totalsize', 50, 200, 100, 5]
        ];

        let table = '<table>';

        table += sliders.map(([text, handle, min, max, value, step]) => `
            <tr>
                <td>${text}</td>
                <td>
                    <input
                        type="range"
                        name="${handle}"
                        value="${value}"
                        min="${min}"
                        max="${max}"
                        step="${step}"
                    >
                </td>
            </tr>
        `).join('');

        table += '</table>';


        this.container = container;
        this.options = options.options || {};
        this.ajaxUrl = options.ajaxUrl;
        this.nonce = options.nonce;
        this.widget = options.widget;
        this.onChange = options.onChange;

        // Wrapper und Bedienbereich
        this.wrapper = this.getWrapper();
        this.container.after(this.wrapper);
        this.wrapper.appendChild(this.container);
        this.sliderContainer = document.createElement('div');
        this.sliderContainer.innerHTML = this.getSliderTable();

        this.wrapper.appendChild(this.sliderContainer);
        this.controls = document.createElement('div');
        this.controls.style.display = 'flex';
        this.controls.style.alignItems = 'flex-start';
        this.controls.style.gap = '8px';

        this.wrapper.appendChild(this.controls);

        // Farbpicker
        this.colorInput = this.getColorpicker();
        this.controls.appendChild(this.colorInput);

        this.colorInput.jscolor = new JSColor(this.colorInput, {
            smartPosition: false,
            position: 'right',
            format: 'rgba',
            width: 250
        });

        // Größenslider
        this.scaleInput = this.getScaleInput();
        this.controls.appendChild(this.scaleInput);

        this.activeColorOption = null;

        // SVG initialisieren
        this.container.innerHTML = this.render();

        // Rechtsklick auf SVG-Element
        this.container.addEventListener('contextmenu', event => {
            event.preventDefault();

            const element = event.target.closest('[data-color-part]');

            if (!element || !this.container.contains(element)) {
                return;
            }
            // Bisherige Auswahl entfernen
            this.container
                .querySelectorAll('.hk-selection')
                .forEach(el => el.remove());

            // Neue Auswahlkontur erzeugen
            const selection = element.cloneNode(false);

            selection.removeAttribute('data-color-part');
            selection.removeAttribute('style');
            selection.removeAttribute('fill-opacity');

            selection.setAttribute('class', 'hk-selection');
            selection.setAttribute('fill', 'none');
            selection.setAttribute('stroke', '#ffffff');
            selection.setAttribute('stroke-width', '2');
            selection.setAttribute('stroke-dasharray', '6 4');

            element.parentNode.appendChild(selection);




            this.activeColorOption = element.dataset.colorPart;

            const color = this.options[this.activeColorOption];
            this.colorInput.jscolor.fromString(color || '#ffffff');
            this.colorInput.jscolor.show();

            // Slider nur beim Dreieck anzeigen
            this.scaleInput.style.display =
                this.activeColorOption === 'iconColor' ? 'block' : 'none';
        });

        // Farbänderung
        this.colorInput.addEventListener('input', () => {
            if (!this.activeColorOption) return;

            this.setOption(
                this.activeColorOption,
                this.colorInput.value
            );
        });

        // Größenänderung
        this.scaleInput.addEventListener('input', () => {
            this.setOption(
                'iconScale',
                Number(this.scaleInput.value) / 100
            );
        });
    }

    getWrapper() {
        const wrapper = document.createElement('div');
        wrapper.style.display = 'flex';
        wrapper.style.alignItems = 'flex-start';
        wrapper.style.gap = '12px';
        return wrapper;
    }
    getScaleInput() {
        const scaleInput = document.createElement('input');

        scaleInput.type = 'range';
        scaleInput.min = 30;
        scaleInput.max = 85;
        scaleInput.step = 1;
        scaleInput.value = (this.options.iconScale || 0.55) * 100;
        scaleInput.title = 'Größe des Play-Symbols';

        scaleInput.style.display = 'none';
        scaleInput.style.width = '120px';

        return scaleInput;
    }

    getColorpicker() {
        const colorInput = document.createElement('input');

        colorInput.id = 'background-color';
        colorInput.setAttribute('data-jscolor', '{format:"hex"}');
        colorInput.value = this.options.background || '#222222';

        colorInput.style.width = '1px';
        colorInput.style.height = '1px';
        colorInput.style.opacity = '0';
        colorInput.style.padding = '0';
        colorInput.style.border = '0';
        colorInput.style.alignSelf = 'flex-start';
        return colorInput;
    }
    async load() {
        const response = await fetch(
            `${this.ajaxUrl}?action=hk_widget_options&widget=${this.widget}`,
            {
                headers: {
                    'X-WP-Nonce': this.nonce
                }
            }
        );

        const result = await response.json();

        if (result.success) {
            this.setOptions(result.data);
        }

        return result;
    }

    async save() {
        const response = await fetch(
            this.ajaxUrl + '?action=hk_widget_options',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.nonce
                },
                body: JSON.stringify({
                    widget: this.widget,
                    options: this.getOptions()
                })
            }
        );

        return response.json();
    }

    setOption(key, value) {
        this.options[key] = value;

        if (key === 'iconScale') {
            this.scaleInput.value = value * 100;
        }

        this.container.innerHTML = this.render();

        if (typeof this.onChange === 'function') {
            this.onChange(this.getOptions());
        }
    }

    setOptions(options) {
        Object.assign(this.options, options);

        this.scaleInput.value =
            (this.options.iconScale || 0.55) * 100;

        this.container.innerHTML = this.render();

        if (typeof this.onChange === 'function') {
            this.onChange(this.getOptions());
        }
    }

    getOptions() {
        return { ...this.options };
    }

    render() {
        const {
            size = 90,
            background = '#222222',
            backgroundOpacity = 0.8,
            iconColor = '#ffffff',
            iconScale = 0.55,
            cornerRadius = 5,
            ringColor = '#ffffff'
        } = this.options;
        const center = size / 2;
        const radius = center - 2;
        const triangleWidth = size * iconScale;
        const triangleHeight = triangleWidth * 0.9;

        const getTriangle = () => {
            const x = center - triangleWidth * 0.35;
            const y = center - triangleHeight / 2;
            const r = Math.min(
                cornerRadius,
                triangleHeight / 4,
                triangleWidth / 4
            );
            const leftTop = { x, y };
            const right = { x: x + triangleWidth, y: center };
            const leftBottom = { x, y: y + triangleHeight };
            const point = (a, b, distance) => {
                const length = Math.hypot(b.x - a.x, b.y - a.y);
                const factor = distance / length;

                return {
                    x: a.x + (b.x - a.x) * factor,
                    y: a.y + (b.y - a.y) * factor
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
                style="cursor: crosshair"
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
            <title>Rechter Mouseklick startet Farbpicker</title>
            </path>
        `;
        };

        // Hintergrundkreis
        const getFüllkreis = () => `
            <circle
                style="cursor: crosshair"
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

        // Außenring


        const getAußenring = () => `
            <circle
                style="cursor: crosshair"
                data-color-part="ringColor"
                cx="${center}"
                cy="${center}"
                r="${radius}"
                fill="none"
                stroke="${ringColor}"
                stroke-width="2"
                pointer-events="stroke"
            >
                <title>Außenring: Rechtsklick öffnet den Farbpicker</title>
            </circle>
        `;
        return `
        ${this.getStyles()}
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 ${size} ${size}"
            width="${size}"
            height="${size}"
        >
            ${getFüllkreis()}
            ${getAußenring()}
            ${getTriangle()}
        </svg>
    `;
    }
    getStyles() {
        return `
        <style>
            @keyframes hk-walking-ants {
                to {
                    stroke-dashoffset: -20;
                }
            }

            .hk-selection {
                fill: none;
                stroke: #ffffff;
                stroke-width: 2;
                stroke-dasharray: 6 4;
                animation: hk-walking-ants 0.5s linear infinite;
                pointer-events: none;
            }
                .hk-selection {
    fill: none !important;
    stroke: #ffffff !important;
    stroke-width: 2;
    stroke-dasharray: 6 4;
    animation: hk-walking-ants 0.5s linear infinite;
    pointer-events: none;
}
        </style>
    `;
    }
}