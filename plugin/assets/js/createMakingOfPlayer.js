const createMakingOfPlayer = (videoUrl, posterUrl, playbutton = null) => {

    const container = document.createElement('div');
    container.className = 'hk-video-preview';

    const video = document.createElement('video');
    video.controls = true;
    video.preload = 'none';
    video.poster = posterUrl || '';
    video.style.display = 'none';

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
        video.play();
    });

    const setVideourl = url => {
        source.src = url;
        video.load();
    };

    const setPosterurl = url => {
        poster.src = url;
        poster.style.display = url ? 'block' : 'none';
        video.poster = url || '';
        wrapper.style.display = url ? 'block' : 'none';
    };

    const enablePlaybutton = url => {
        if (url) {
            button.src = url;
        }
        button.style.display = 'block';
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