console.log("HK Tree Carousel: Script geladen");

function initTreeCarousels(scope = document) {
  const carousels = scope.querySelectorAll(".hk-tree-carousel");
  carousels.forEach((carousel, carouselIndex) => {
    // Mehrfache Initialisierung verhindern
    if (carousel.dataset.initialized === "true") {
      return;
    }

    carousel.dataset.initialized = "true";

    console.log("Karussell " + carouselIndex, carousel);

    const track = carousel.querySelector(".hk-tree-carousel-track");
    const viewport = carousel.querySelector(".hk-tree-carousel-viewport");
    const prev = carousel.querySelector(".hk-tree-prev");
    const next = carousel.querySelector(".hk-tree-next");

    if (!track || !viewport || !prev || !next || !track.children.length) {
      console.warn("HK Tree Carousel: Unvollständiger Aufbau");
      return;
    }

    const items = [...track.children];

    let selectedTree = null;

    // Urnen filtern
    const filterUrns = (treeCode) => {
      const urnen = document.querySelectorAll(".hk-urn-product");

      console.log("Filtercode:", treeCode);
      console.log("Anzahl Urnen:", urnen.length);

      urnen.forEach((urne) => {
        const urnCode = urne.dataset.treecode;

        console.log({
          urnCode,
          treeCode,
          match: urnCode === treeCode,
        });
        urne.style.display =
  treeCode === null || urnCode === treeCode
    ? ""
    : "none";
        urne.hidden = treeCode !== null && urnCode !== treeCode;
      });
    };

    // Holzarten auswählen
    items.forEach((item) => {
      item.addEventListener("click", () => {
        const treeId = item.dataset.treeid;
        const treeCode = item.dataset.treecode;

        // Erneuter Klick hebt die Auswahl auf
        selectedTree = selectedTree === treeId ? null : treeId;
        // Holzarten markieren
        items.forEach((otherItem) => {
          otherItem.classList.toggle(
            "is-dimmed",
            selectedTree !== null && otherItem.dataset.treeid !== selectedTree,
          );
        });

        // Urnen filtern
        filterUrns(selectedTree !== null ? treeCode : null);

        // Ausgewählten Baum in die Mitte scrollen
        if (selectedTree !== null) {
          const itemCenter = item.offsetLeft + item.offsetWidth / 2;
          const viewportCenter = viewport.clientWidth / 2;

          viewport.scrollTo({
            left: itemCenter - viewportCenter,
            behavior: "smooth",
          });
        }
      });
    });

    let index = 0;

    function getVisibleItems() {
      if (window.innerWidth <= 450) return 1;
      if (window.innerWidth <= 700) return 2;
      return 3;
    }

    function update() {
      const visible = getVisibleItems();
      const maxIndex = Math.max(0, items.length - visible);

      index = Math.min(index, maxIndex);

      const itemWidth = items[0].getBoundingClientRect().width;
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

      viewport.scrollTo({
        left: index * (itemWidth + gap),
        behavior: "smooth",
      });

      prev.disabled = index === 0;
      next.disabled = index >= maxIndex;
    }

    // Pfeile
    prev.addEventListener("click", () => {
      index = Math.max(0, index - 1);
      update();
    });

    next.addEventListener("click", () => {
      const maxIndex = Math.max(0, items.length - getVisibleItems());
      index = Math.min(maxIndex, index + 1);
      update();
    });

    // Wischen
    let startX = 0;
    let startY = 0;
    let isDragging = false;

    viewport.addEventListener("pointerdown", (event) => {
      startX = event.clientX;
      startY = event.clientY;
      isDragging = true;
    });

    viewport.addEventListener("pointerup", (event) => {
      if (!isDragging) return;

      isDragging = false;

      const diffX = event.clientX - startX;
      const diffY = event.clientY - startY;

      if (Math.abs(diffX) < 40 || Math.abs(diffX) < Math.abs(diffY)) {
        return;
      }

      const maxIndex = Math.max(0, items.length - getVisibleItems());

      index =
        diffX < 0 ? Math.min(maxIndex, index + 1) : Math.max(0, index - 1);

      update();
    });

    viewport.addEventListener("pointercancel", () => {
      isDragging = false;
    });

    window.addEventListener("resize", update);

    update();
  });
}

// Normales WordPress-Frontend
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", () => {
    initTreeCarousels();
  });
} else {
  initTreeCarousels();
}

// Elementor
jQuery(window).on("elementor/frontend/init", () =>
  elementorFrontend.hooks.addAction(
    "frontend/element_ready/shortcode.default",
    ($e) => initTreeCarousels($e[0]),
  ),
);
