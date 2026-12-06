document.addEventListener('DOMContentLoaded', () => {
    const list = document.querySelector('#hk-product-details-sortable');
    const input = document.querySelector('#hk-product-details-order');
    console.log(list, input)
    if (!list || !input) return;
    console.log('drin')
    let draggedItem = null;

    list.addEventListener('dragstart', (event) => {
        draggedItem = event.target.closest('.hk-sortable-item');

        if (!draggedItem) return;

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', draggedItem.dataset.id);
        draggedItem.classList.add('is-dragging');
    });

    list.addEventListener('dragover', (event) => {
        event.preventDefault();

        const target = event.target.closest('.hk-sortable-item');

        if (!target || target === draggedItem) return;

        const rect = target.getBoundingClientRect();
        const after = event.clientY > rect.top + rect.height / 2;

        list.insertBefore(draggedItem, after ? target.nextSibling : target);
    });

    list.addEventListener('dragend', () => {
        if (draggedItem) {
            draggedItem.classList.remove('is-dragging');
        }

        draggedItem = null;
        input.value = [...list.querySelectorAll('.hk-sortable-item')]
            .map(item => item.dataset.id)
            .join(',');
    });
});