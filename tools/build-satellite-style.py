"""Convert the bundled OpenFreeMap style to a satellite base with OSM labels."""

import json
from pathlib import Path


style_path = Path(__file__).resolve().parents[1] / "public/maps/cargotrace.json"
style = json.loads(style_path.read_text(encoding="utf-8"))

style["sources"].pop("ne2_shaded", None)
style["sources"]["openmaptiles"]["attribution"] = (
    '<a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
)
style["sources"]["satellite"] = {
    "type": "raster",
    "tiles": [
        "https://tiles.maps.eox.at/wmts/1.0.0/s2cloudless-2025_3857/"
        "default/GoogleMapsCompatible/{z}/{y}/{x}.jpg"
    ],
    "tileSize": 256,
    "maxzoom": 14,
    "attribution": (
        '<a href="https://cloudless.eox.at">EOxCloudless</a> by EOX IT Services GmbH '
        '(Contains modified Copernicus Sentinel data 2025)'
    ),
}

layers = style["layers"]
background = next(layer for layer in layers if layer["id"] == "background")
background["paint"] = {"background-color": "#102b48"}
satellite = {
    "id": "satellite",
    "type": "raster",
    "source": "satellite",
    "paint": {"raster-opacity": 1},
}
overlays = [
    layer
    for layer in layers
    if layer["id"].startswith("boundary_")
    or (layer["type"] == "symbol" and not layer["id"].startswith("road_one_way"))
    or (
        layer["type"] == "line"
        and layer["id"].startswith(("road_", "bridge_", "tunnel_"))
    )
]
for layer in overlays:
    if layer["type"] == "line" and layer["id"].startswith(
        ("road_", "bridge_", "tunnel_")
    ):
        layer["minzoom"] = max(layer.get("minzoom", 0), 10)

style["layers"] = [background, satellite, *overlays]
style_path.write_text(
    json.dumps(style, ensure_ascii=False, separators=(",", ":")) + "\n",
    encoding="utf-8",
)
print(f"Wrote {len(style['layers'])} layers to {style_path}")
