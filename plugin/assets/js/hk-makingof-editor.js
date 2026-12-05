
document.addEventListener('DOMContentLoaded', () => {

    const provider = document.getElementById('hk_making_of_provider');
    const logo = document.getElementById('hk-provider-logo');

    if (!provider || !logo) return;

    const logos = {
        youtube: 'youtube.svg',
        vimeo: 'vimeo.svg',
        odysee: 'odysee.svg'
    };

    const baseUrl = hkMakingOf.logoUrl;

    function updateProvider() {

        const value = provider.value;

        // Anbieterlogo
        if (logos[value]) {
            logo.src = baseUrl + logos[value];
            logo.style.display = '';
        } else {
            logo.removeAttribute('src');
            logo.style.display = 'none';
        }

        // Selbst gehostetes Video
        document.querySelectorAll('.hk-provider-self').forEach(element => {
            element.hidden = value !== 'self';
        });

        // Externe Videoanbieter
        document.querySelectorAll('.hk-provider-url').forEach(element => {
            element.hidden = !['youtube', 'vimeo', 'odysee'].includes(value);
        });
    }

    provider.addEventListener('change', updateProvider);

    updateProvider();
});
