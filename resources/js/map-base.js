import * as L from 'leaflet';
import { getVersion, setWorkerUrl } from 'maplibre-gl';
import { maplibreGL } from '@maplibre/maplibre-gl-leaflet';

window.L = L;
setWorkerUrl('/js/maplibre-worker.js?v=' + getVersion());

const fallbackAttribution = '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a> contributors';

window.CargoMapBase = {
    addTo(map) {
        if (document.createElement('canvas').getContext('webgl2')) {
            return maplibreGL({ style: '/maps/cargotrace.json' }).addTo(map);
        }

        return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: fallbackAttribution,
        }).addTo(map);
    },
};
