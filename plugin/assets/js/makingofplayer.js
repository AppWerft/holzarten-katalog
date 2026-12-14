const createMakingOfPlayer = (
    videoUrl,
    posterUrl,
    playbutton = null,
    playbuttonSize = 60) => {
    
    const style = document.createElement('style');
    style.textContent = `
        .hk-video-preview {
            position: relative;
            width: 100%;
            max-width: 850px;
        }
        .hk-video-preview video {
            display: block;
            width: 100%;
            height: auto;
        }
        .hk-video-poster-wrapper {
            position: relative;
            width: 100%;
            cursor: pointer;
            z-index: 10;
        }
        .hk-video-poster {
            display: block;
            width: 100%;
            height: auto;
        }
        .hk-video-playbutton {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: ${playbuttonSettings?.size || 60}px;
            height: ${playbuttonSettings?.size || 60}px;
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
            wrapper.style.position = 'absolute';
            wrapper.style.inset = '0';
            wrapper.style.display = 'block';
        }
    });

    video.addEventListener('play', () => {
        wrapper.style.display = 'none';
    });

    video.addEventListener('ended', () => {
        wrapper.style.position = 'absolute';
        wrapper.style.inset = '0';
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




    // Beginn Buttonarbeit:
    const button = document.createElement('div');
    let svgPlaybutton = '';
    console.log(hkMakingOf);
    if (playbuttonSettings) {
        const generator = new PlaybuttonGenerator(
            button,
            playbuttonSettings
        );

        svgPlaybutton = generator.getSVG();
    }
    button.className = 'hk-video-playbutton';
    button.innerHTML = svgPlaybutton || '';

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

        if (url) {
            wrapper.style.display = 'block';
            video.style.display = 'none';
            enablePlaybutton(playbutton);
        } else {
            wrapper.style.display = 'none';
            video.style.display = 'block';
        }
    };

    const enablePlaybutton = url => {
        if (!url) {
            console.error('Keine URL in enablePlaybutton!');
            return;
        }

        button.style.display = 'none';

        if (button.src === url && button.complete && button.naturalWidth > 0) {
            button.style.display = 'block';
            return;
        }

        button.onload = () => {
            button.style.display = 'block';
        };

        button.onerror = () => {
            button.style.display = 'none';
            console.error('Playbutton konnte nicht geladen werden:', url);
        };

        button.src = url;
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