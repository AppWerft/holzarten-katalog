
class PlaybuttonGenerator {
    static defaults = {
        size: 100,
        background: '#222222',
        backgroundOpacity: 0.8,
        iconColor: '#ffffff',
        iconScale: 0.55,
        cornerRadius: 5,
        ringColor: '#ffffff',
        ringWidth: 1,
        iconRatio: 1
    };
    static MAXSIZE = 150;

    constructor(container, config = {}) {
        if (!container) {
            console.error('kein container!');
            return;
        }
        this.container = container;
        this.options = {
            ...PlaybuttonGenerator.defaults,
            ...(config.settings || {})
        };
        this.editor = config.editor === true;
        this.ajaxUrl = config.ajaxUrl;
        console.log(this.ajaxUrl)
        this.nonce = config.nonce;
        this.widget = config.widget;
        this.onChange = config.onChange;
        this.activeColorOption = null;
        if (this.editor) {
            this.initializeEditor(config);
        } else {
            this.container.innerHTML = this.render();
        }

    }
    initializeEditor(config = {}) {
        // Wrapper
        this.wrapper = this.getWrapper();
        this.container.after(this.wrapper);

        // Linker SVG-Block: feste Breite
        this.container.style.flex = `0 0 ${PlaybuttonGenerator.MAXSIZE}px`;
        this.container.style.display = 'flex';
        this.container.style.alignItems = 'center';
        this.container.style.justifyContent = 'center';
        this.container.style.width = PlaybuttonGenerator.MAXSIZE + 'px';
        this.container.style.height = PlaybuttonGenerator.MAXSIZE + 'px';
        this.container.style.boxSizing = 'border-box';
        if (!!config.canvasbackground)
            this.container.style.backgroundImage = `url("${config.canvasbackground}")`;
        this.wrapper.appendChild(this.container);


        // Slider-Tabelle
        this.sliderContainer = document.createElement('div');
        this.sliderContainer.innerHTML = this.getSliderTable();
        this.wrapper.appendChild(this.sliderContainer);
        // Farbpicker
        this.controls = document.createElement('div');
        this.wrapper.appendChild(this.controls);
        this.colorInput = this.getColorpicker();
        this.controls.appendChild(this.colorInput);
        this.colorInput.jscolor = new JSColor(this.colorInput, {
            smartPosition: false,
            position: 'right',
            closeButton: true,
            closeText: 'Schließen',
            buttonColor: 'blue',
            format: 'rgba',
            //   hideOnLeave:false,
            width: 150,
            onChange: () => {
                console.log('onClose')
                // Persistierung via Ajax:
                this.save()
                //this.updateSelection(null);
            }
        });
        // SVG initialisieren
        this.container.innerHTML = this.render();
        // Rechtsklick auf SVG-Element
        this.container.addEventListener('contextmenu', event => {
            event.preventDefault();
            const element = event.target.closest('[data-color-part]');
            if (!element || !this.container.contains(element)) {
                return;
            }
            this.activeColorOption = element.dataset.colorPart;
            // Walking Ants
            this.updateSelection(element);
            // Farbpicker
            const color = this.options[this.activeColorOption];
            this.colorInput.jscolor.fromString(color || '#ffffff');
            this.colorInput.jscolor.show();
        });
        // Farbänderung
        this.colorInput.addEventListener('input', () => {
            if (!this.activeColorOption) return;
            this.setOption(
                this.activeColorOption,
                this.colorInput.value
            );
        });
        // Slider-Änderung
        this.sliderContainer.addEventListener('input', event => {
            const input = event.target.closest('input[type="range"]');
            if (!input) return;
            const option = input.dataset.option;
            let value = Number(input.value);
            if (option === 'iconScale') {
                value /= 100;
            }
            this.setOption(option, value);
        });
        // Slider losgelassen: Speichern
        this.sliderContainer.addEventListener('change', event => {
            const input = event.target.closest('input[type="range"]');
            if (input) this.save();
        });

        this.updateSliderValues();
        this.load();
    }

    // --------------------------------------------------
    // Wrapper
    // --------------------------------------------------

    getWrapper() {
        const wrapper = document.createElement('div');

        wrapper.style.display = 'flex';
        wrapper.style.alignItems = 'flex-start';
        wrapper.style.gap = '16px';

        return wrapper;
    }

    // --------------------------------------------------
    // Slider-Tabelle
    // --------------------------------------------------

    getSliderTable() {
        const sliders = [
            // Text, Handle, Option, Min, Max, Default, Step
            ['Relative Dreiecksgröße', 'reltrianglesize', 'iconScale', 0, 100, 70, 1],
            ['Ringdicke', 'ringdicke', 'ringWidth', 0, 10, 1, 1],
            // Ratio des Dreiecks 
            // (Verhältnis senkrechter Kante zu beiden anderen Kanten)
            ['iconRatio', 'iconratio', 'iconRatio', 0.7, 1.5, 0.9, 0.1],

            ['Gesamtgröße', 'totalsize', 'size', 50, PlaybuttonGenerator.MAXSIZE, 100, 5]
        ];

        return `
            <table class="hk-playbutton-sliders">
                ${sliders.map(
            ([text, handle, option, min, max, value, step]) => `
                    <tr>
                        <td>${text}</td>
                        <td>
                            <input
                                type="range"
                                name="${handle}"
                                data-option="${option}"
                                value="${value}"
                                min="${min}"
                                max="${max}"
                                step="${step}"
                            >
                        </td>
                        <td>
                            <span data-slider-value="${option}">${value}</span>
                        </td>
                    </tr>
                `
        ).join('')}
        <tr><td colspan=2><i>Rechter Mausklick über Segment öffnet Farbwähler</td></tr>
            </table>
        `;
    }

