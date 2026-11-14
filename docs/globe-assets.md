# Globe opening assets

- Three.js 0.160.1: local ES module, downloaded from the official npm distribution via jsDelivr. MIT license is preserved in public/js/vendor/THREE-LICENSE.txt.
- Earth texture: Blue Marble image mirrored by the three-globe project at https://raw.githubusercontent.com/vasturiano/three-globe/master/example/img/earth-blue-marble.jpg. Earth imagery attribution: NASA Blue Marble. The application serves a locally resized 2048×1024 WebP (~263 KB).
- Aircraft, container ship and cargo truck meshes are procedural application geometry; no external vehicle models are used.

The globe and vehicle paths are a brand animation. They do not represent tracked shipments. The opening dynamically imports Three.js only when needed, runs for 5.3 seconds, and releases geometry, materials, texture and WebGL context when complete or skipped. Low-data/reduced-motion preferences skip the opening. A nine-second watchdog releases the application if module or texture loading fails.

Validation: JavaScript syntax passed; desktop and 390×844 browser previews showed the textured globe and all three vehicles without console errors. Mobile camera fitting was corrected after previewing. Using the production experience script in a temporary HTML harness, the opening completed automatically, restored focus, did not replay on reload and closed via the skip button. The temporary harness was removed after verification.
