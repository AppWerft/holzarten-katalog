
import geopandas as gpd
from shapely.ops import unary_union

# ---------------------------------------------
# Einstellungen
# ---------------------------------------------

INPUT_FILE = "nsg/nsg.shp"
OUTPUT_FILE = "nsg-sachsen.geojson"

# Vereinfachung in Metern
TOLERANCE = 100

# Koordinatensystem
SOURCE_CRS = "EPSG:25833"
OUTPUT_CRS = "EPSG:4326"

#https://geodienste.bfn.de/ogc/wfs/schutzgebiet?SERVICE=WFS&VERSION=2.0.0&REQUEST=GetCapabilities
# ---------------------------------------------
# Shapefile laden
# ---------------------------------------------

print("Lese Naturschutzgebiete ...")

gdf = gpd.read_file(INPUT_FILE)

print(f"Features geladen: {len(gdf)}")
print(f"Erkanntes CRS: {gdf.crs}")


# ---------------------------------------------
# Koordinatensystem prüfen
# ---------------------------------------------

if gdf.crs is None:
    print("Kein CRS erkannt – setze EPSG:25833")
    gdf = gdf.set_crs(SOURCE_CRS)
else:
    gdf = gdf.to_crs(SOURCE_CRS)


# ---------------------------------------------
# Geometrien vereinigen
# ---------------------------------------------

print("Vereinige Geometrien ...")

geometry = gdf.geometry.union_all()


# ---------------------------------------------
# Auf 100 m vereinfachen
# ---------------------------------------------

print(f"Vereinfache Geometrie ({TOLERANCE} m) ...")

geometry = geometry.simplify(
    tolerance=TOLERANCE,
    preserve_topology=True
)


# ---------------------------------------------
# GeoDataFrame erzeugen
# ---------------------------------------------

result = gpd.GeoDataFrame(
    {"name": ["Naturschutzgebiete Sachsen"]},
    geometry=[geometry],
    crs=SOURCE_CRS
)


# ---------------------------------------------
# Nach WGS84 transformieren
# ---------------------------------------------

print("Transformiere nach WGS84 ...")

result = result.to_crs(OUTPUT_CRS)


# ---------------------------------------------
# GeoJSON exportieren
# ---------------------------------------------

print(f"Schreibe {OUTPUT_FILE} ...")

result.to_file(
    OUTPUT_FILE,
    driver="GeoJSON"
)

print("Fertig!")
print(f"Ausgabe: {OUTPUT_FILE}")
print(f"Dateigröße: {__import__('os').path.getsize(OUTPUT_FILE) / 1024:.1f} KB")
