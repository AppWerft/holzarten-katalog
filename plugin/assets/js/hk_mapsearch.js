
class MapSearch {
    constructor(container, options = {}, callbacks = {}) {
        this.container = container;

        this.options = {
            limit: 10,
            lang: "de",
            countrycode: "DE",
            delay: 350,
            ...options,
        };

        this.callbacks = {
            onFound: () => {},
            onSelect: () => {},
            ...callbacks,
        };

        this.init();
    }


    init() {
        this.searchInput.addEventListener("input", () => {
            const searchTerm = this.searchInput.value.trim();

            clearTimeout(this.searchTimer);

            if (searchTerm.length < 3) {
                this.searchResults.innerHTML = "";
                return;
            }

            this.searchTimer = setTimeout(
                () => this.getPosition(searchTerm),
                this.options.delay
            );
        });

        this.searchInput.addEventListener("focus", () => {
            this.searchInput.value = "";
            this.searchResults.innerHTML = "";
        });
    }

    async getPosition(searchTerm) {
        this.searchController?.abort();

        const controller = new AbortController();
        this.searchController = controller;

        this.searchResults.innerHTML = `
            <div class="hk-search-loading">
                <span class="hk-search-spinner"></span>
                <span>Suche läuft …</span>
            </div>
        `;

        try {
            const params = new URLSearchParams({
                q: searchTerm,
                limit: this.options.limit,
                lang: this.options.lang,
                countrycode: this.options.countrycode,
            });

            const response = await fetch(
                `https://photon.komoot.io/api/?${params}`,
                { signal: controller.signal }
            );

            if (!response.ok) {
                throw new Error(`HTTP-Fehler: ${response.status}`);
            }

            const data = await response.json();

            if (this.searchController !== controller) return;

            this.searchResults.innerHTML = "";

            data.features.forEach((feature) => {
                const properties = feature.properties;
                const coordinates = feature.geometry.coordinates;

                const name = [
                    properties.name,
                    properties.street,
                    properties.housenumber,
                    properties.postcode,
                    properties.city,
                    properties.country,
                ].filter(Boolean).join(", ");

                const item = document.createElement("div");

                item.className = "hk-search-result";
                item.textContent = name;

                item.addEventListener("click", () => {
                    this.setPosition({
                        lat: coordinates[1],
                        lng: coordinates[0],
                    });

                    this.searchInput.value = name;
                    this.searchResults.innerHTML = "";
                });

                this.searchResults.appendChild(item);
            });

        } catch (error) {
            if (error.name !== "AbortError") {
                console.error("Fehler bei der Ortssuche:", error);

                if (this.searchController === controller) {
                    this.searchResults.textContent =
                        "Die Suche ist fehlgeschlagen.";
                }
            }
        } finally {
            if (this.searchController === controller) {
                this.searchController = null;
            }
        }
    }

    destroy() {
        clearTimeout(this.searchTimer);
        this.searchController?.abort();
    }
}
