
document.addEventListener('DOMContentLoaded', () => {
    const previewContainer = document.getElementById('hk-making-of-preview');
    const provider = document.getElementById('hk_making_of_provider');
    const logo = document.getElementById('hk-provider-logo');
    const urlInput = document.getElementById('hk_making_of_url');
    const fileInput = document.getElementById('hk_making_of_file');

    const thumbnail = document.getElementById('hk_making_of_thumbnail');
    const thumbnailPreview = document.getElementById('hk-thumbnail-preview');

    const player = document.getElementById('hk-preview-player');
    const placeholder = document.getElementById('hk-preview-placeholder');

    if (!provider || !logo || !player) return;

    const logos = {
        youtube: 'youtube.svg',
        rumble: 'rumble.svg',
        odysee: 'odysee.svg'

    };

    let videoObjectUrl = null;
    let thumbnailObjectUrl = null;

    // --------------------------------------------------
    // Vorschau in der Verwaltungsliste
    // --------------------------------------------------
    console.log('Vorschau in der Verwaltungsliste')
    document.querySelectorAll('.hk-making-of-list-preview').forEach(element => {

        const videoUrl = element.dataset.videoUrl;
        const posterUrl = element.dataset.posterUrl;
        const playbuttonUrl = element.dataset.playbutton;

        if (!videoUrl || !posterUrl) {
            element.textContent = 'Noch keine Videovorschau verfügbar.';
            return;
        }

        const videoPlayer = createMakingOfPlayer(
            videoUrl,
            posterUrl,
            playbuttonUrl || null
        );




        element.appendChild(videoPlayer.element);
    });

    // --------------------------------------------------
    // Provider umschalten
    // --------------------------------------------------

    function updateProvider(clearUrl = false) {

        const value = provider.value;

        if (clearUrl) {
            if (urlInput) urlInput.value = '';
            clearPreview();
        }

        if (logos[value]) {
            logo.src = hkMakingOf.logoUrl + logos[value];
            logo.style.display = '';
        } else {
            logo.removeAttribute('src');
            logo.style.display = 'none';
        }

        document.querySelectorAll('.hk-provider-url').forEach(element => {

            element.style.display = value !== 'self' ? 'table-row' : 'none';
        });

        document.querySelectorAll('.hk-provider-self').forEach(element => {
            element.style.display = value === 'self' ? 'table-row' : 'none';
        });

        updateThumbnailRequirement();
        updatePreview();
    }

    // --------------------------------------------------
    // Thumbnail
    // --------------------------------------------------

    function updateThumbnailRequirement() {

        if (!thumbnail) return;

        const isSelf = provider.value === 'self';
        const hasThumbnail = thumbnail.dataset.hasThumbnail === '1';

        thumbnail.required = isSelf && !hasThumbnail;
    }

    thumbnail?.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Bitte eine JPG-, PNG- oder WebP-Datei auswählen.');
            this.value = '';
            return;
        }

        if (thumbnailObjectUrl) {
            URL.revokeObjectURL(thumbnailObjectUrl);
        }

        thumbnailObjectUrl = URL.createObjectURL(file);

        const img = document.createElement('img');
        img.src = thumbnailObjectUrl;
        img.alt = 'Neue Bildvorschau';
        img.style.cssText = 'max-width:240px;height:auto;display:block;';

        thumbnailPreview.replaceChildren(img);
    });

    // --------------------------------------------------
    // Videovorschau
    // --------------------------------------------------

    function clearPreview(message = 'Hier erscheint die Videovorschau.') {

        if (videoObjectUrl) {
            URL.revokeObjectURL(videoObjectUrl);
            videoObjectUrl = null;
        }

        player.replaceChildren();
        placeholder.textContent = message;
        placeholder.hidden = false;
    }

    function getYouTubeId(url) {

        try {
            const parsed = new URL(url);
            const host = parsed.hostname.toLowerCase().replace(/^www\./, '');

            let id = '';

            if (host === 'youtu.be') {
                id = parsed.pathname.split('/')[1];

            } else if (
                ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'].includes(host)
            ) {
                if (parsed.pathname === '/watch') {
                    id = parsed.searchParams.get('v');

                } else {
                    const match = parsed.pathname.match(
                        /^\/(?:embed|shorts|live|v)\/([^/?]+)/
                    );

                    id = match ? match[1] : '';
                }
            }

            return /^[a-zA-Z0-9_-]{11}$/.test(id) ? id : null;

        } catch (error) {
            return null;
        }
    }

    function getEmbedUrl(value, url) {

        try {
            const parsed = new URL(url);

            if (value === 'rumble') {

                const host = parsed.hostname.toLowerCase().replace(/^www\./, '');

                if (host !== 'rumble.com') return null;

                // Nur offizielle Rumble-Embed-URLs akzeptieren
                const match = parsed.pathname.match(/^\/embed\/([a-zA-Z0-9]+)\/?$/);

                if (!match) return null;

                return {
                    type: 'iframe',
                    url: parsed.origin + parsed.pathname + parsed.search
                };
            }

            if (value === 'youtube') {

                const id = getYouTubeId(url);

                return id
                    ? {
                        type: 'iframe',
                        url: 'https://www.youtube-nocookie.com/embed/' + id
                    }
                    : null;
            }

            if (value === 'odysee') {

                const host = parsed.hostname.toLowerCase().replace(/^www\./, '');

                if (host !== 'odysee.com') return null;

                let path = decodeURIComponent(parsed.pathname)
                    .replace(/^\/+|\/+$/g, '');

                if (path.startsWith('$/embed/')) {
                    return {
                        type: 'iframe',
                        url: 'https://odysee.com/' + path
                    };
                }

                if (!path || (path.startsWith('@') && !path.includes('/'))) {
                    return null;
                }

                if (!/:[a-zA-Z0-9]+$/.test(path)) {
                    return null;
                }

                return {
                    type: 'iframe',
                    url: 'https://odysee.com/$/embed/' + path
                };
            }

        } catch (error) {
            return null;
        }

        return null;
    }

    function updatePreview() {

        const value = provider.value;
        const url = urlInput?.value.trim() || '';

        // Selbst gehostetes Video
        // Selbst gehostetes Video
        if (value === 'self') {

            const file = fileInput?.files[0];

            let videoUrl = hkMakingOf.videoUrl;

            if (file) {

                if (videoObjectUrl) {
                    URL.revokeObjectURL(videoObjectUrl);
                }

                videoObjectUrl = URL.createObjectURL(file);
                videoUrl = videoObjectUrl;

            } else {

                if (videoObjectUrl) {
                    URL.revokeObjectURL(videoObjectUrl);
                    videoObjectUrl = null;
                }
            }

            if (!videoUrl) {
                clearPreview('Bitte eine Videodatei auswählen.');
                return;
            }

            player.replaceChildren();

            const posterUrl = thumbnailObjectUrl ||
                previewContainer?.dataset.posterUrl ||
                '';

            const playbutton = document.getElementById(
                'hk_making_of_show_play_button'
            )?.checked
                ? hkMakingOf.playbuttonUrl
                : null;
            console.log('EDITOR PLAYER:', {
                videoUrl,
                posterUrl,
                playbutton,
                thumbnailUrl: previewContainer?.dataset.posterUrl
            });
            const videoPlayer = createMakingOfPlayer(
                videoUrl,
                posterUrl,
                playbutton
            );

            videoPlayer.element.style.width = '100%';

            player.appendChild(videoPlayer.element);


            const wrapper = videoPlayer.element.querySelector('.hk-video-poster-wrapper');
            const poster = videoPlayer.element.querySelector('.hk-video-poster');
            const button = videoPlayer.element.querySelector('.hk-video-playbutton');

            console.log('DOM-ZUSTAND:', {
                wrapperDisplay: getComputedStyle(wrapper).display,
                posterSrc: poster.src,
                posterDisplay: getComputedStyle(poster).display,
                posterComplete: poster.complete,
                posterWidth: poster.naturalWidth,
                buttonDisplay: getComputedStyle(button).display,
                buttonWidth: button.naturalWidth
            });

            placeholder.hidden = true;

            return;
        }

        // Externe Video-URL
        if (videoObjectUrl) {
            URL.revokeObjectURL(videoObjectUrl);
            videoObjectUrl = null;
        }

        if (!url) {
            clearPreview();
            return;
        }

        const embed = getEmbedUrl(value, url);

        if (!embed) {
            clearPreview('Die Video-URL konnte nicht erkannt werden.');
            return;
        }

        player.replaceChildren();

        const iframe = document.createElement('iframe');
        iframe.src = embed.url;
        iframe.width = '100%';
        iframe.height = '360';
        iframe.allowFullscreen = true;
        iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';

        player.appendChild(iframe);
        placeholder.hidden = true;
    }

    // --------------------------------------------------
    // Event-Listener
    // --------------------------------------------------

    provider.addEventListener('change', () => updateProvider(true));

    urlInput?.addEventListener('input', updatePreview);
    fileInput?.addEventListener('change', updatePreview);

    updateProvider();

    // Object-URLs beim Verlassen freigeben
    window.addEventListener('beforeunload', () => {

        if (videoObjectUrl) {
            URL.revokeObjectURL(videoObjectUrl);
        }

        if (thumbnailObjectUrl) {
            URL.revokeObjectURL(thumbnailObjectUrl);
        }
    });


});


