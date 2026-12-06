 alert('making')
document.addEventListener('DOMContentLoaded', () => {
   
    document.addEventListener('click', event => {

        const poster = event.target.closest('.hk-video-poster');
        const button = event.target.closest('.hk-video-play');

        if (!poster && !button) return;

        const trigger = poster || button;
        const container = trigger.closest('.hk-video-preview');

        if (!container) return;

        const video = container.querySelector('video');

        if (!video) return;

        if (poster) poster.style.display = 'none';
        if (button) button.style.display = 'none';

        video.style.display = 'block';

        video.play().catch(error => {
            console.error('Video konnte nicht gestartet werden:', error);
        });

    });

});