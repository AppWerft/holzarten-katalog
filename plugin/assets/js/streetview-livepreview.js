document.addEventListener("DOMContentLoaded", () => {

    const input = document.getElementById("hk_fundortstreetview");
    const preview = document.getElementById("hk-streetview-preview");

    if (!input || !preview) return;

    function extractUrl(value) {

        value = value.trim();

        // Direkte URL
        if (/^https:\/\/www\.google\.com\/maps\/embed\?/.test(value)) {
            return value;
        }

        // iframe-Code
        const doc = new DOMParser().parseFromString(value, "text/html");
        const iframe = doc.querySelector("iframe");

        return iframe?.getAttribute("src") || "";
    }

    function updatePreview() {

        const url = extractUrl(input.value);

        preview.replaceChildren();

        if (!url) return;

        try {
            const parsed = new URL(url);

            if (
                parsed.protocol !== "https:" ||
                parsed.hostname !== "www.google.com" ||
                parsed.pathname !== "/maps/embed"
            ) return;

            const iframe = document.createElement("iframe");

            iframe.src = url;
            iframe.width = "100%";
            iframe.height = "340";
            iframe.style.border = "0";
            iframe.loading = "lazy";
            iframe.allowFullscreen = true;

            preview.appendChild(iframe);

        } catch (error) {
            console.warn("Ungültige Streetview-URL", error);
        }
    }

    input.addEventListener("input", updatePreview);

    updatePreview();
});