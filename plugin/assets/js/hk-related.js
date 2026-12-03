document.addEventListener('DOMContentLoaded', () => {

    function toggleImageSize(type) {
        const checkbox = document.getElementById(`hk_related_${type}_img`);
        const slider = document.getElementById(`hk_related_${type}_imgsize`);

        if (!checkbox || !slider) return;

        const row = slider.closest('tr');

        row.hidden = !checkbox.checked;
    }

    ['origin', 'wood'].forEach(type => {

        const checkbox = document.getElementById(`hk_related_${type}_img`);

        if (!checkbox) return;

        // Initialer Zustand
        toggleImageSize(type);

        // Änderung der Checkbox
        checkbox.addEventListener('change', () => {
            toggleImageSize(type);
        });
    });

});