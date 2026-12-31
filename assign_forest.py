
import json
import time
from pathlib import Path

from shapely.geometry import shape, mapping
from shapely.geometry import Polygon, MultiPolygon, GeometryCollection
from shapely.strtree import STRtree
from shapely import transform as shapely_transform
from pyproj import Transformer


# --------------------------------------------------
# Pfade
# --------------------------------------------------

BASE = Path(__file__).resolve().parent

WALD_DATEI = BASE / "waldgebiete-deutschland.geojson"
GEMEINDEN_DATEI = BASE / "gemeinden.json"
AUSGABE = BASE / "waldgebiete"

AUSGABE.mkdir(parents=True, exist_ok=True)


# --------------------------------------------------
# Koordinatentransformation für Flächenberechnung
# --------------------------------------------------

transformer = Transformer.from_crs(
    "EPSG:4326",
    "EPSG:3035",
    always_xy=True
).transform


def flaechengeometrie(geom):
    """Entfernt nicht-polygonale Bestandteile."""

    if geom.is_empty:
        return None

    if isinstance(geom, (Polygon, MultiPolygon)):
        return geom

    if isinstance(geom, GeometryCollection):
        teile = []

        for teil in geom.geoms:
            polygon = flaechengeometrie(teil)

            if polygon is not None:
                if isinstance(polygon, Polygon):
                    teile.append(polygon)
                else:
                    teile.extend(polygon.geoms)

        if not teile:
            return None

        return MultiPolygon(teile)

    return None


def berechne_flaeche(geom):
    projected = shapely_transform(
        geom,
        transformer,
        interleaved=False
    )
    return projected.area


# --------------------------------------------------
# Daten laden
# --------------------------------------------------

print("Lade Waldflächen ...")

with open(WALD_DATEI, encoding="utf-8") as f:
    waelder = json.load(f)["features"]

print(f"Waldflächen: {len(waelder):,}")

wald_geometrien = []
wald_eigenschaften = []

for feature in waelder:
    try:
        geom = shape(feature["geometry"])

        if geom.is_empty:
            continue

        wald_geometrien.append(geom)
        wald_eigenschaften.append(feature.get("properties", {}))

    except Exception as e:
        print("Waldgeometrie übersprungen:", e)


print("Erstelle räumlichen Index ...")
baum = STRtree(wald_geometrien)

print("Lade Gemeinden ...")

with open(GEMEINDEN_DATEI, encoding="utf-8") as f:
    gemeinden = json.load(f)["features"]

print(f"Gemeinden: {len(gemeinden):,}")


# --------------------------------------------------
# Zuordnung
# --------------------------------------------------

start = time.time()

gespeicherte_gemeinden = 0
gespeicherte_waldstuecke = 0
leere_gemeinden = 0
fehler = 0

for nummer, gemeinde in enumerate(gemeinden, start=1):

    props = gemeinde.get("properties", {})
    ags = str(props.get("AGS", "")).strip()

    if not ags:
        fehler += 1
        continue

    try:
        gemeinde_geom = shape(gemeinde["geometry"])

        if not gemeinde_geom.is_valid:
            gemeinde_geom = gemeinde_geom.buffer(0)

        if gemeinde_geom.is_empty:
            fehler += 1
            continue

        # Nur räumlich mögliche Waldflächen abfragen
        kandidaten = baum.query(gemeinde_geom)

        features = []

        for index in kandidaten:
            wald_geom = wald_geometrien[index]

            if not gemeinde_geom.intersects(wald_geom):
                continue

            # Waldfläche an Gemeindegrenze abschneiden
            schnitt = wald_geom.intersection(gemeinde_geom)

            schnitt = flaechengeometrie(schnitt)

            if schnitt is None or schnitt.is_empty:
                continue

            flaeche = berechne_flaeche(schnitt)

            eigenschaften = dict(wald_eigenschaften[index])

            # Fläche bezieht sich jetzt auf den Gemeindeanteil
            eigenschaften["area_m2"] = round(flaeche, 2)
            eigenschaften["area_ha"] = round(flaeche / 10000, 4)
            eigenschaften["AGS"] = ags
            eigenschaften["gemeinde"] = props.get("GEN", "")

            features.append({
                "type": "Feature",
                "properties": eigenschaften,
                "geometry": mapping(schnitt)
            })

        # Für jede Gemeinde eine Datei erzeugen,
        # auch wenn sie keine Waldflächen enthält.
        ziel = AUSGABE / f"{ags}.geojson"

        with open(ziel, "w", encoding="utf-8") as f:
            json.dump(
                {
                    "type": "FeatureCollection",
                    "features": features
                },
                f,
                ensure_ascii=False,
                separators=(",", ":")
            )

        gespeicherte_gemeinden += 1
        gespeicherte_waldstuecke += len(features)

        if not features:
            leere_gemeinden += 1

    except Exception as e:
        fehler += 1
        print(f"Fehler bei {ags}: {e}")

    if nummer % 250 == 0:
        dauer = time.time() - start

        print(
            f"[{nummer:,}/{len(gemeinden):,}] "
            f"Dateien: {gespeicherte_gemeinden:,} | "
            f"Waldstücke: {gespeicherte_waldstuecke:,} | "
            f"Fehler: {fehler} | "
            f"{dauer:.1f} Sekunden"
        )


# --------------------------------------------------
# Abschluss
# --------------------------------------------------

print("\nZuordnung abgeschlossen.")
print({
    "gemeinden": gespeicherte_gemeinden,
    "waldstuecke": gespeicherte_waldstuecke,
    "gemeinden_ohne_wald": leere_gemeinden,
    "fehler": fehler,
    "dauer_sekunden": round(time.time() - start, 1),
    "ausgabe": str(AUSGABE)
})
