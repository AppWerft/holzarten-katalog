document.addEventListener('DOMContentLoaded', () => {
    // Bestimmung aller Videos in
   // alert(typeof hkMakingOf)
    if (hkMakingOf == undefined) alert('hkmakingof fehlt')
    document.querySelectorAll('.hk-making-of-list-preview,.hk-making-of').forEach(element => {

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;

        if (!videoUrl || !posterUrl) {
            element.textContent = 'Noch keine Videovorschau verfügbar.';
            return;
        }
        let videoPlayer = createMakingOfPlayer(
            videoUrl,
            posterUrl,
            hkMakingOf.svgplaybutton
            
        );
        element.appendChild(videoPlayer.element);
    });

    function setButtonUrl(url) {

        const playButtons = document.querySelectorAll(
            '.hk-video-playbutton'
        );

        playButtons.forEach(button => {
            button.src = url;
        });
    }

    function setButtonSize(size) {

        const playButtons = document.querySelectorAll(
            '.hk-video-playbutton'
        );

        playButtons.forEach(button => {
            button.style.width = size + 'px';
            button.style.height = size + 'px';
        });
    }


    // Radioabfrage: Playbutton-Auswahl
    document.querySelectorAll(
        'input[name="hk_player_settings[playbutton]"]'
    ).forEach(radio => {
        
        radio.addEventListener('change', function () {
            if (!this.checked) return;
           
            setButtonUrl(this.dataset.url);
        });
    });


    // Sliderabfrage: Playbutton-Größe
    document.querySelectorAll(
        'input[name="hk_player_settings[playbutton_size]"]'
    ).forEach(slider => {
        slider.addEventListener('input', function () {
            setButtonSize(this.value);
        });

    });

}); 