console.log('HK Tree Carousel: Script geladen');

function testTreeCarousel() {

    const carousels = document.querySelectorAll('.hk-tree-carousel');

    console.log('Anzahl Karussells:', carousels.length);

    carousels.forEach((carousel, index) => {
        console.log('Karussell ' + index, carousel);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', testTreeCarousel);
} else {
    testTreeCarousel();
}


document.addEventListener('DOMContentLoaded', () => {
    console.log('#1 DOMContentLoaded')
    document.querySelectorAll('.hk-tree-carousel').forEach(carousel => {
        console.log('#2 '+carousel)
         setTimeout(() => {
        console.log(
            '#3 Anzahl nach 1 Sekunde:',
            document.querySelectorAll('.hk-tree-carousel').length
        );
    }, 1000);
        const track = carousel.querySelector('.hk-tree-carousel-track');
        const viewport = carousel.querySelector('.hk-tree-carousel-viewport');
        const items = [...track.children];

        const prev = carousel.querySelector('.hk-tree-prev');
        const next = carousel.querySelector('.hk-tree-next');

        let index = 0;

        function getVisibleItems() {
            if (window.innerWidth <= 450) return 1;
            if (window.innerWidth <= 700) return 2;
            return 3;
        }

        function update() {
            console.log('update')
            const visible = getVisibleItems();
            const maxIndex = Math.max(0, items.length - visible);

            index = Math.min(index, maxIndex);

            const itemWidth = items[0].getBoundingClientRect().width;
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

            track.style.transform =
                `translateX(-${index * (itemWidth + gap)}px)`;

            prev.disabled = index === 0;
            next.disabled = index >= maxIndex;
        }

        // Pfeile
        prev.addEventListener('click', () => {
            index = Math.max(0, index - 1);
            update();
        });

        next.addEventListener('click', () => {
            const maxIndex = Math.max(0, items.length - getVisibleItems());
            index = Math.min(maxIndex, index + 1);
            update();
        });

        // Wischen
        let startX = 0;
        let startY = 0;
        let isDragging = false;

        viewport.addEventListener('pointerdown', event => {
            startX = event.clientX;
            startY = event.clientY;
            isDragging = true;
        });

        viewport.addEventListener('pointerup', event => {
            if (!isDragging) return;

            isDragging = false;

            const diffX = event.clientX - startX;
            const diffY = event.clientY - startY;

            if (
                Math.abs(diffX) < 40 ||
                Math.abs(diffX) < Math.abs(diffY)
            ) {
                return;
            }

            const maxIndex = Math.max(0, items.length - getVisibleItems());

            index = diffX < 0
                ? Math.min(maxIndex, index + 1)
                : Math.max(0, index - 1);

            update();
        });

        viewport.addEventListener('pointercancel', () => {
            isDragging = false;
        });

        window.addEventListener('resize', update);

        update();
    });

});