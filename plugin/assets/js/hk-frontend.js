document.querySelectorAll('.hk-description-toggle').forEach(button => {
    button.addEventListener('click', () => {
        const description = button.previousElementSibling;
        const expanded = description.classList.toggle('is-expanded');

        button.textContent = expanded
            ? 'Weniger anzeigen'
            : 'Beschreibung weiterlesen';
    });
});