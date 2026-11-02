let operationsMap = null;
let currentTileLayer = null;
let currentTileKey = 'carto_dark'; // Default sleek dark, with instant toggle to OSM or Carto Positron
let facilityLayer = null;
let facilityType = null;
let facilityRequest = 0;
let demoAnimation = null;
let allShipmentEntries = [];
let allMovingEntries = [];
let activeModeFilter = 'ALL';
let activeSearchQuery = '';

const tileProviders = {
    carto_dark: {
        name: 'Carto Dark (OSM)',
        url: 'https://{s}.basemaps.cartocdn.com/rastertiles/dark_all/{z}/{x}/{y}{r}.png',
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · © <a href="https://carto.com/">CARTO</a>'
    },
    osm_standard: {
        name: 'OSM Standar',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    },
    carto_light: {
        name: 'Carto Light (OSM)',
        url: 'https://{s}.basemaps.cartocdn.com/rastertiles/light_all/{z}/{x}/{y}{r}.png',
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · © <a href="https://carto.com/">CARTO</a>'
    }
};

const opsStatusNames = {
    CREATED: 'Dibuat',
    BOOKED: 'Dipesan',
    PICKED_UP: 'Diambil',
    IN_TRANSIT: 'Dalam perjalanan',
    DELIVERED: 'Terkirim'
};

const opsColors = {
    CREATED: '#547caa',
    BOOKED: '#4e92e5',
    PICKED_UP: '#3eb3cf',
    IN_TRANSIT: '#22c8ac',
    DELIVERED: '#70baff'
};

const modeNames = {
    AIR: 'Kargo Udara',
    SEA: 'Kargo Laut',
    LAND: 'Logistik Darat'
};

const modeColors = {
    AIR: '#38bdf8', // sky-400
    SEA: '#2dd4bf', // teal-400
    LAND: '#f59e0b'  // amber-500
};

const vehicleShapes = {
    AIR: '<path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>',
    SEA: '<path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0-1.22.85-2.61 1.32-4 1.32H2v2h2c1.38 0 2.74-.35 4-.99 2.53 1.32 5.47 1.32 8 0 1.26.64 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.34-.42-.6-.47L20 11V4c0-.55-.45-1-1-1h-6c-.55 0-1 .45-1 1v2H7V4c0-.55-.45-1-1-1H3c-.55 0-1 .45-1 1v7.62c-.28.06-.52.24-.65.49-.13.25-.14.54-.04.81L3.95 19zM14 5h4v6h-4V5z"/>',
    LAND: '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>'
};

function statusVisual(counts) {
    const total = Object.values(counts).reduce((sum, value) => sum + Number(value), 0);
    let bars = '', rows = '';
    for (const key of Object.keys(opsStatusNames)) {
        const count = Number(counts[key] || 0);
        const percent = total ? count / total * 100 : 0;
        bars += '<span style="width:' + percent + '%;background:' + opsColors[key] + '"></span>';
        rows += '<div><span>' + e(opsStatusNames[key]) + '</span><strong>' + count + ' · ' + Math.round(percent) + '%</strong></div>';
    }
    return '<div class="status-bar" aria-label="Distribusi status pengiriman">' + bars + '</div><div class="status-list">' + rows + '</div><p class="source-label">Dihitung otomatis dari seluruh rekaman shipment aktif di database.</p>';
}

function carrierVisual(carriers) {
    if (!carriers.length) return alertBox('Belum ada data armada pengangkut', 'Data pengiriman akan otomatis dihitung per armada pengangkut.');
    return carriers.map(carrier => {
        const delivered = Number(carrier.delivered);
        const onTime = Number(carrier.on_time);
        const rate = delivered ? Math.round(onTime / delivered * 100) : 0;
        return '<div class="carrier-row"><div><span>' + e(carrier.name || 'Armada') + '</span><strong>' + (delivered ? onTime + ' / ' + delivered + ' tepat waktu' : 'Dalam pelayaran/rute') + '</strong></div><div class="carrier-bar"><i style="width:' + (delivered ? rate : 100) + '%;' + (delivered ? '' : 'background:#22c8ac') + '"></i></div></div>';
    }).join('') + '<p class="source-label">Metrik performa ketepatan waktu armada logistik global.</p>';
}

