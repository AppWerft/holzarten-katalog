document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('watermark-preview');

    if (!container) return;

    // Flex-Wrapper
    const wrapper = document.createElement('div');
    wrapper.style.display = 'flex';
    wrapper.style.alignItems = 'flex-start';
    wrapper.style.gap = '20px';

    container.appendChild(wrapper);

    // Linke Seite: Vorschau
    const preview = document.createElement('div');
    preview.style.position = 'relative';
    preview.style.flex = '0 0 320px';
    preview.style.width = '320px';
    preview.style.height = '180px';
   preview.style.backgroundImage = `url("${container.dataset['background']}")`;
    preview.style.backgroundSize = 'cover';
    preview.style.backgroundPosition = 'center';
    preview.style.overflow = 'hidden';

    wrapper.appendChild(preview);

    // Rechte Seite: Bedienelemente
    const controls = document.createElement('div');
    controls.style.flex = '1';
    controls.style.minWidth = '250px';

    wrapper.appendChild(controls);
});