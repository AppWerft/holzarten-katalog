console.log('Einbindung hk-menu.js');

document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('.hk-tabs input[type="radio"]');

    function activateTab() {
        const slug = window.location.hash.substring(1);
        if (!slug) return;

        const tab = document.querySelector(
            `#hk-tab-hk_kataloge_${slug}`
        );

        if (tab) {
            tab.checked = true;
        }
    }

    tabs.forEach(tab => {
        tab.addEventListener('change', () => {
            if (tab.checked) {
                history.replaceState(
                    null,
                    '',
                    '#' + tab.id.replace('hk-tab-hk_kataloge_', '')
                );
            }
        });
    });

    activateTab();
});