function priorityVisual(items) {
    if (!items.length) return '<div class="empty" style="margin:14px">Tidak ada gangguan cuaca atau kendala operasional aktif. Semua pengiriman berjalan aman.</div>';
    return items.map(item => {
        const typeLabel = item.type.replaceAll('_', ' ');
        return '<button class="priority-item" data-open="' + item.shipment_id + '">' +
            '<div><span class="badge ' + e(item.severity) + '">' + e(item.severity) + '</span> <span class="priority-type">' + e(typeLabel) + '</span></div>' +
            '<strong>' + e(item.shipment_number || 'Shipment') + '</strong>' +
            '<p class="priority-desc">' + e(item.description || 'Pengecualian terdeteksi.') + '</p>' +
            '<small>' + e(date(item.detected_at)) + ' · ' + e(item.status) + '</small>' +
        '</button>';
    }).join('');
}

function formatRupiah(value) {
    if (value == null || value === 0) return 'Rp —';
    if (value >= 1000000000) {
        return 'Rp ' + (value / 1000000000).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 2}) + ' Miliar';
    }
    if (value >= 1000000) {
        return 'Rp ' + (value / 1000000).toLocaleString('id-ID', {minimumFractionDigits: 0, maximumFractionDigits: 1}) + ' Juta';
    }
    return 'Rp ' + Number(value).toLocaleString('id-ID');
}

