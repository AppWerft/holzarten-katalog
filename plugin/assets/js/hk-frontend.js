document.querySelectorAll('.hk-description-toggle').forEach(button => {
    button.addEventListener('click', () => {
        const description = button.previousElementSibling;
        console.log(description)
        const expanded = description.classList.toggle('is-expanded');

        button.innerHTML = expanded ? '⌃' : '⌄';
        button.title = expanded ? 'Weniger anzeigen' : 'Weiterlesen';
    });
});