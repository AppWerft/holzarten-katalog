export function registerShortcodeInit(callback) {

  const init = (root = document) => callback(root);

  // WordPress
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => init(), {
      once: true,
    });
  } else {
    init();
  }

  // Elementor
  window.addEventListener("elementor/frontend/init", () => {

    if (!window.elementorFrontend?.hooks) {
      return;
    }

    window.elementorFrontend.hooks.addAction(
      "frontend/element_ready/shortcode.default",
      ($element) => init($element[0])
    );

  });
}