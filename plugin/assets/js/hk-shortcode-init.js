export function registerShortcodeInit(callback) {

  const init = (root = document) => callback(root);

  // WordPress
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => init());
  } else {
    init();
  }

  // Elementor
  jQuery(window).on("elementor/frontend/init", () => {
    elementorFrontend.hooks.addAction(
      "frontend/element_ready/shortcode.default",
      ($element) => init($element[0])
    );
  });
}