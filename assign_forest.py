
import json
import time
from pathlib import Path

from shapely.geometry import (
    shape,
    Polygon,
    MultiPolygon,
    GeometryCollection
)
from shapely.strtree import STRtree
from shapely import transform as shapely_transform
from pyproj import Transformer


# --------------------------------------------------
# Einstellungen
# --------------------------------------------------

BASE = Path(__file__).resolve().parent

WALD_DATEI = BASE / "waldgebiete-deutschland.geojson"
GEMEINDEN_DATEI = BASE / "gemeinden.json"
AUSGABE = BASE / "waldgebiete-deutschland"

AUSGABE.mkdir(parents=True, exist_ok=True)

# Google Encoded Polyline
POLYLINE_PRECISION = 5

# Vereinfachung in Metern
SIMPLIFY_TOLERANCE = 5


# --------------------------------------------------
# Koordinatentransformation
# --------------------------------------------------

to_metric = Transformer.from_crs(
    "EPSG:4326",
    "EPSG:3035",
    always_xy=True
).transform

to_wgs84 = Transformer.from_crs(
    "EPSG:3035",
    "EPSG:4326",
    always_xy=True
).transform


# --------------------------------------------------
# Google Encoded Polyline
# --------------------------------------------------

def encode_polyline(coordinates, precision=5):

    factor = 10 ** precision

    result = []
    previous_lat = 0
    previous_lng = 0

    for lng, lat, *_ in coordinates:

        current_lat = round(lat * factor)
        current_lng = round(lng * factor)

        delta_lat = current_lat - previous_lat
        delta_lng = current_lng - previous_lng

        previous_lat = current_lat
        previous_lng = current_lng

        for value in (delta_lat, delta_lng):

            value = ~(value << 1) if value < 0 else (value << 1)

            while value >= 0x20:
                result.append(
                    chr((0x20 | (value & 0x1F)) + 63)
                )
                value >>= 5

            result.append(chr(value + 63))

    return "".join(result)


def encode_polygon(polygon):

    return [
        encode_polyline(
            polygon.exterior.coords,
            POLYLINE_PRECISION
        ),
        *[
            encode_polyline(
                ring.coords,
                POLYLINE_PRECISION
            )
            for ring in polygon.interiors
        ]
    ]


def encode_geometry(geom):

    if isinstance(geom, Polygon):
        return {
            "type": "Polygon",
            "coordinates": encode_polygon(geom)
        }

    if isinstance(geom, MultiPolygon):
        return {
            "type": "MultiPolygon",
            "coordinates": [
                encode_polygon(polygon)
                for polygon in geom.geoms
            ]
        }

    return None


# --------------------------------------------------
# Polygonbestandteile extrahieren
# --------------------------------------------------

def polygon_parts(geom):

    if geom is None or geom.is_empty:
        return []

    if isinstance(geom, Polygon):
        return [geom]

    if isinstance(geom, MultiPolygon):
        return list(geom.geoms)

    if isinstance(geom, GeometryCollection):

        result = []

        for part in geom.geoms:
            result.extend(polygon_parts(part))

        return result

    return []


# --------------------------------------------------
# Waldflächen laden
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

        wald_eigenschaften.append(
            feature.get("properties", {})
        )

    except Exception as e:
        print("Waldgeometrie übersprungen:", e)


print("Erstelle räumlichen Index ...")
baum = STRtree(wald_geometrien)


# --------------------------------------------------
# Gemeinden laden
# --------------------------------------------------

print("Lade Gemeinden ...")

with open(GEMEINDEN_DATEI, encoding="utf-8") as f:
    gemeinden = json.load(f)["features"]

print(f"Gemeinden: {len(gemeinden):,}")


# --------------------------------------------------
# Zuordnung und Kodierung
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
        print(f"Gemeinde {nummer}: Keine AGS vorhanden")
        continue

    try:

        # Gemeindegeometrie laden
        gemeinde_geom = shape(gemeinde["geometry"])

        # Ungültige Geometrien reparieren
        if not gemeinde_geom.is_valid:
            gemeinde_geom = gemeinde_geom.buffer(0)

        # Leere Geometrien behandeln
        if gemeinde_geom.is_empty:
            print(f"Leere Gemeindegeometrie: {ags}")
            gemeinde_geom = None

        features = []

        # Nur Gemeinden mit gültiger Geometrie verarbeiten
        if gemeinde_geom is not None:

            kandidaten = baum.query(gemeinde_geom)

            for index in kandidaten:

                wald_geom = wald_geometrien[index]

                if not gemeinde_geom.intersects(wald_geom):
                    continue

                # Waldfläche an Gemeindegrenze abschneiden
                schnitt = wald_geom.intersection(
                    gemeinde_geom
                )

                teile = polygon_parts(schnitt)

                if not teile:
                    continue

                schnitt = (
                    teile[0]
                    if len(teile) == 1
                    else MultiPolygon(teile)
                )

                # In Meter umwandeln
                metric = shapely_transform(
                    schnitt,
                    to_metric,
                    interleaved=False
                )

                # Vereinfachen
                metric = metric.simplify(
                    SIMPLIFY_TOLERANCE,
                    preserve_topology=True
                )

                if metric.is_empty:
                    continue

                # Zurück nach WGS84
                schnitt = shapely_transform(
                    metric,
                    to_wgs84,
                    interleaved=False
                )

                teile = polygon_parts(schnitt)

                if not teile:
                    continue

                schnitt = (
                    teile[0]
                    if len(teile) == 1
                    else MultiPolygon(teile)
                )

                # Fläche nach Vereinfachung berechnen
                flaeche = metric.area

                eigenschaften = dict(
                    wald_eigenschaften[index]
                )

                eigenschaften["area_m2"] = round(
                    flaeche, 2
                )

                eigenschaften["area_ha"] = round(
                    flaeche / 10000, 4
                )

                eigenschaften["AGS"] = ags
                eigenschaften["gemeinde"] = props.get(
                    "GEN", ""
                )

                encoded_geometry = encode_geometry(
                    schnitt
                )

                if encoded_geometry is None:
                    continue

                features.append({
                    "type": "Feature",
                    "properties": eigenschaften,
                    "geometry": encoded_geometry
                })

        # --------------------------------------------------
        # Datei pro AGS schreiben
        # Auch wenn keine Waldflächen vorhanden sind!
        # --------------------------------------------------

        ziel = AUSGABE / f"{ags}.json"

        with open(ziel, "w", encoding="utf-8") as f:

            json.dump(
                {
                    "type": "FeatureCollection",
                    "encoding": "google-encoded-polyline",
                    "precision": POLYLINE_PRECISION,
                    "simplify_meters": SIMPLIFY_TOLERANCE,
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

    # Fortschrittsanzeige
    if nummer % 250 == 0:

        dauer = time.time() - start

        print(
            f"[{nummer:,}/{len(gemeinden):,}] "
            f"Dateien: {gespeicherte_gemeinden:,} | "
            f"Waldstücke: {gespeicherte_waldstuecke:,} | "
            f"Leere Gemeinden: {leere_gemeinden:,} | "
            f"Fehler: {fehler} | "
            f"{dauer:.1f} Sekunden"
        )


# --------------------------------------------------
# Abschluss
# --------------------------------------------------

print("\nZuordnung und Kodierung abgeschlossen.")

print({
    "gemeinden": gespeicherte_gemeinden,
    "waldstuecke": gespeicherte_waldstuecke,
    "gemeinden_ohne_wald": leere_gemeinden,
    "fehler": fehler,
    "dauer_sekunden": round(time.time() - start, 1),
    "ausgabe": str(AUSGABE)
})
