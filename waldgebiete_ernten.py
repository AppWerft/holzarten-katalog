
import json
import time
import random
from pathlib import Path

import requests
from shapely.geometry import shape, Polygon, mapping
from shapely.ops import transform
from pyproj import Transformer


# --------------------------------------------------
# Einstellungen
# --------------------------------------------------

BASE = Path(__file__).resolve().parent

GEMEINDEN_DATEI = BASE / "gemeinden.json"
AUSGABE = BASE / "waldgebiete"

OVERPASS_URL = "https://overpass-api.de/api/interpreter"

MIN_FLAECHE = 50_000
PAUSE = 10
MAX_VERSUCHE = 5

SIMPLIFY = 0.0003

AUSGABE.mkdir(exist_ok=True)

session = requests.Session()
session.headers.update({
    "User-Agent": "HolzartenKatalog-Waldgebiete/1.0"
})


# --------------------------------------------------
# Checkpoint / Wiederaufnahme
# --------------------------------------------------

def ist_fertig(datei):

    if not datei.exists():
        return False

    try:
        daten = json.loads(
            datei.read_text(encoding="utf-8")
        )

        return (
            daten.get("type") == "FeatureCollection"
            and isinstance(daten.get("features"), list)
        )

    except (OSError, json.JSONDecodeError):
        return False


def sicher_speichern(datei, daten):

    temp = datei.with_suffix(".geojson.tmp")

    temp.write_text(
        json.dumps(daten, ensure_ascii=False),
        encoding="utf-8"
    )

    # Erst nach vollständig erfolgreichem Schreiben ersetzen
    temp.replace(datei)


# --------------------------------------------------
# Geometrie
# --------------------------------------------------

def utm_transformer(geometry):

    centroid = geometry.centroid
    zone = int((centroid.x + 180) / 6) + 1
    epsg = 25800 + zone

    return Transformer.from_crs(
        "EPSG:4326",
        f"EPSG:{epsg}",
        always_xy=True
    ).transform


def polygon_rings(geometry):

    if geometry.geom_type == "Polygon":
        return [geometry.exterior.coords]

    if geometry.geom_type == "MultiPolygon":
        return [
            polygon.exterior.coords
            for polygon in geometry.geoms
        ]

    return []


def overpass_poly(coords):

    return " ".join(
        f"{lat} {lon}"
        for lon, lat in coords
    )


# --------------------------------------------------
# Overpass-Abfrage
# --------------------------------------------------

def abfragen(geometry):

    vereinfachte = geometry.simplify(
        SIMPLIFY,
        preserve_topology=True
    )

    poly_filters = []

    for ring in polygon_rings(vereinfachte):

        poly = overpass_poly(ring)

        poly_filters.append(
            f'way["landuse"="forest"](poly:"{poly}");'
            f'way["natural"="wood"](poly:"{poly}");'
            f'relation["landuse"="forest"](poly:"{poly}");'
            f'relation["natural"="wood"](poly:"{poly}");'
        )

    query = f"""
    [out:json][timeout:180];
    (
        {"".join(poly_filters)}
    );
    out geom;
    """

    for versuch in range(MAX_VERSUCHE):

        try:

            response = session.post(
                OVERPASS_URL,
                data={"data": query},
                timeout=240
            )

            response.raise_for_status()

            return response.json()["elements"]

        except Exception as e:

            if versuch == MAX_VERSUCHE - 1:
                print(
                    f"    Endgültig fehlgeschlagen: {e}"
                )
                break

            # Standard: exponentielles Backoff
            wartezeit = min(
                60 * (2 ** versuch),
                900
            )

            # Retry-After bei HTTP 429 berücksichtigen
            if isinstance(e, requests.HTTPError):
                if e.response is not None:
                    retry = e.response.headers.get("Retry-After")

                    if retry and retry.isdigit():
                        wartezeit = max(
                            wartezeit,
                            int(retry)
                        )

            wartezeit += random.uniform(5, 20)

            print(
                f"    Fehler: {e}\n"
                f"    Neuer Versuch in "
                f"{int(wartezeit)} Sekunden."
            )

            time.sleep(wartezeit)

    return None


# --------------------------------------------------
# Waldflächen verarbeiten
# --------------------------------------------------

def wald_polygon(element):

    points = element.get("geometry")

    if not points or len(points) < 4:
        return None

    coords = [
        (round(p["lon"], 5), round(p["lat"], 5))
        for p in points
    ]

    try:

        polygon = Polygon(coords)

        if not polygon.is_valid:
            polygon = polygon.buffer(0)

        if polygon.is_empty:
            return None

        return polygon

    except Exception:
        return None


