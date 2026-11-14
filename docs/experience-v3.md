# CargoTrace visual refresh — 4 November 2026

The original line-based opening described below has been superseded by a textured WebGL globe and three animated vehicle models. See globe-assets.md for implementation, attribution and browser validation.

Audio follow-up: the active video is now cargo-journey-hd-audio.mp4 (2,859,932 bytes), combining the optimized HD picture with AAC audio from the original. Audible autoplay is attempted first, followed by muted fallback if rejected. Extra sound buttons have been removed at the user's request; native controls and trusted interaction handle audio activation. Syntax and VM behavior checks passed for both autoplay outcomes and gesture activation. FFmpeg confirms an audio stream with non-silent signal.

## Implemented stages

1. Added a short spherical 3D projection opening with geographic route arcs, session suppression, skip button, Escape handling, isolated background focus and cleanup.
2. Added the shared visual layer for login, customer portal, administrator and operator dashboards, navigation, tables and cards. Kept the approved banner and added the transport video to staff dashboards as well as the customer portal.
3. Created a 1280×720 silent MP4 derivative with fast-start metadata, reduced from 7,371,380 to 2,606,998 bytes. The original video is preserved. Visibility controls attempt playback once, pause hidden media and release observers when views are removed. Reduced-motion and data-saving preferences suppress automatic playback.

## Validation

- JavaScript syntax checks passed for operations.js and experience.js.
- Laravel Blade compilation passed.
- A Node VM smoke check exercises opening drawing, cleanup, repeat-session skip, reduced motion and autoplay/background pause.
- FFprobe confirms H.264 HD video, 20 seconds, no audio track in the optimized derivative.
- Authentication and workspace PHPUnit suites were attempted but could not start: PHP reports vendor/autoload.php as not readable to PHPUnit, although Laravel's normal include and Blade compilation work. No test suite success is claimed.
- Login was previewed in the local browser; an oversized image was corrected by explicitly setting its responsive height. Preview saved to the task outputs folder. Authenticated browser walkthrough and real-device performance checks remain necessary before release. No measured FPS or device performance claims are made.

The tracking map currently remains Leaflet in 2D. The 3D sphere is the entry experience, not an alternative renderer for live shipment routes.
