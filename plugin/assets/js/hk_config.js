let config = {};

const element = document.getElementById("hk-global-config");

if (element) {
    try {
        config = JSON.parse(element.dataset.config || "{}");
    } catch (error) {
        console.error("HK-Konfiguration fehlerhaft:", error);
    }
}

export default config;