dashboard = async function () {
    const [summary, operations] = await Promise.all([api('/workspace/summary'), api('/workspace/operations')]);
    const data = summary.data, ops = operations.data;
    const shipments = ops.shipments;
    const demoCount = shipments.filter(item => item.is_demo).length;

    // Calculate live modal breakdown
    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;
    const totalValuation = shipments.reduce((sum, s) => sum + Number(s.total_declared_value || 0), 0);

    document.getElementById('nav-unread').textContent = data.unread_notifications ? '(' + data.unread_notifications + ')' : '';

    content.innerHTML = '<div class="operations-grid">' +
        '<div class="ops-main">' +
            '<div class="ops-kpis">' +
                '<div class="ops-kpi"><small>Total Pengiriman</small><strong>' + money(data.shipments) + '</strong><span class="context">Semua kargo aktif di sistem</span></div>' +
                '<div class="ops-kpi in-transit"><small>Armada Live Bergerak</small><strong>' + demoCount + ' Unit</strong><span class="context">' + airCount + ' Udara · ' + seaCount + ' Laut · ' + landCount + ' Darat</span></div>' +
                '<div class="ops-kpi valuation"><small>Total Valuasi Kargo</small><strong>' + formatRupiah(totalValuation || data.total_cargo_value) + '</strong><span class="context">Termasuk Batu Bara, Kopi Gayo & CPO</span></div>' +
                '<div class="ops-kpi ' + (data.delayed ? 'alert' : '') + '"><small>Keterlambatan & Exception</small><strong>' + money(data.delayed) + ' Delays</strong><span class="context">' + data.open_exceptions + ' Anomali Cuaca/Rute</span></div>' +
            '</div>' +

            '<section class="ops-map-card">' +
                '<div class="ops-map" id="operations-map" aria-label="Peta operasi global CargoTrace"></div>' +

                // Sleek Top-Left Layer & Tile Controls
                '<div class="map-overlay" role="region" aria-label="Kontrol Tampilan Peta">' +
                    '<div class="map-controls-group">' +
                        '<div class="group-title">Provider Peta (Gratis)</div>' +
                        '<div class="tile-switch-row">' +
                            '<button class="tile-btn ' + (currentTileKey === 'carto_dark' ? 'active' : '') + '" data-tile="carto_dark" title="Peta Dark Modern untuk Ruang Operasi">Carto Dark</button>' +
                            '<button class="tile-btn ' + (currentTileKey === 'osm_standard' ? 'active' : '') + '" data-tile="osm_standard" title="OpenStreetMap Standar Resmi">OSM Standar</button>' +
                            '<button class="tile-btn ' + (currentTileKey === 'carto_light' ? 'active' : '') + '" data-tile="carto_light" title="Peta Terang Beresolusi Bersih">Carto Light</button>' +
                        '</div>' +
                    '</div>' +

                    '<div class="map-controls-group">' +
                        '<div class="group-title">Filter Moda Transportasi</div>' +
                        '<div class="mode-filter-row" role="group">' +
                            '<button class="mode-filter active" data-mode="ALL">Semua (' + shipments.length + ')</button>' +
                            '<button class="mode-filter" data-mode="AIR"><span class="mode-dot air"></span>✈️ Udara (' + airCount + ')</button>' +
                            '<button class="mode-filter" data-mode="SEA"><span class="mode-dot sea"></span>🚢 Laut (' + seaCount + ')</button>' +
                            '<button class="mode-filter" data-mode="LAND"><span class="mode-dot land"></span>🚚 Darat (' + landCount + ')</button>' +
                        '</div>' +
                    '</div>' +

                    '<div class="map-controls-group">' +
                        '<div class="group-title">Pencarian Cepat Armada / Kargo</div>' +
                        '<div class="map-search-wrap">' +
                            '<input type="text" id="map-search-input" class="map-search-field" placeholder="Cari: Batu Bara, Unimal, Belawan, LHK...">' +
                            '<button type="button" id="map-search-clear" class="map-search-clear" title="Hapus pencarian">×</button>' +
                        '</div>' +
                    '</div>' +

                    '<div class="map-controls-group">' +
                        '<div class="group-title">Fasilitas Infrastruktur (OSM)</div>' +
                        '<div class="facility-row">' +
                            '<button class="layer-toggle active" data-layer="shipments">Armada CargoTrace</button>' +
                            '<button class="layer-toggle" data-layer="ports">Pelabuhan</button>' +
                            '<button class="layer-toggle" data-layer="airports">Bandara</button>' +
                            '<button class="layer-toggle" data-layer="land">Depo Kargo</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +

                // Quick regional focus pill buttons (Aceh, Sumatra Utara, Global)
                '<div class="map-quick-views">' +
                    '<button class="quick-view-btn" data-view="aceh" title="Fokus ke Area Unimal, Lhokseumawe, Krueng Geukueh & Banda Aceh">📍 Fokus Aceh & Unimal</button>' +
                    '<button class="quick-view-btn" data-view="sumut" title="Fokus ke Kawasan Medan, Belawan, Kualanamu & Kuala Tanjung">📍 Fokus Sumatra Utara</button>' +
                    '<button class="quick-view-btn" data-view="global" title="Tampilan Peta Seluruh Dunia">🌐 Tampilan Global (Dunia)</button>' +
                '</div>' +

                '<div class="map-source" id="map-source">Peta Berbasis Data © OpenStreetMap contributors · Live tracking ' + demoCount + ' armada kargo darat, laut & udara secara real-time.</div>' +
            '</section>' +
        '</div>' +

        '<aside class="ops-aside">' +
            '<div class="ops-aside-head">' +
                '<h2>Perlu Perhatian & Cuaca</h2>' +
                '<span class="badge ' + (ops.exceptions.length ? 'HIGH' : 'DELIVERED') + '">' + ops.exceptions.length + ' Pengecualian</span>' +
            '</div>' +
            '<div class="priority-list-scroll">' + priorityVisual(ops.exceptions) + '</div>' +
        '</aside>' +
    '</div>' +

    '<div class="ops-bottom">' +
        '<section class="panel"><h2>Distribusi Status Pengiriman</h2>' + statusVisual(ops.status_counts) + '</section>' +
        '<section class="panel"><h2>Performa Armada & Carrier</h2>' + carrierVisual(ops.carriers) + '</section>' +
        '<section class="panel">' +
            '<div class="panel-head"><h2>Pengecualian & Hambatan Cuaca</h2><button class="button small-button" data-view="exceptions">Lihat Semua</button></div>' +
            table(['Pengiriman', 'Kendala / Cuaca', 'Tingkat'], ops.exceptions.slice(0, 5).map(item => row([
                '<button class="button subtle mono" data-open="' + item.shipment_id + '">' + e(item.shipment_number || '—') + '</button>',
                e(item.type.replaceAll('_', ' ')),
                badge(item.severity)
            ]))) +
        '</section>' +
    '</div>';

    initializeOperationsMap(shipments);
};

