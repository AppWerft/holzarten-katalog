document.addEventListener("DOMContentLoaded", () => {

    const container = document.querySelector('.hk-mediathek');
    if (!container) return;
    const videos = [];
    container.querySelectorAll('.hk-mediathek-preview').forEach(v => {

        const video = {
            video_url: v.dataset.videourl,
            poster_url: v.dataset.posterurl,
            width: parseFloat(v.dataset.width),
            height: parseFloat(v.dataset.height)
        };

        videos.push(video);

    });

    const wall = document.createElement('div');
    wall.className = 'hk-video-wall';
console.log(videos)
    videos.forEach(video => {

        const item = document.createElement('div');
        item.className = 'hk-video-item';

        const poster = document.createElement('img');
        poster.src = video.poster_url;
        poster.alt = '';
        poster.loading = 'lazy';

        item.appendChild(poster);
        wall.appendChild(item);

    });
    console.log(wall)
    container.appendChild(wall);

});