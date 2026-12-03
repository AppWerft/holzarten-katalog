document.addEventListener('DOMContentLoaded', () => {

    const imageSettings = [
        {
            checkbox: 'hk_related_origin_img',
            wrapper: 'hk_related_origin_imgsize_wrapper',
            range: 'hk_related_origin_imgsize',
            output: 'hk_related_origin_imgsize_value'
        },
        {
            checkbox: 'hk_related_wood_img',
            wrapper: 'hk_related_wood_imgsize_wrapper',
            range: 'hk_related_wood_imgsize',
            output: 'hk_related_wood_imgsize_value'
        }
    ];

    // Bildoptionen
    imageSettings.forEach(({ checkbox, wrapper, range, output }) => {

        const checkboxElement = document.getElementById(checkbox);
        const wrapperElement = document.getElementById(wrapper);
        const rangeElement = document.getElementById(range);
        const outputElement = document.getElementById(output);

        if (!checkboxElement || !wrapperElement) return;

        const toggle = () => {
            wrapperElement.hidden = !checkboxElement.checked;
        };

        toggle();
        checkboxElement.addEventListener('change', toggle);

        // Bildgröße live anzeigen
        if (rangeElement && outputElement) {
            const updateValue = () => {
                outputElement.textContent = rangeElement.value + ' px';
            };

            rangeElement.addEventListener('input', updateValue);
            updateValue();
        }
    });

    // Spaltenzahl live anzeigen
    const commonRange = document.getElementById('hk_related_common_cols');
    const commonOutput = document.getElementById('hk_related_common_cols_value');

    if (commonRange && commonOutput) {
        const updateCols = () => commonOutput.textContent = commonRange.value;
        commonRange.addEventListener('input', updateCols);
        updateCols();
    }

});