function normalPin(delayed) {
    return L.divIcon({
        className: '',
        html: '<span class="map-pin ' + (delayed ? 'delay' : '') + '"></span>',
        iconSize: [18, 18],
        iconAnchor: [9, 9]
    });
}

function vehiclePin(mode, heading = 0) {
    const shape = vehicleShapes[mode] || vehicleShapes.LAND;
    const transform = mode === 'AIR' ? 'transform:rotate(' + (heading - 90) + 'deg);' : '';
    return L.divIcon({
        className: '',
        html: '<span class="vehicle-pin ' + mode.toLowerCase() + '" style="' + transform + '"><svg viewBox="0 0 24 24" aria-hidden="true">' + shape + '</svg></span>',
        iconSize: [36, 36],
        iconAnchor: [18, 18]
    });
}

function validPoint(point) {
    return Array.isArray(point) && point.length === 2 && Number.isFinite(Number(point[0])) && Number.isFinite(Number(point[1]));
}

function positionOnRouteWithHeading(points, progress) {
    const lengths = [];
    let total = 0;
    for (let i = 1; i < points.length; i++) {
        const segment = L.latLng(points[i - 1]).distanceTo(L.latLng(points[i]));
        lengths.push(segment);
        total += segment;
    }
    if (!total) return { latLng: points[0], heading: 0 };
    let distance = progress * total;
    for (let i = 0; i < lengths.length; i++) {
        if (distance <= lengths[i]) {
            const share = lengths[i] ? distance / lengths[i] : 0;
            const p1 = points[i];
            const p2 = points[i + 1] || points[i];
            const lat = p1[0] + (p2[0] - p1[0]) * share;
            const lng = p1[1] + (p2[1] - p1[1]) * share;

            // Calculate bearing/heading in degrees
            const y = Math.sin((p2[1] - p1[1]) * Math.PI / 180) * Math.cos(p2[0] * Math.PI / 180);
            const x = Math.cos(p1[0] * Math.PI / 180) * Math.sin(p2[0] * Math.PI / 180) -
                      Math.sin(p1[0] * Math.PI / 180) * Math.cos(p2[0] * Math.PI / 180) * Math.cos((p2[1] - p1[1]) * Math.PI / 180);
            const heading = (Math.atan2(y, x) * 180 / Math.PI + 360) % 360;

            return { latLng: [lat, lng], heading };
        }
        distance -= lengths[i];
    }
    return { latLng: points[points.length - 1], heading: 0 };
}

