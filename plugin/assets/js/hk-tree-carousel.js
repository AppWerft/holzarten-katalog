
import { registerShortcodeInit } from "./hk-shortcode-init.js";

console.log("||||||||||||  HK Tree Carousel: Script geladen");

function initTreeCarousels(scope = document) {
  console.log("INIT TREE CAROUSELS", scope);
  // Auch dann funktionieren, wenn scope selbst ein Carousel ist.
  const carousels = [
    ...(scope.matches?.(".hk-tree-carousel") ? [scope] : []),
    ...scope.querySelectorAll(".hk-tree-carousel"),
  ];

  carousels.forEach((carousel, carouselIndex) => {

    // Mehrfache Initialisierung verhindern
    if (carousel.dataset.initialized === "true") return;

    const track = carousel.querySelector(".hk-tree-carousel-track");
    const viewport = carousel.querySelector(".hk-tree-carousel-viewport");
    const prev = carousel.querySelector(".hk-tree-prev");
    const next = carousel.querySelector(".hk-tree-next");

    // DOM-Struktur prüfen
    if (!track || !viewport || !prev || !next || !track.children.length) {
      console.warn("HK Tree Carousel: Unvollständiger Aufbau", carousel);
      return;
    }

    const items = [...track.children];

    if (!items.length) return;

    // Erst jetzt als initialisiert markieren
    carousel.dataset.initialized = "true";

    console.log("Karussell " + carouselIndex, carousel);

    let selectedTree = null;
    let index = 0;

    // --------------------------------------------------
    // Urnen filtern
    // --------------------------------------------------

    const filterUrns = (treeCode) => {
      // Bewusst dokumentweit: Urnen können außerhalb des
      // Carousel-Containers im zugehörigen Shortcode stehen.
      document.querySelectorAll(".hk-urn-product").forEach((urne) => {
        urne.style.display =
          treeCode === null || urne.dataset.treecode === treeCode
            ? ""
            : "none";
      });
    };

    // --------------------------------------------------
    // Holzarten auswählen
    // --------------------------------------------------

    items.forEach((item) => {
      item.addEventListener("click", () => {
         console.log("BAUM ANGEKLICKT:", item.dataset.treeid);
        const treeId = item.dataset.treeid;
        const treeCode = item.dataset.treecode;

        // Erneuter Klick hebt die Auswahl auf
        selectedTree = selectedTree === treeId ? null : treeId;

        // Holzarten markieren
        items.forEach((otherItem) => {
          otherItem.classList.toggle(
            "is-dimmed",
            selectedTree !== null &&
              otherItem.dataset.treeid !== selectedTree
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

    // --------------------------------------------------
    // Responsive Darstellung
    // --------------------------------------------------

    function getVisibleItems() {
      if (window.innerWidth <= 450) return 1;
      if (window.innerWidth <= 700) return 2;
      return 3;
    }

    // --------------------------------------------------
    // Karussell aktualisieren
    // --------------------------------------------------

    function update() {
      const visible = getVisibleItems();
      const maxIndex = Math.max(0, items.length - visible);

      index = Math.min(index, maxIndex);

      const itemWidth = items[0].getBoundingClientRect().width;

      // Element kann beispielsweise in Elementor zunächst verborgen sein
      if (!itemWidth) return;

      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

      viewport.scrollTo({
        left: index * (itemWidth + gap),
        behavior: "smooth",
      });

      prev.disabled = index === 0;
      next.disabled = index >= maxIndex;
    }

    // --------------------------------------------------
    // Pfeile
    // --------------------------------------------------

    prev.addEventListener("click", () => {
      index = Math.max(0, index - 1);
      update();
    });

    next.addEventListener("click", () => {
      const maxIndex = Math.max(0, items.length - getVisibleItems());

      index = Math.min(maxIndex, index + 1);
      update();
    });

    // --------------------------------------------------
    // Wischen / Pointer-Steuerung
    // --------------------------------------------------

    let startX = 0;
    let startY = 0;
    let isDragging = false;

    viewport.addEventListener("pointerdown", (event) => {
      if (!event.isPrimary || event.button !== 0) return;

      startX = event.clientX;
      startY = event.clientY;
      isDragging = true;

    //  viewport.setPointerCapture(event.pointerId);
    });

    viewport.addEventListener("pointerup", (event) => {
      if (!isDragging) return;

      isDragging = false;

      const diffX = event.clientX - startX;
      const diffY = event.clientY - startY;

      // Kleine Bewegungen oder vertikales Wischen ignorieren
      if (Math.abs(diffX) < 40 || Math.abs(diffX) < Math.abs(diffY)) {
        return;
      }

      const maxIndex = Math.max(0, items.length - getVisibleItems());

      index =
        diffX < 0
          ? Math.min(maxIndex, index + 1)
          : Math.max(0, index - 1);

      update();
    });

    viewport.addEventListener("pointercancel", () => {
      isDragging = false;
    });

    // --------------------------------------------------
    // Fenstergröße
    // --------------------------------------------------

    window.addEventListener("resize", update);

    // --------------------------------------------------
    // Initialisieren
    // --------------------------------------------------

    update();
  });
}

// --------------------------------------------------
// WordPress und Elementor
// --------------------------------------------------

registerShortcodeInit(initTreeCarousels);
