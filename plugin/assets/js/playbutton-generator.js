console.log('playbutton-generatur.js eingebund en')
class PlaybuttonGenerator {
    constructor(options = {}) {
        this.options = options.options || {};
        this.ajaxUrl = options.ajaxUrl;
        this.nonce = options.nonce;
        this.widget = options.widget;
        this.onChange = options.onChange;

        this.render();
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
        this.setOptions({ [key]: value });
    }

    setOptions(options) {
        Object.assign(this.options, options);

        this.render();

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
            cornerRadius = 5
        } = this.options;

        const center = size / 2;
        const radius = center - 2;

        const triangleWidth = size * iconScale;
        const triangleHeight = triangleWidth * 0.9;

        const x = center - triangleWidth * 0.35;
        const y = center - triangleHeight / 2;

        return `
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 ${size} ${size}"
            width="${size}"
            height="${size}"
        >
            <circle
                cx="${center}"
                cy="${center}"
                r="${radius}"
                fill="${background}"
                fill-opacity="${backgroundOpacity}"
            />

            <path
                d="
                    M ${x} ${y}
                    Q ${x} ${y - cornerRadius} ${x + cornerRadius} ${y - cornerRadius}
                    L ${x + triangleWidth - cornerRadius} ${center}
                    Q ${x + triangleWidth} ${center} ${x + triangleWidth - cornerRadius} ${center + cornerRadius}
                    L ${x + cornerRadius} ${y + triangleHeight - cornerRadius}
                    Q ${x} ${y + triangleHeight} ${x} ${y + triangleHeight - cornerRadius}
                    Z
                "
                fill="${iconColor}"
            />
        </svg>
    `;
    }
}