function shipmentPopup(shipment) {
    const mode = shipment.transport_mode || 'LAND';
    const modeName = modeNames[mode] || 'Logistik';
    const isDelayed = Boolean(shipment.is_delayed);
    const valuation = shipment.total_declared_value ? formatRupiah(shipment.total_declared_value) : 'Rp —';
    const vehicle = shipment.vehicle_name || (mode === 'AIR' ? 'Pesawat Kargo' : mode === 'SEA' ? 'Kapal Kontainer' : 'Truk Tronton');
    const cargoTitle = shipment.cargo_type || shipment.commodity || 'Kargo Terdaftar';
    const weightText = shipment.weight ? Number(shipment.weight).toLocaleString('id-ID') + ' Ton' : '—';
    const speed = shipment.speed_kmh ? shipment.speed_kmh + ' km/jam' : (mode === 'AIR' ? '820 km/jam' : mode === 'SEA' ? '24 km/jam' : '60 km/jam');

    // Weather impact section
    const weatherCond = shipment.weather_condition || 'Cerah Berawan (Kondusif)';
    const weatherTemp = shipment.weather_temp_c != null ? shipment.weather_temp_c + '°C' : '28°C';
    const weatherImpact = shipment.weather_impact || 'Kondisi cuaca mendukung pelayaran/perjalanan. Kecepatan maksimal, tidak ada deviasi rute.';

    return '<div class="shipment-popup">' +
        '<div class="popup-header ' + mode.toLowerCase() + '">' +
            '<span class="popup-badge mode-' + mode.toLowerCase() + '">' + (mode === 'AIR' ? '✈️ ' : mode === 'SEA' ? '🚢 ' : '🚚 ') + e(modeName) + '</span>' +
            '<span class="popup-status ' + (isDelayed ? 'delay' : 'ontime') + '">' + (isDelayed ? '⚠️ Terlambat' : '✓ Tepat Waktu') + '</span>' +
        '</div>' +

        '<div class="popup-vehicle-title">' +
            '<strong>' + e(vehicle) + '</strong>' +
            '<span class="popup-shipment-no">' + e(shipment.number) + '</span>' +
        '</div>' +

        '<div class="popup-route">' +
            '<div class="route-point origin"><span>Asal:</span> <strong>' + e(shipment.origin || '—') + '</strong></div>' +
            '<div class="route-arrow">➔</div>' +
            '<div class="route-point destination"><span>Tujuan:</span> <strong>' + e(shipment.destination || '—') + '</strong></div>' +
        '</div>' +

        '<div class="popup-cargo-card">' +
            '<div class="cargo-item">' +
                '<span class="cargo-label">Muatan & Tonase:</span>' +
                '<strong class="cargo-name">' + e(cargoTitle) + ' (' + e(weightText) + ')</strong>' +
            '</div>' +
            '<div class="cargo-item valuation-row">' +
                '<span class="cargo-label">Nominal Valuasi Kargo:</span>' +
                '<strong class="cargo-val">' + e(valuation) + '</strong>' +
            '</div>' +
        '</div>' +

        '<div class="popup-weather-card ' + (isDelayed ? 'weather-alert' : '') + '">' +
            '<div class="weather-header">' +
                '<span>🌦️ Cuaca di Posisi Rute:</span>' +
                '<strong>' + e(weatherCond) + ' · ' + e(weatherTemp) + '</strong>' +
            '</div>' +
            '<div class="weather-impact-desc">' +
                '<span>Pengaruh Kecepatan:</span> ' + e(weatherImpact) +
            '</div>' +
            '<div class="speed-indicator">Kecepatan Saat Ini: <strong>' + e(speed) + '</strong></div>' +
        '</div>' +

        '<div class="popup-eta-row">' +
            '<div><span>Estimasi Tiba (ETA):</span> <strong>' + e(date(shipment.eta_at || shipment.expected_arrival_at)) + '</strong></div>' +
        '</div>' +

        '<div class="popup-footer">' +
            '<button class="button primary small-button w-full" data-open="' + shipment.id + '">Buka Detail Pengiriman di Workspace</button>' +
        '</div>' +
    '</div>';
}

