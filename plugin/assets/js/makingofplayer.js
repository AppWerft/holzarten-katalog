
const createMakingOfPlayer = (initialVideoUrl, posterUrl, playbutton = null) => {

    let videoUrl = initialVideoUrl;

    const style = document.createElement('style');
    style.textContent = `
        .hk-video-preview {
            width: 100%;
        }

        .hk-video-poster-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
            cursor: pointer;
        }

        .hk-video-poster {
            display: block;
            width: 100%;
            height: auto;
        }

        .hk-video-playbutton {
            position: absolute;
            z-index: 10;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 56px;
            height: 56px;
            object-fit: contain;
            pointer-events: none;
            display: none;
        }
    `;

    if (!document.getElementById('hk-video-player-style')) {
        style.id = 'hk-video-player-style';
        document.head.appendChild(style);
    }

    const container = document.createElement('div');
    container.className = 'hk-video-preview';

    const video = document.createElement('video');
    video.controls = true;
    video.preload = 'none';
    video.style.display = 'none';
    video.style.width = '100%';

    const source = document.createElement('source');
    video.appendChild(source);

    const wrapper = document.createElement('div');
    wrapper.className = 'hk-video-poster-wrapper';

    const poster = document.createElement('img');
    poster.className = 'hk-video-poster';
    poster.alt = 'Videovorschau';

    const button = document.createElement('img');
    button.className = 'hk-video-playbutton';
    button.alt = 'Play';

    wrapper.append(poster, button);
    container.append(video, wrapper);

    wrapper.addEventListener('click', () => {

        source.src = videoUrl;
        video.load();

        wrapper.style.display = 'none';
        video.style.display = 'block';

        video.play().catch(error => {
            console.error('Video konnte nicht gestartet werden:', error);
            wrapper.style.display = 'inline-block';
            video.style.display = 'none';
        });
    });

    const setVideourl = url => {
        videoUrl = url;
    };

    const setPosterurl = url => {
        poster.src = url || '';
        poster.style.display = url ? 'block' : 'none';
        video.poster = url || '';

        wrapper.style.display = url ? 'inline-block' : 'none';
        video.style.display = url ? 'none' : 'block';
    };

    const enablePlaybutton = url => {
        if (!url) return;
        button.src = url;
        button.style.display = 'block';
    };

    const disablePlaybutton = () => {
        button.style.display = 'none';
    };

    setPosterurl(posterUrl);

    if (playbutton) {
        enablePlaybutton(playbutton);
    }

    return {
        element: container,
        setVideourl,
        setPosterurl,
        enablePlaybutton,
        disablePlaybutton
    };
};
