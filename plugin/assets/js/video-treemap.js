alert();
document.addEventListener("DOMContentLoaded", () => {

    const container = document.querySelector('.hk-mediathek');

    if (!container) return;

    container.querySelectorAll('.hk-mediathek-preview').forEach(v => {

        const settings = {
            video_url: v.dataset.videoUrl,
            poster_url: v.dataset.thumbnail,
            width: parseFloat(v.dataset.width),
            height: parseFloat(v.dataset.height)
        };

        console.log(settings);
        console.log(d3)
    });

});