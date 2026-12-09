document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.hk-making-of-list-preview').forEach(element => {

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;
        const playbuttonUrl = element.dataset.playbutton;

        if (!videoUrl || !posterUrl) {
            element.textContent = 'Noch keine Videovorschau verfügbar.';
            return;
        }

        createMakingOfPlayer(
            videoUrl,
            posterUrl,
            hkMakingOfPlayerSettings.playbuttonUrl,
            hkMakingOfPlayerSettings.playbuttonSize
        );

        element.appendChild(videoPlayer.element);
    });

}); 