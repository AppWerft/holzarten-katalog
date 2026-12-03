document.addEventListener('DOMContentLoaded', () => {

    const imageSettings = [
        {
            checkbox: 'hk_related_origin_img',
            wrapper: 'hk_related_origin_imgsize_wrapper'
        },
        {
            checkbox: 'hk_related_wood_img',
            wrapper: 'hk_related_wood_imgsize_wrapper'
        }
    ];

    imageSettings.forEach(({ checkbox, wrapper }) => {

        const checkboxElement = document.getElementById(checkbox);
        const wrapperElement = document.getElementById(wrapper);

        if (!checkboxElement || !wrapperElement) return;
        console.log('OK')
        const toggle = () => {
            console.log('toggle')
            wrapperElement.hidden = !checkboxElement.checked;
        };

        // Initialzustand
        toggle();

        // Änderung
        checkboxElement.addEventListener('change', toggle);
    });

});