function initializeOperationsMap(shipments) {
    if (demoAnimation) cancelAnimationFrame(demoAnimation);
    if (operationsMap) operationsMap.remove();
    operationsMap = null;
    facilityType = null;
    allShipmentEntries = [];
    allMovingEntries = [];

    if (typeof L === 'undefined') {
        document.getElementById('operations-map').innerHTML = alertBox('Peta Belum Termuat', 'Periksa koneksi internet untuk memuat Leaflet dan OpenStreetMap.');
        return;
    }

    // Default view centered around Aceh, North Sumatra & Malacca Strait gateway [4.5, 98.0] at zoom level 6
    operationsMap = L.map('operations-map', {
        worldCopyJump: true,
        zoomControl: false,
        attributionControl: true
    }).setView([4.8, 98.2], 5);

    L.control.zoom({ position: 'bottomleft' }).addTo(operationsMap);

    // Initial tile layer setup (Carto Dark or OSM)
    setTileLayer(currentTileKey);

    facilityLayer = L.layerGroup().addTo(operationsMap);
    const shipmentLayer = L.layerGroup().addTo(operationsMap);
    const routesDrawn = new Set();

    for (const shipment of shipments) {
        const mode = shipment.transport_mode || 'LAND';
        const route = shipment.is_demo && Array.isArray(shipment.demo_route_points)
            ? shipment.demo_route_points.filter(validPoint).map(point => [Number(point[0]), Number(point[1])])
            : [];
        const isDemo = shipment.is_demo && modeNames[mode] && route.length >= 2;

        if (!isDemo && (shipment.latitude === null || shipment.longitude === null || !Number.isFinite(Number(shipment.latitude)) || !Number.isFinite(Number(shipment.longitude)))) {
            continue;
        }

        const initialProgress = ((allShipmentEntries.length * 0.083) % 0.72) + 0.14;
        const initialPos = isDemo ? positionOnRouteWithHeading(route, initialProgress) : { latLng: [Number(shipment.latitude), Number(shipment.longitude)], heading: 0 };

        const marker = L.marker(initialPos.latLng, {
            icon: isDemo ? vehiclePin(mode, initialPos.heading) : normalPin(shipment.is_delayed),
            title: shipment.number + ' · ' + (shipment.vehicle_name || modeNames[mode])
        });

        marker.bindPopup(shipmentPopup(shipment), { maxWidth: 360, className: 'cargotrace-popup-custom' });
        marker.addTo(shipmentLayer);

        const entry = {
            marker,
            mode: mode || 'OTHER',
            shipment,
            searchString: ((shipment.number || '') + ' ' + (shipment.vehicle_name || '') + ' ' + (shipment.cargo_type || '') + ' ' + (shipment.commodity || '') + ' ' + (shipment.origin || '') + ' ' + (shipment.destination || '')).toLowerCase()
        };
        allShipmentEntries.push(entry);

        if (isDemo) {
            const routeKey = JSON.stringify(route);
            if (!routesDrawn.has(routeKey)) {
                const line = L.polyline(route, {
                    color: modeColors[mode] || '#38bdf8',
                    weight: mode === 'SEA' ? 2.5 : 2,
                    opacity: 0.52,
                    dashArray: mode === 'AIR' ? '6 6' : mode === 'SEA' ? '8 5' : '4 4',
                    interactive: false
                }).addTo(shipmentLayer);
                allShipmentEntries.push({ marker: line, mode, isRouteLine: true });
                routesDrawn.add(routeKey);
            }

            allMovingEntries.push({
                marker,
                mode,
                route,
                offset: (allMovingEntries.length * 0.091) % 0.75,
                duration: mode === 'SEA' ? 95000 : (mode === 'AIR' ? 45000 : 62000)
            });
        }
    }

    const filterShipmentsOnMap = () => {
        shipmentLayer.clearLayers();
        const query = activeSearchQuery.toLowerCase().trim();

        for (const entry of allShipmentEntries) {
            const modeMatches = (activeModeFilter === 'ALL' || entry.mode === activeModeFilter);
            const searchMatches = !query || entry.isRouteLine || (entry.searchString && entry.searchString.includes(query));

            if (modeMatches && searchMatches) {
                entry.marker.addTo(shipmentLayer);
            }
        }
    };

    // Mode Filter Click Event
    document.querySelectorAll('.mode-filter').forEach(button => {
        button.addEventListener('click', () => {
            activeModeFilter = button.dataset.mode;
            document.querySelectorAll('.mode-filter').forEach(b => b.classList.toggle('active', b === button));
            filterShipmentsOnMap();
        });
    });

    // Tile Provider Switcher
    document.querySelectorAll('.tile-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tileKey = btn.dataset.tile;
            document.querySelectorAll('.tile-btn').forEach(b => b.classList.toggle('active', b === btn));
            setTileLayer(tileKey);
        });
    });

    // Search Field Handler
    const searchInput = document.getElementById('map-search-input');
    const searchClear = document.getElementById('map-search-clear');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            activeSearchQuery = searchInput.value;
            filterShipmentsOnMap();
        });
    }
    if (searchClear) {
        searchClear.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            activeSearchQuery = '';
            filterShipmentsOnMap();
        });
    }

    // Quick View Buttons (Aceh & Unimal, Sumatra Utara, Global)
    document.querySelectorAll('.quick-view-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const view = btn.dataset.view;
            if (view === 'aceh') {
                // Focus on Lhokseumawe (Unimal) & Banda Aceh
                operationsMap.flyTo([5.25, 96.6], 8, { duration: 1.2 });
            } else if (view === 'sumut') {
                // Focus on Medan, Belawan, Kualanamu, Kuala Tanjung
                operationsMap.flyTo([3.55, 98.9], 8.5, { duration: 1.2 });
            } else if (view === 'global') {
                // Worldwide global view
                operationsMap.flyTo([16, 60], 2.5, { duration: 1.5 });
            }
        });
    });

    // Facility Layer Toggle
    document.querySelectorAll('.layer-toggle').forEach(button => {
        button.addEventListener('click', async () => {
            document.querySelectorAll('.layer-toggle').forEach(item => item.classList.toggle('active', item === button));
            facilityType = button.dataset.layer === 'shipments' ? null : button.dataset.layer;
            facilityRequest++;
            facilityLayer.clearLayers();
            if (facilityType) {
                shipmentLayer.remove();
                await loadFacilities();
            } else {
                shipmentLayer.addTo(operationsMap);
                document.getElementById('map-source').textContent = 'Peta © OpenStreetMap contributors · Live tracking ' + demoCount + ' armada kargo darat, laut & udara secara real-time.';
            }
        });
    });

    operationsMap.on('moveend', () => {
        if (facilityType) loadFacilities();
    });

    // Real-time animation loop
    let lastFrame = 0;
    const animate = timestamp => {
        if (!operationsMap || !content.contains(operationsMap.getContainer())) return;
        if (timestamp - lastFrame >= 40 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            for (const item of allMovingEntries) {
                const progress = 0.08 + ((timestamp / item.duration + item.offset) % 0.84);
                const pos = positionOnRouteWithHeading(item.route, progress);
                item.marker.setLatLng(pos.latLng);
            }
            lastFrame = timestamp;
        }
        demoAnimation = requestAnimationFrame(animate);
    };
    demoAnimation = requestAnimationFrame(animate);
}

