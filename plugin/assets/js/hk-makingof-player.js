document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.hk-making-of-list-preview').forEach(element => {

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;
       

        if (!videoUrl || !posterUrl) {
            element.textContent = 'Noch keine Videovorschau verfügbar.';
            return;
        }

        let videoPlayer = createMakingOfPlayer(
            videoUrl,
            posterUrl,
            hkMakingOf.playbuttonUrl,
            hkMakingOf.playbuttonSize
        );

        element.appendChild(videoPlayer.element);
    });
    let listPlayer = null;

    // Einmalige Initialisierung
    listPlayer = createMakingOfPlayer(
        videoUrl,
        posterUrl,
        playbutton,
        playbuttonSize
    );

    document.querySelector('.hk-making-of-list-preview')
        .appendChild(listPlayer.element);


    // Radioliste
    document.querySelectorAll(
        'input[name="hk_player_settings[playbutton]"]'
    ).forEach(radio => {

        radio.addEventListener('change', function () {

            if (!this.checked || !listPlayer) {
                return;
            }

            listPlayer.setPlaybutton(this.value);

        });

    });

}); 