def verarbeiten(elements, gemeinde):

    transformer = utm_transformer(gemeinde)

    features = []
    gesehen = set()

    statistik = {
        "gefunden": len(elements),
        "gespeichert": 0,
        "verworfen": 0
    }

    for element in elements:

        key = (
            element.get("type"),
            element.get("id")
        )

        if key in gesehen:
            continue

        gesehen.add(key)

        polygon = wald_polygon(element)

        if polygon is None:
            statistik["verworfen"] += 1
            continue

        projected = transform(transformer, polygon)
        area = projected.area

        if area < MIN_FLAECHE:
            statistik["verworfen"] += 1
            continue

        tags = element.get("tags", {})

        features.append({
            "type": "Feature",
            "properties": {
                "osm_type": element.get("type"),
                "osm_id": element.get("id"),
                "area_m2": round(area),
                "area_ha": round(area / 10000, 2),
                "tags": tags
            },
            "geometry": mapping(polygon)
        })

    statistik["gespeichert"] = len(features)

    return features, statistik


# --------------------------------------------------
# Hauptprogramm
# --------------------------------------------------

def main():

    daten = json.loads(
        GEMEINDEN_DATEI.read_text(encoding="utf-8")
    )

    gemeinden = daten["features"]
    gesamt = len(gemeinden)

    # Bereits erledigte Gemeinden ermitteln
    erledigt = set()

    for feature in gemeinden:

        ags = str(feature["properties"]["AGS"])
        ziel = AUSGABE / f"{ags}.geojson"

        if ist_fertig(ziel):
            erledigt.add(ags)

    offen = gesamt - len(erledigt)

    print(f"{gesamt} Gemeinden insgesamt.")
    print(f"Bereits erledigt: {len(erledigt)}")
    print(f"Noch offen: {offen}")
    print(f"Mindestfläche: {MIN_FLAECHE / 10000} ha")
    print()

    gesamt_statistik = {
        "gemeinden": 0,
        "gefunden": 0,
        "gespeichert": 0,
        "verworfen": 0,
        "flaeche_ha": 0
    }

    for nummer, feature in enumerate(gemeinden, start=1):

        props = feature["properties"]
        ags = str(props["AGS"])
        name = props.get("GEN", ags)

        ziel = AUSGABE / f"{ags}.geojson"

        # Bereits vollständig bearbeitet?
        if ags in erledigt:
            continue

        gemeinde = shape(feature["geometry"])

        print(
            f"[{nummer}/{gesamt}] "
            f"{name} ({ags})"
        )

        elements = abfragen(gemeinde)

        if elements is None:
            print("    Gemeinde fehlgeschlagen.")
            print("    Wird beim nächsten Start erneut versucht.")
            continue

        features, statistik = verarbeiten(
            elements,
            gemeinde
        )

        output = {
            "type": "FeatureCollection",
            "features": features
        }

        # Erst vollständig speichern, dann als erledigt markieren
        sicher_speichern(ziel, output)
        erledigt.add(ags)

        gesamt_statistik["gemeinden"] += 1
        gesamt_statistik["gefunden"] += statistik["gefunden"]
        gesamt_statistik["gespeichert"] += statistik["gespeichert"]
        gesamt_statistik["verworfen"] += statistik["verworfen"]

        gesamt_statistik["flaeche_ha"] += sum(
            f["properties"]["area_ha"]
            for f in features
        )

        print(
            f"    Gefunden: {statistik['gefunden']} | "
            f"Gespeichert: {statistik['gespeichert']} | "
            f"Verworfen: {statistik['verworfen']}"
        )

        print(
            f"    Fortschritt: "
            f"{len(erledigt)}/{gesamt} Gemeinden"
        )

        time.sleep(PAUSE + random.uniform(0, 3))

    # --------------------------------------------------
    # Abschluss
    # --------------------------------------------------

    fehlend = gesamt - len(erledigt)

    print("\nLauf beendet.")
    print(f"Erledigt insgesamt: {len(erledigt)}")
    print(f"Noch offen: {fehlend}")

    print("\nStatistik dieses Laufs:")
    print(
        json.dumps(
            gesamt_statistik,
            indent=2,
            ensure_ascii=False
        )
    )

    if fehlend:
        print(
            "\nEs sind noch Gemeinden offen. "
            "Ein erneuter Programmstart setzt dort fort."
        )
    else:
        print("\nAlle Gemeinden erfolgreich verarbeitet.")


if __name__ == "__main__":
    main()