function setTileLayer(key) {
    if (!operationsMap || !tileProviders[key]) return;
    if (currentTileLayer) {
        operationsMap.removeLayer(currentTileLayer);
    }
    currentTileKey = key;
    const config = tileProviders[key];
    currentTileLayer = L.tileLayer(config.url, {
        maxZoom: 19,
        subdomains: 'abcd',
        attribution: config.attribution
    }).addTo(operationsMap);

    // Apply or remove dark filter class based on selected tile
    const mapContainer = document.getElementById('operations-map');
    if (mapContainer) {
        mapContainer.classList.toggle('tile-carto-dark', key === 'carto_dark');
        mapContainer.classList.toggle('tile-osm-std', key === 'osm_standard');
    }
}

async function loadFacilities() {
    if (!operationsMap || !facilityType) return;
    const source = document.getElementById('map-source');
    if (operationsMap.getZoom() < 8) {
        source.textContent = 'Perbesar peta ke level 8 untuk memuat fasilitas pelabuhan/bandara nyata dari OpenStreetMap.';
        facilityLayer.clearLayers();
        return;
    }
    const bounds = operationsMap.getBounds();
    if (bounds.getNorth() - bounds.getSouth() > 3 || bounds.getEast() - bounds.getWest() > 4) {
        source.textContent = 'Perbesar lagi sampai area lebih spesifik (< 3° × 4°).';
        facilityLayer.clearLayers();
        return;
    }
    const type = facilityType, request = ++facilityRequest;
    source.textContent = 'Memuat fasilitas ' + ({ports: 'pelabuhan', airports: 'bandara', land: 'gudang kargo'}[type]) + ' dari OpenStreetMap Overpass…';
    const query = new URLSearchParams({
        type,
        south: bounds.getSouth().toFixed(4),
        west: bounds.getWest().toFixed(4),
        north: bounds.getNorth().toFixed(4),
        east: bounds.getEast().toFixed(4)
    });
    try {
        const result = await api('/map/facilities?' + query);
        if (request !== facilityRequest || facilityType !== type) return;
        facilityLayer.clearLayers();
        for (const item of result.data) {
            L.marker([item.latitude, item.longitude], {
                icon: L.divIcon({className: '', html: '<span class="facility-pin"></span>', iconSize: [12, 12]})
            })
            .bindPopup('<strong>' + e(item.name || 'Fasilitas') + '</strong><br>' + e(item.id) + '<br>Sumber: OpenStreetMap')
            .addTo(facilityLayer);
        }
        source.textContent = result.data.length + ' fasilitas teridentifikasi · OpenStreetMap / Overpass.';
    } catch (error) {
        if (request === facilityRequest) source.textContent = 'Data fasilitas OpenStreetMap sementara belum tersedia: ' + error.message;
    }
}

globalMap = async function () { await dashboard(); };

document.getElementById('global-search').addEventListener('submit', event => {
    event.preventDefault();
    state.filters = {shipment_number: document.getElementById('global-search-input').value.trim()};
    setView('shipments');
});

render();
