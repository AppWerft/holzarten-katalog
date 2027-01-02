
import gemeindeRepository from "./gemeinderepository.js";

export default class MapSearchResults {

  constructor(container, options = {}) {
    this.container = container;
    this.onSelect = options.onSelect ?? null;
  }

  /**
   * Photon-Treffer nach Tourismusregionen gruppieren
   * und innerhalb der Gruppen sortieren.
   */
  group(features) {
    const groups = new Map();

    features.forEach((feature) => {
      const [lng, lat] = feature.geometry.coordinates;
      const gemeinden = gemeindeRepository.getAGByPosition([lat, lng]);

      const region =
        gemeinden[0]?.properties.destatis?.travel_desc ??
        "Weitere Regionen";

      if (!groups.has(region)) {
        groups.set(region, {
          features: [],
          names: new Set(),
        });
      }

      const group = groups.get(region);
      const name = this.getName(feature);

      // Identische Anzeigen innerhalb einer Region vermeiden
      if (group.names.has(name)) return;

      group.names.add(name);
      group.features.push(feature);
    });

    return [...groups.entries()]
      .sort(([a], [b]) => a.localeCompare(b, "de"))
      .map(([region, group]) => ({
        region,
        features: this.sort(group.features),
      }));
  }

  /**
   * Treffer nach Objektart sortieren.
   */
  sort(features) {
    const getPriority = (feature) => {
      const p = feature.properties;

      if (
        ["city", "town", "village", "municipality", "hamlet", "locality"]
          .includes(p.type)
      ) return 0;

      if (["district", "suburb", "borough", "county"].includes(p.type)) {
        return 1;
      }

      if (p.street || p.housenumber || p.osm_value === "residential") {
        return 2;
      }

      return 1;
    };

    return [...features].sort((a, b) => {
      const priority = getPriority(a) - getPriority(b);
      if (priority !== 0) return priority;

      return (a.properties.name || "").localeCompare(
        b.properties.name || "", "de"
      );
    });
  }

  /**
   * Anzeigetext eines Treffers erzeugen.
   */
  getName(feature) {
    const p = feature.properties;

    return [
      p.name,
      p.street,
      p.housenumber,
      p.postcode,
      p.city,
    ].filter(Boolean).join(", ");
  }

  /**
   * Ergebnisliste rendern.
   */
  render(features) {
    this.container.innerHTML = "";

    const groups = this.group(features);

    groups.forEach(({ region, features }) => {
      const heading = document.createElement("div");
      heading.className = "hk-search-region";
      heading.textContent = region;
      this.container.appendChild(heading);

      features.forEach((feature) => {
        const name = this.getName(feature);

        const item = document.createElement("div");
        item.className = "hk-search-result";
        item.textContent = name;

        item.addEventListener("click", () => {
          this.onSelect?.(feature, name);
        });

        this.container.appendChild(item);
      });
    });
  }
}
