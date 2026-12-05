
document.addEventListener('DOMContentLoaded', () => {

    const provider = document.getElementById('hk_making_of_provider');
    const logo = document.getElementById('hk-provider-logo');
    const urlInput = document.getElementById('hk_making_of_url');
    const fileInput = document.getElementById('hk_making_of_file');

    const player = document.getElementById('hk-preview-player');
    const placeholder = document.getElementById('hk-preview-placeholder');

    if (!provider || !logo || !player) return;

    const logos = {
        youtube: 'youtube.svg',
        vimeo: 'vimeo.svg',
        odysee: 'odysee.svg'
    };

    function updateProvider(clearUrl = false) {
        const value = provider.value;

        if (clearUrl) {
            urlInput.value = '';
            clearPreview();
        }

        if (logos[value]) {
            logo.src = hkMakingOf.logoUrl + logos[value];
            logo.style.display = '';
        } else {
            logo.removeAttribute('src');
            logo.style.display = 'none';
        }

        document.querySelectorAll('.hk-provider-self').forEach(element => {
            document.querySelectorAll('.hk-provider-url').forEach(element => {
                console.log({
                    element: element,
                    inline: element.style.display,
                    computed: getComputedStyle(element).display,
                    hidden: element.hidden
                });
            });
            element.style.display = value === 'self'
                ? 'table-row'
                : 'none';
        });

        document.querySelectorAll('.hk-provider-url').forEach(element => {
            document.querySelectorAll('.hk-provider-url').forEach(element => {
                console.log({
                    element: element,
                    inline: element.style.display,
                    computed: getComputedStyle(element).display,
                    hidden: element.hidden
                });
            });
            element.style.display = ['youtube', 'odysee'].includes(value)
                ? 'table-row'
                : 'none';
        });

        updatePreview();
    }

    function showPlayer(html) {
        player.innerHTML = html;
        placeholder.hidden = true;
    }

    function clearPreview(message = 'Hier erscheint die Videovorschau.') {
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
                const host = parsed.hostname.toLowerCase();

                if (!['odysee.com', 'www.odysee.com'].includes(host)) {
                    return null;
                }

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

            if (value === 'vimeo') {
                const host = parsed.hostname.toLowerCase();

                if (
                    host === 'player.vimeo.com' &&
                    parsed.pathname.includes('/progressive_redirect/')
                ) {
                    return {
                        type: 'video',
                        url: url
                    };
                }

                if (['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(host)) {
                    const match = parsed.pathname.match(/\/(?:video\/)?(\d+)/);

                    return match
                        ? {
                            type: 'iframe',
                            url: 'https://player.vimeo.com/video/' + match[1]
                        }
                        : null;
                }
            }

        } catch (error) {
            return null;
        }

        return null;
    }


    function updatePreview() {
        const url = urlInput.value.trim();

        // Ohne URL keine Vorschau und keine Fehlermeldung
        if (!url) {
            clearPreview();
            return;
        }
        const value = provider.value;

        if (value === 'self') {
            const file = fileInput?.files[0];

            if (file) {
                const objectUrl = URL.createObjectURL(file);

                showPlayer(`
                    <video controls playsinline
                           style="width:100%;height:auto;">
                        <source src="${objectUrl}">
                    </video>
                `);
                return;
            }

            clearPreview('Bitte eine Videodatei auswählen.');
            return;
        }

        const embed = getEmbedUrl(value, url);

        if (!embed) {
            clearPreview('Die Video-URL konnte nicht erkannt werden.');
            return;
        }

        if (embed.type === 'video') {
            const video = document.createElement('video');
            video.controls = true;
            video.playsInline = true;
            video.style.width = '100%';

            const source = document.createElement('source');
            source.src = embed.url;
            source.type = 'video/mp4';

            video.appendChild(source);
            player.replaceChildren(video);

        } else {
            const iframe = document.createElement('iframe');

            iframe.src = embed.url;
            iframe.width = '640';
            iframe.height = '360';
            iframe.style.maxWidth = '100%';
            iframe.style.aspectRatio = '16 / 9';
            iframe.style.border = '0';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            iframe.title = 'Videovorschau';

            player.replaceChildren(iframe);
        }

        placeholder.hidden = true;


    }

    provider.addEventListener('change', updateProvider);
    urlInput?.addEventListener('input', updatePreview);
    fileInput?.addEventListener('change', updatePreview);

    updateProvider();
});


