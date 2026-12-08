const createMakingOfPlayer = (videoUrl, posterUrl, playbutton = null) => {
    console.log('video=', videoUrl)
    console.log('poster=', posterUrl)

    const style = document.createElement('style');
    style.textContent = `
    .hk-video-preview {
    position: relative;
    width: 100%;
}

.hk-video-preview video {
    display: block;
    width: 100%;
    height: auto;
}

.hk-video-poster-wrapper {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
    z-index: 10;
}

.hk-video-poster {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.hk-video-playbutton {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 64px;
    height: 64px;
    object-fit: contain;
    pointer-events: none;
    z-index: 11;
}
`;


    document.head.appendChild(style);
    const container = document.createElement('div');
    container.className = 'hk-video-preview';

    const video = document.createElement('video');
    video.controls = true;
    video.preload = 'none';
    video.poster = posterUrl || '';
    video.style.display = 'none';
    video.addEventListener('pause', () => {
        if (!video.ended) {
            wrapper.style.display = 'block';
        }
    });

    video.addEventListener('play', () => {
        wrapper.style.display = 'none';
    });

    video.addEventListener('ended', () => {
        wrapper.style.display = 'block';
    });
    const source = document.createElement('source');
    source.src = videoUrl;
    video.appendChild(source);

    container.appendChild(video);

    const wrapper = document.createElement('div');
    wrapper.className = 'hk-video-poster-wrapper';

    const poster = document.createElement('img');
    poster.className = 'hk-video-poster';

    const button = document.createElement('img');
    button.className = 'hk-video-playbutton';
    button.alt = 'Play';

    wrapper.appendChild(poster);
    wrapper.appendChild(button);

    container.appendChild(wrapper);

    wrapper.addEventListener('click', () => {
        wrapper.style.display = 'none';
        video.style.display = 'block';

        video.play().catch(error => {
            console.error('Video konnte nicht gestartet werden:', error);
            wrapper.style.display = 'block';
            video.style.display = 'none';
        });
    });



    const setVideourl = url => {
        source.src = url;
        video.load();
    };

    const setPosterurl = url => {
        poster.src = url || '';
        poster.style.display = url ? 'block' : 'none';
        video.poster = url || '';

        // Ohne Vorschaubild das Video direkt anzeigen
        if (url) {
            wrapper.style.display = 'block';
            video.style.display = 'none';
        } else {
            wrapper.style.display = 'none';
            video.style.display = 'block';
        }
    };

    const enablePlaybutton = url => {
        console.clear();
        if (url) {
            button.style.display = 'none';
            console.clear()
            button.onload = () => {

                button.style.display = 'block';
            };

            button.onerror = () => {
                console.error('Playbutton konnte nicht geladen werden:', url);
            };

            button.src = url;
        } else console.error('keine URL in enableButton!')
    };

    const disablePlaybutton = () => {
        button.style.display = 'none';
    };

    setVideourl(videoUrl);
    setPosterurl(posterUrl);

    if (playbutton) {
        enablePlaybutton(playbutton);
    } else {
        disablePlaybutton();
    }

    return {
        element: container,
        setVideourl,
        setPosterurl,
        enablePlaybutton,
        disablePlaybutton
    };
};

/* Verwendung:
const player = createMakingOfPlayer(videoUrl, posterUrl, playbuttonUrl);

document.querySelector('#hk-video-preview').replaceChildren(player.element);

// Video ändern
player.setVideourl(newVideoUrl);

// Vorschaubild ändern
player.setPosterurl(newPosterUrl);

// Playbutton einblenden
player.enablePlaybutton(playbuttonUrl);

// Playbutton ausblenden
player.disablePlaybutton();*/