    updateSliderValues() {
        const values = {
            iconScale: this.options.iconScale * 100,
            ringWidth: this.options.ringWidth,
            size: this.options.size,
            iconRatio: this.options.iconRatio,
        };

        Object.entries(values).forEach(([option, value]) => {
            const input = this.sliderContainer.querySelector(
                `[data-option="${option}"]`
            );

            if (input) {
                input.value = value;
            }

            const output = this.sliderContainer.querySelector(
                `[data-slider-value="${option}"]`
            );

            if (output) {
                output.textContent = option === 'iconScale'
                    ? `${Math.round(Number(value))}%`
                    : value;
            }
        });
    }

    // --------------------------------------------------
    // Farbpicker
    // --------------------------------------------------

    getColorpicker() {
        const colorInput = document.createElement('input');

        colorInput.value = this.options.background;

        colorInput.style.width = '1px';
        colorInput.style.height = '1px';
        colorInput.style.opacity = '0';
        colorInput.style.padding = '0';
        colorInput.style.border = '0';

        return colorInput;
    }

    // --------------------------------------------------
    // Walking Ants
    // --------------------------------------------------

    updateSelection(element = null) {
        this.container.querySelector('.hk-selection')?.remove();
        // Keine neue Markierung, wenn kein Element übergeben wurde
        if (!element) return;

        this.container
            .querySelectorAll('.hk-selection')
            .forEach(el => el.remove());

        if (!element && this.activeColorOption) {
            element = this.container.querySelector(
                `[data-color-part="${this.activeColorOption}"]`
            );
        }

        if (!element) return;

        const selection = element.cloneNode(false);

        selection.removeAttribute('data-color-part');
        selection.removeAttribute('style');
        selection.removeAttribute('fill-opacity');

        selection.setAttribute('class', 'hk-selection');
        selection.setAttribute('fill', 'none');
        selection.setAttribute('stroke', '#ffffff');
        selection.setAttribute('stroke-width', '2');
        // selection.setAttribute('stroke-dasharray', '6 4');

        element.parentNode.appendChild(selection);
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

    // --------------------------------------------------
    // AJAX
    // --------------------------------------------------

    async load() {
        const params = new URLSearchParams({
            action: 'hk_widget_options',
            nonce: this.nonce,
            widget: this.widget
        });
        const url = `${this.ajaxUrl}?${params}`;
        const response = await fetch(url);
        const result = await response.json();
        if (result.success) {
            this.setOptions(result.data);
        }
        return result;
    }

    async save() {
        const data = new URLSearchParams();

        data.append('action', 'hk_widget_options');
        data.append('nonce', this.nonce);
        data.append('widget', this.widget);
        data.append('options', JSON.stringify(this.getOptions()));
        console.log('SAVE – this.options:', this.options);
        console.log('SAVE – getOptions():', this.getOptions());
        console.log('SAVE – JSON:', JSON.stringify(this.getOptions()));
        const response = await fetch(this.ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: data
        });

        const result = await response.json();
        console.log(result);

        return result;
    }

    // --------------------------------------------------
    // Optionen
    // --------------------------------------------------

    setOption(key, value) {
        this.options[key] = value;

        this.container.innerHTML = this.render();

        this.updateSliderValues();
        this.updateSelection();

        if (typeof this.onChange === 'function') {
            this.onChange(this.getOptions());
        }
    }

    setOptions(options) {
        Object.assign(this.options, options);

        this.container.innerHTML = this.render();

        this.updateSliderValues();
        this.updateSelection();

        if (typeof this.onChange === 'function') {
            this.onChange(this.getOptions());
        }
    }

    getOptions() {
        return { ...this.options };
    }

    // --------------------------------------------------
    // SVG-Rendering
    // --------------------------------------------------

    render() {
        const {
            size,
            background,
            backgroundOpacity,
            iconColor,
            iconScale,
            cornerRadius,
            ringColor,
            ringWidth,
            iconRatio
        } = this.options;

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

            const r = Math.min(
                cornerRadius,
                triangleHeight / 4,
                triangleWidth / 4
            );

            const leftTop = { x, y };
            const right = { x: x + triangleWidth, y: center };
            const leftBottom = { x, y: y + triangleHeight };

            const point = (a, b, distance) => {
                const length = Math.hypot(
                    b.x - a.x,
                    b.y - a.y
                );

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
                    <title>Dreieck: Rechtsklick öffnet den Farbpicker</title>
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
                style="cursor: crosshair"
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
                ${this.getStyles()}

                ${getFüllkreis()}
                ${getRingHitArea()}
                ${getAußenring()}
                ${getTriangle()}
            </svg>
        `;
    }
}
