document.addEventListener('DOMContentLoaded', () => {
    alert();
    const selector =
        '.hk-making-of-list-preview, .hk-making-of, .hk-mediathek-preview';

    document.querySelectorAll(selector).forEach(element => {
        console.log(element)
        // Keine doppelte Initialisierung
        if (element.dataset.playerInitialized === 'true') {
            return;
        }

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;

        if (!videoUrl || !posterUrl) {
            element.textContent = 'Noch keine Videovorschau verfügbar.';
            return;
        }

        const videoPlayer = createMakingOfPlayer(
            videoUrl,
            posterUrl,
            hkMakingOf.svgplaybutton
        );

        element.appendChild(videoPlayer.element);
        element.dataset.playerInitialized = 'true';
    });

    function setButtonUrl(url) {
        document.querySelectorAll('.hk-video-playbutton')
            .forEach(button => {
                button.src = url;
            });
    }

    function setButtonSize(size) {
        document.querySelectorAll('.hk-video-playbutton')
            .forEach(button => {
                button.style.width = size + 'px';
                button.style.height = size + 'px';
            });
    }

    // Playbutton-Auswahl
    document.querySelectorAll(
        'input[name="hk_player_settings[playbutton]"]'
    ).forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.checked) {
                setButtonUrl(this.dataset.url);
            }
        });
    });

    // Playbutton-Größe
    document.querySelectorAll(
        'input[name="hk_player_settings[playbutton_size]"]'
    ).forEach(slider => {
        slider.addEventListener('input', function () {
            setButtonSize(this.value);
        });
    });

});