
import json
import zipfile
from pathlib import Path


INPUT = Path("gemeinden.json.zip")
OUTPUT = Path("gemeinden-5stellen.json.zip")

PRECISION = 5

KEEP_PROPERTIES = [
    "AGS",
    "GEN",
    "BEZ",
]

KEEP_DESTATIS_PROPERTIES = [
    "travel_desc",
]
def round_coordinates(coords):
    if not isinstance(coords, list):
        return coords

    # Einzelne Position: [longitude, latitude, altitude, ...]
    if coords and isinstance(coords[0], (int, float)):
        return [
            round(value, PRECISION)
            if index < 2 and isinstance(value, (int, float))
            else value
            for index, value in enumerate(coords)
        ]

    return [round_coordinates(item) for item in coords]


def process_geometry(geometry):
    if not geometry:
        return

    if geometry.get("type") == "GeometryCollection":
        for item in geometry.get("geometries", []):
            process_geometry(item)

    elif "coordinates" in geometry:
        geometry["coordinates"] = round_coordinates(
            geometry["coordinates"]
        )


def process_geojson(data):
    if data["type"] == "FeatureCollection":
        for feature in data["features"]:
            process_feature(feature)

    elif data["type"] == "Feature":
        process_feature(data)

    else:
        process_geometry(data)

    return data

def process_feature(feature):
    process_geometry(feature.get("geometry"))

    properties = feature.get("properties", {})

    filtered = {
        key: properties[key]
        for key in KEEP_PROPERTIES
        if key in properties
    }

    # Verschachtelte Destatis-Daten separat filtern
    destatis = properties.get("destatis", {})

    if isinstance(destatis, dict):
        filtered["destatis"] = {
            key: destatis[key]
            for key in KEEP_DESTATIS_PROPERTIES
            if key in destatis
        }

    feature["properties"] = filtered

def main():
    if INPUT.suffix.lower() == ".zip":
        with zipfile.ZipFile(INPUT, "r") as source:
            json_files = [
                name for name in source.namelist()
                if name.lower().endswith(".json")
                and not name.startswith("__MACOSX/")
                and not Path(name).name.startswith("._")
            ]

            if len(json_files) != 1:
                raise ValueError(
                    f"Erwartet wurde eine JSON-Datei, gefunden: {json_files}"
                )

            filename = json_files[0]
            data = json.loads(source.read(filename))

            process_geojson(data)

            content = json.dumps(
                data,
                ensure_ascii=False,
                separators=(",", ":")
            ).encode("utf-8")

        with zipfile.ZipFile(
            OUTPUT, "w", compression=zipfile.ZIP_DEFLATED,
            compresslevel=9
        ) as target:
            target.writestr(filename, content)

    else:
        data = json.loads(INPUT.read_text(encoding="utf-8"))
        process_geojson(data)

        OUTPUT.write_text(
            json.dumps(
                data,
                ensure_ascii=False,
                separators=(",", ":")
            ),
            encoding="utf-8"
        )

    print(f"Fertig: {OUTPUT}")
    print(f"Original: {INPUT.stat().st_size / 1024:.1f} KB")
    print(f"Neu:      {OUTPUT.stat().st_size / 1024:.1f} KB")


if __name__ == "__main__":
    main()
