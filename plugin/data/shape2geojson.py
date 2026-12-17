import geopandas as gpd

gdf = gpd.read_file("nsg.shp")

# Auf 100 m vereinfachen
gdf["geometry"] = gdf.geometry.simplify(
    tolerance=100,
    preserve_topology=True
)

# GeoJSON erzeugen
gdf.to_file("nsg-sachsen.geojson", driver="GeoJSON")