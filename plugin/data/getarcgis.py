
import geopandas as gpd
import requests
from pathlib import Path
from shapely.ops import transform
import time

# --------------------------------------------------
# Einstellungen
# --------------------------------------------------

SERVICE = (
    "https://services2.arcgis.com/jUpNdisbWqRpMo35/"
    "ArcGIS/rest/services/Schutzgebiete/FeatureServer/1/query"
)

OUTPUT = "nsg-deutschland.geojson"

TOLERANCE = 10       # Vereinfachung in Metern
BATCH_SIZE = 1000
DECIMALS = 6          # Nachkommastellen der Koordinaten

SOURCE_CRS = "EPSG:25833"
OUTPUT_CRS = "EPSG:4326"


# --------------------------------------------------
# ArcGIS-Verbindung
# --------------------------------------------------

session = requests.Session()
session.headers.update({
    "User-Agent": "Holzarten-Katalog/1.0"
})


def arcgis_query(params):
    response = session.post(
        SERVICE,
        data=params,
        timeout=180
    )

    response.raise_for_status()

    data = response.json()

    if "error" in data:
        raise RuntimeError(f"ArcGIS-Fehler: {data['error']}")

    return data


# --------------------------------------------------
# Koordinaten runden
# --------------------------------------------------

def round_coordinates(x, y, z=None):
    if hasattr(x, "__iter__"):
        x = [round(v, DECIMALS) for v in x]
        y = [round(v, DECIMALS) for v in y]
    else:
        x = round(x, DECIMALS)
        y = round(y, DECIMALS)

    if z is not None:
        if hasattr(z, "__iter__"):
            z = [round(v, DECIMALS) for v in z]
        else:
            z = round(z, DECIMALS)

        return x, y, z

    return x, y


# --------------------------------------------------
# Objekt-IDs ermitteln
# --------------------------------------------------

print("Ermittle NSG-Objekte ...")

data = arcgis_query({
    "where": "1=1",
    "returnIdsOnly": "true",
    "f": "json"
})

ids = data.get("objectIds", [])

if not ids:
    raise RuntimeError("Keine Objekte gefunden!")

ids.sort()

print(f"Gefunden: {len(ids)} Objekte")


# --------------------------------------------------
# Geometrien herunterladen
# --------------------------------------------------

features = []

for start in range(0, len(ids), BATCH_SIZE):

    batch = ids[start:start + BATCH_SIZE]

    print(
        f"Lade {start + 1} bis "
        f"{start + len(batch)} von {len(ids)} ..."
    )

    data = arcgis_query({
        "objectIds": ",".join(map(str, batch)),
        "outFields": "NAME",
        "returnGeometry": "true",
        "outSR": "25833",
        "f": "geojson"
    })

    batch_features = data.get("features", [])

    if len(batch_features) != len(batch):
        print(
            f"Warnung: {len(batch_features)} "
            f"von {len(batch)} Objekten erhalten."
        )

    features.extend(batch_features)

    time.sleep(0.2)


print(f"Insgesamt geladen: {len(features)}")

if len(features) != len(ids):
    raise RuntimeError(
        "Download unvollständig. "
        "Es wird keine GeoJSON-Datei erzeugt."
    )


# --------------------------------------------------
# GeoDataFrame erstellen
# --------------------------------------------------

gdf = gpd.GeoDataFrame.from_features(
    features,
    crs=SOURCE_CRS
)

gdf = gdf[
    gdf.geometry.notna() &
    ~gdf.geometry.is_empty
].copy()

print(f"Gültige Geometrien: {len(gdf)}")


# --------------------------------------------------
# Alle Geometrien vereinigen
# --------------------------------------------------

print("Vereinige Geometrien ...")

geometry = gdf.geometry.union_all()


# --------------------------------------------------
# Geometrie vereinfachen
# --------------------------------------------------

print(f"Vereinfache Geometrie ({TOLERANCE} m) ...")

geometry = geometry.simplify(
    tolerance=TOLERANCE,
    preserve_topology=True
)


# --------------------------------------------------
# Ergebnis erstellen und reprojizieren
# --------------------------------------------------

result = gpd.GeoDataFrame(
    {"name": ["Naturschutzgebiete Deutschland"]},
    geometry=[geometry],
    crs=SOURCE_CRS
)

print("Transformiere nach WGS84 ...")

result = result.to_crs(OUTPUT_CRS)


# --------------------------------------------------
# Koordinaten runden
# --------------------------------------------------

print(f"Runde Koordinaten auf {DECIMALS} Nachkommastellen ...")

result.geometry = result.geometry.map(
    lambda geom: transform(round_coordinates, geom)
)


# --------------------------------------------------
# GeoJSON speichern
# --------------------------------------------------

print("Speichere GeoJSON ...")

result.to_file(
    OUTPUT,
    driver="GeoJSON"
)

size = Path(OUTPUT).stat().st_size / 1024 / 1024

print("--------------------------------")
print("Fertig!")
print(f"Objekte geladen: {len(features)}")
print(f"Datei: {OUTPUT}")
print(f"Dateigröße: {size:.2f} MB")
print("--------------------------------")
