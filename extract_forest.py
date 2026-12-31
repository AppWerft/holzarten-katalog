
import json
import time
from pathlib import Path

import osmium
from shapely import wkt
from shapely.geometry import mapping
from shapely.ops import transform
from pyproj import Transformer


# --------------------------------------------------
# Einstellungen
# --------------------------------------------------

BASE = Path(__file__).resolve().parent

PBF_DATEI = Path.home() / "Downloads" / "germany-latest.osm.pbf"
AUSGABE = BASE / "waldgebiete-deutschland.geojson"

MIN_FLAECHE = 50_000  # 5 ha

# Flächentreue Projektion für ganz Deutschland
transformer = Transformer.from_crs(
    "EPSG:4326",
    "EPSG:3035",
    always_xy=True
).transform


# --------------------------------------------------
# Extraktion
# --------------------------------------------------

def main():

    if not PBF_DATEI.exists():
        raise FileNotFoundError(PBF_DATEI)

    print("Starte Waldflächen-Extraktion")
    print(f"Quelle: {PBF_DATEI}")
    print(f"Mindestfläche: {MIN_FLAECHE / 10000} ha")
    print()

    factory = osmium.geom.WKTFactory()

    statistik = {
        "geprueft": 0,
        "wald": 0,
        "gespeichert": 0,
        "zu_klein": 0,
        "fehler": 0
    }

    gesehen = set()
    start = time.time()

    with AUSGABE.open("w", encoding="utf-8") as out:

        out.write('{"type":"FeatureCollection","features":[')

        erstes = True

        # Zwei-Pass-Verarbeitung für Ways und Multipolygon-Relationen.
        processor = (
            osmium.FileProcessor(str(PBF_DATEI))
            .with_locations("sparse_file_array")
            .with_areas()
        )

        for obj in processor:

            if not obj.is_area():
                continue

            statistik["geprueft"] += 1

            tags = {
                tag.k: tag.v
                for tag in obj.tags
            }

            # Nur echte Waldflächen
            if not (
                tags.get("landuse") == "forest"
                or tags.get("natural") == "wood"
            ):
                continue

            statistik["wald"] += 1

            osm_type = "way" if obj.from_way() else "relation"
            osm_id = obj.orig_id()

            key = (osm_type, osm_id)

            if key in gesehen:
                continue

            gesehen.add(key)

            try:

                # Vollständige Geometrie einschließlich Innenringen
                geometry = wkt.loads(
                    factory.create_multipolygon(obj)
                )

                if not geometry.is_valid:
                    geometry = geometry.buffer(0)

                if geometry.is_empty:
                    statistik["fehler"] += 1
                    continue

                # Fläche in m² berechnen
                projected = transform(
                    transformer,
                    geometry
                )

                area = projected.area

                if area < MIN_FLAECHE:
                    statistik["zu_klein"] += 1
                    continue

                feature = {
                    "type": "Feature",
                    "properties": {
                        "osm_type": osm_type,
                        "osm_id": osm_id,
                        "area_m2": round(area),
                        "area_ha": round(area / 10000, 2),
                        "tags": tags
                    },
                    "geometry": mapping(geometry)
                }

                if not erstes:
                    out.write(",")

                json.dump(
                    feature,
                    out,
                    ensure_ascii=False,
                    separators=(",", ":")
                )

                erstes = False
                statistik["gespeichert"] += 1

            except Exception as e:
                statistik["fehler"] += 1
                continue

            if statistik["geprueft"] % 10000 == 0:

                out.flush()

                print(
                    f"Geprüft: {statistik['geprueft']:,} | "
                    f"Wald: {statistik['wald']:,} | "
                    f"Gespeichert: {statistik['gespeichert']:,}"
                )

        out.write("]}")

    dauer = round(time.time() - start, 1)

    print("\nExtraktion abgeschlossen.")
    print(json.dumps(
        statistik,
        indent=2,
        ensure_ascii=False
    ))

    print(f"\nDauer: {dauer} Sekunden")
    print(f"Ausgabe: {AUSGABE}")


if __name__ == "__main__":
    main()
