
import json
from pathlib import Path
from shapely.geometry import shape, mapping
from shapely.ops import transform

INPUT = Path("gemeinden.json")
OUTPUT = Path("gemeinden_simplified.json")

TOLERANCE = 0.0001
PRECISION = 6

def round_coordinates(x, y, z=None):
    if z is None:
        return round(x, PRECISION), round(y, PRECISION)
    return round(x, PRECISION), round(y, PRECISION), z

with INPUT.open("r", encoding="utf-8") as f:
    geojson = json.load(f)

features = []

for feature in geojson["features"]:
    geometry = shape(feature["geometry"])

    simplified = geometry.simplify(
        TOLERANCE,
        preserve_topology=True
    )

    rounded = transform(round_coordinates, simplified)

    features.append({
        "type": "Feature",
        "properties": feature["properties"],
        "geometry": mapping(rounded)
    })

result = {
    "type": "FeatureCollection",
    "features": features
}

with OUTPUT.open("w", encoding="utf-8") as f:
    json.dump(
        result,
        f,
        ensure_ascii=False,
        separators=(",", ":")
    )

print(f"Original: {INPUT.stat().st_size / 1024 / 1024:.2f} MB")
print(f"Neu:      {OUTPUT.stat().st_size / 1024 / 1024:.2f} MB")
