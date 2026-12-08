# Asset and dependency attribution

- Laravel, Sanctum and PHPUnit: Composer dependencies; versions/licenses are recorded in composer.lock and vendor package metadata.
- Leaflet, MapLibre and OpenStreetMap: interactive maps, labels, boundaries and road data. OpenStreetMap data attribution links to https://www.openstreetmap.org/copyright.
- 2D satellite imagery: EOxCloudless 2025 by EOX IT Services GmbH (Contains modified Copernicus Sentinel data 2025), https://cloudless.eox.at. The 2025 public WMTS layer is licensed for noncommercial use under CC BY-NC-SA 4.0 with visible map attribution. It is suitable for this university demonstration; a commercial deployment needs a licensed imagery source. See https://cloudless.eox.at/license-non-commercial.
- Open-Meteo: external current weather lookup through the server adapter; weather is context, not a predictive ETA model.
- OpenStreetMap Overpass: on-demand facilities lookup; alternative tile providers are HOT and Esri Light Gray Canvas, each with its provider attribution.
- Chart.js: charts loaded from the pinned jsDelivr URL in the Blade shell.
- Three.js: local module in public/js/vendor; bundled license at public/js/vendor/THREE-LICENSE.txt.
- Earth surface: NASA Blue Marble imagery, sourced through the three-globe example earth-blue-marble image, resized to local WebP for the entry globe.
- Source Sans 3 and Lexend: Google Fonts stylesheet requested by the base CSS, with system fallbacks.
- CargoTrace banner and journey film: generated illustration/media supplied or selected during project development. The film is illustrative transport content, not actual shipment footage.

## Assistant avatar

`public/images/cargotrace-airbot-head.png` uses the detached head on the left of the owner-supplied `Gemini_Generated_Image_eej34leej34leej3.jpg`. The built-in imagegen editor isolated it on transparency; the result was resized to 256 × 256 PNG (88,561 bytes). The launcher and panel header share this asset. The original source artwork and earlier SVG are retained.

Edit prompt: “Extract ONLY the detached aircraft robot HEAD shown on LEFT side. Preserve the head design, proportions, materials, colors, happy cyan curved eyes, nose, side jet turbines and top fin. Remove all blue background, circular medallion, captions, entire right character and all text. Single isolated head centered on transparent background with safe padding. Do not add body or limbs.”

The application uses synthetic seeded logistics records for development and academic demonstrations. Existing user-authored operational data is not replaced by the global reference-hub seeder.

## Transport routing data

Airport coordinates are from [OurAirports](https://ourairports.com/data/) (public domain). The maritime graph is derived from [SeaRoute](https://github.com/genthalili/searoute-py) 1.6.2, with its license in resources/data/SeaRoute-LICENSE.txt. Both datasets support geographic estimates. Road geometry uses the OSRM driving profile with OpenStreetMap data.
