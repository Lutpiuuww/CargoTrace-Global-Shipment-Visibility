import * as L from 'leaflet';
import { getVersion, setWorkerUrl } from 'maplibre-gl';
import { maplibreGL } from '@maplibre/maplibre-gl-leaflet';

window.L = L;
setWorkerUrl('/js/maplibre-worker.js?v=' + getVersion());

const imageryAttribution = '<a href="https://cloudless.eox.at" target="_blank" rel="noreferrer">EOxCloudless</a> by EOX IT Services GmbH (Contains modified Copernicus Sentinel data 2025)';

window.CargoMapBase = {
    addTo(map) {
        if (document.createElement('canvas').getContext('webgl2')) {
            return maplibreGL({ style: '/maps/cargotrace.json', renderWorldCopies: true }).addTo(map);
        }

        return L.tileLayer('https://tiles.maps.eox.at/wmts/1.0.0/s2cloudless-2025_3857/default/GoogleMapsCompatible/{z}/{y}/{x}.jpg', {
            maxZoom: 19,
            maxNativeZoom: 14,
            noWrap: false,
            attribution: imageryAttribution,
        }).addTo(map);
    },
};
