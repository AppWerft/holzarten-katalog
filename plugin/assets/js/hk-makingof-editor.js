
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

    function updateProvider() {

        const value = provider.value;

        // Anbieterlogo
        if (logos[value]) {
            logo.src = hkMakingOf.logoUrl + logos[value];
            logo.style.display = '';
        } else {
            logo.removeAttribute('src');
            logo.style.display = 'none';
        }

        // Upload oder URL-Eingabe
        document.querySelectorAll('.hk-provider-self').forEach(element => {
            element.hidden = value !== 'self';
        });

        document.querySelectorAll('.hk-provider-url').forEach(element => {
            element.hidden = !['youtube', 'vimeo', 'odysee'].includes(value);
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

    function getEmbedUrl(value, url) {

        try {
            const parsed = new URL(url);

            if (value === 'youtube') {
                let id = '';

                if (parsed.hostname === 'youtu.be') {
                    id = parsed.pathname.split('/')[1];
                } else if (
                    ['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(parsed.hostname)
                ) {
                    if (parsed.pathname === '/watch') {
                        id = parsed.searchParams.get('v');
                    } else {
                        const match = parsed.pathname.match(/^\/(?:embed|shorts)\/([^/?]+)/);
                        id = match ? match[1] : '';
                    }
                }

                return id
                    ? 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id)
                    : null;
            }

            if (value === 'vimeo') {
                if (!['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(parsed.hostname)) {
                    return null;
                }

                const match = parsed.pathname.match(/\/(?:video\/)?(\d+)/);
                return match
                    ? 'https://player.vimeo.com/video/' + match[1]
                    : null;
            }

            if (value === 'odysee') {
                if (!['odysee.com', 'www.odysee.com'].includes(parsed.hostname)) {
                    return null;
                }

                const path = parsed.pathname.replace(/^\/\$/, '');
                return path
                    ? 'https://odysee.com/$/embed/' + path.replace(/^\/+/, '')
                    : null;
            }

        } catch (error) {
            return null;
        }

        return null;
    }

    function updatePreview() {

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

        const url = urlInput?.value.trim();

        if (!url) {
            clearPreview();
            return;
        }

        const embedUrl = getEmbedUrl(value, url);

        if (!embedUrl) {
            clearPreview('Die Video-URL konnte nicht erkannt werden.');
            return;
        }

        const iframe = document.createElement('iframe');

        iframe.src = embedUrl;
        iframe.width = '640';
        iframe.height = '360';
        iframe.style.maxWidth = '100%';
        iframe.style.aspectRatio = '16 / 9';
        iframe.style.border = '0';
        iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        iframe.allowFullscreen = true;
        iframe.title = 'Videovorschau';

        player.replaceChildren(iframe);
        placeholder.hidden = true;
    }

    provider.addEventListener('change', updateProvider);
    urlInput?.addEventListener('input', updatePreview);
    fileInput?.addEventListener('change', updatePreview);

    updateProvider();
});
