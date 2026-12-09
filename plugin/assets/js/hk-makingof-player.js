document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.hk-making-of-list-preview').forEach(element => {

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;
        const playbuttonUrl = element.dataset.playbutton;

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
    document.querySelectorAll('input[name="hk_player_settings[playbutton]"]').forEach(radio => {
        console.log('radiolistener')
        radio.addEventListener('change', function () {

            if (!this.checked) {
                return;
            }

            const player = document.querySelector(
                '.hk-making-of-list-preview .hk-video-playbutton'
            );

            if (!player) {
                return;
            }

            player.src = playbuttons[this.value];

        });

    });

}); 