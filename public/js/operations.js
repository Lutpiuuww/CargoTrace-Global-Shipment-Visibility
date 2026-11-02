let operationsMap = null;
let currentTileLayer = null;
let currentTileKey = 'carto_dark';
let facilityLayer = null;
let facilityType = null;
let facilityRequest = 0;
let demoAnimation = null;
let allShipmentEntries = [];
let allMovingEntries = [];
let activeModeFilter = 'ALL';
let activeSearchQuery = '';
let activeCharts = {};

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
    CREATED: '#64748b',
    BOOKED: '#3b82f6',
    PICKED_UP: '#06b6d4',
    IN_TRANSIT: '#10b981',
    DELIVERED: '#6366f1'
};

const modeNames = {
    AIR: 'Kargo Udara',
    SEA: 'Kargo Laut',
    LAND: 'Logistik Darat'
};

const modeColors = {
    AIR: '#38bdf8', // sky-400
    SEA: '#10b981', // emerald-500
    LAND: '#f59e0b'  // amber-500
};

const vehicleShapes = {
    AIR: '<path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>',
    SEA: '<path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0-1.22.85-2.61 1.32-4 1.32H2v2h2c1.38 0 2.74-.35 4-.99 2.53 1.32 5.47 1.32 8 0 1.26.64 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.34-.42-.6-.47L20 11V4c0-.55-.45-1-1-1h-6c-.55 0-1 .45-1 1v2H7V4c0-.55-.45-1-1-1H3c-.55 0-1 .45-1 1v7.62c-.28.06-.52.24-.65.49-.13.25-.14.54-.04.81L3.95 19zM14 5h4v6h-4V5z"/>',
    LAND: '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>'
};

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

function destroyActiveCharts() {
    for (const key in activeCharts) {
        if (activeCharts[key] && typeof activeCharts[key].destroy === 'function') {
            activeCharts[key].destroy();
        }
    }
    activeCharts = {};
}

// ==========================================
// 1. DASHBOARD UTAMA (RINGKASAN & ANALITIK)
// ==========================================
dashboard = async function () {
    destroyActiveCharts();
    const [summary, operations] = await Promise.all([api('/workspace/summary'), api('/workspace/operations')]);
    const data = summary.data, ops = operations.data;
    const shipments = ops.shipments || [];

    const totalShipments = Number(data.shipments || shipments.length || 0);
    const inTransitCount = Number(data.in_transit || 0);
    const deliveredCount = Number(data.delivered || 0);
    const delayedCount = Number(data.delayed || 0);
    const openExceptionsCount = Number(data.open_exceptions || 0);

    const onTimeRate = totalShipments > 0 ? Math.round(((totalShipments - delayedCount) / totalShipments) * 100) : 100;
    const totalValuation = shipments.reduce((sum, s) => sum + Number(s.total_declared_value || 0), 0);

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    document.getElementById('nav-unread').textContent = data.unread_notifications ? '(' + data.unread_notifications + ')' : '';

    content.innerHTML = '<div class="dashboard-wrap">' +
        // Top Clean Header
        '<div class="dashboard-header">' +
            '<div>' +
                '<h1>Ringkasan Operasional Logistik</h1>' +
                '<p class="dashboard-subtitle">Monitoring analitik, performa armada logistik, dan pemantauan risiko rantai pasok global.</p>' +
            '</div>' +
            '<div class="dashboard-actions">' +
                '<button class="button primary live-map-btn" data-view="map">' +
                    '<span class="live-indicator"></span>' +
                    '<span>🌐 Buka Peta Global Live (36 Armada)</span>' +
                '</button>' +
            '</div>' +
        '</div>' +

        // 5 Executive Minimalist KPI Cards
        '<div class="dashboard-kpis">' +
            '<div class="kpi-card">' +
                '<div class="kpi-label">Total Pengiriman</div>' +
                '<div class="kpi-value">' + money(totalShipments) + '</div>' +
                '<div class="kpi-context">Kargo aktif terdata di sistem</div>' +
            '</div>' +
            '<div class="kpi-card highlight-transit">' +
                '<div class="kpi-label">Dalam Perjalanan</div>' +
                '<div class="kpi-value">' + money(inTransitCount) + '</div>' +
                '<div class="kpi-context">' + airCount + ' Udara · ' + seaCount + ' Laut · ' + landCount + ' Darat</div>' +
            '</div>' +
            '<div class="kpi-card highlight-ontime">' +
                '<div class="kpi-label">Ketepatan Waktu</div>' +
                '<div class="kpi-value">' + onTimeRate + '%</div>' +
                '<div class="kpi-context">' + (totalShipments - delayedCount) + ' armada on-schedule</div>' +
            '</div>' +
            '<div class="kpi-card highlight-val">' +
                '<div class="kpi-label">Total Valuasi Kargo</div>' +
                '<div class="kpi-value">' + formatRupiah(totalValuation || data.total_cargo_value) + '</div>' +
                '<div class="kpi-context">Batu bara, kopi Gayo, CPO, pupuk PIM</div>' +
            '</div>' +
            '<div class="kpi-card ' + (delayedCount > 0 ? 'highlight-alert' : '') + '">' +
                '<div class="kpi-label">Kendala Cuaca / Delay</div>' +
                '<div class="kpi-value">' + money(delayedCount) + ' Delays</div>' +
                '<div class="kpi-context">' + openExceptionsCount + ' anomali investigasi</div>' +
            '</div>' +
        '</div>' +

        // 2x2 Grid of Elegant Analytical Charts
        '<div class="analytics-grid">' +
            // Chart 1: Status Distribution
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Distribusi Status Pengiriman</h2>' +
                    '<span class="chart-tag">Siklus Hidup Kargo</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-status"></canvas>' +
                '</div>' +
            '</div>' +

            // Chart 2: Mode Share
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Sebaran Moda Transportasi</h2>' +
                    '<span class="chart-tag">Multi-Moda Global</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-modes"></canvas>' +
                '</div>' +
            '</div>' +

            // Chart 3: Carrier Performance
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Performa Ketepatan Waktu Armada</h2>' +
                    '<span class="chart-tag">Efisiensi Carrier</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-carriers"></canvas>' +
                '</div>' +
            '</div>' +

            // Chart 4: Weather & Delay Severity Risk
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Tingkat Risiko Delay & Cuaca</h2>' +
                    '<span class="chart-tag">Pemantauan Anomali</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-delays"></canvas>' +
                '</div>' +
            '</div>' +
        '</div>' +

        // Bottom Overview: Key Commodities & Recent Exceptions
        '<div class="dashboard-bottom">' +
            '<div class="summary-card">' +
                '<div class="summary-card-head">' +
                    '<h2>Komoditas Kargo Unggulan (Aceh, Sumut & Global)</h2>' +
                    '<button class="button small-button subtle" data-view="shipments">Lihat Kargo</button>' +
                '</div>' +
                '<div class="commodities-list">' +
                    '<div class="commodity-row">' +
                        '<div class="comm-icon">🪨</div>' +
                        '<div class="comm-info">' +
                            '<strong>Batu Bara Bituminus & Pupuk PIM</strong>' +
                            '<small>Pelabuhan Krueng Geukueh (Lhokseumawe) ➔ Rotterdam</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 21,75 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-icon">☕</div>' +
                        '<div class="comm-info">' +
                            '<strong>Biji Kopi Arabika Gayo Specialty</strong>' +
                            '<small>Bandara Malikussaleh (Unimal) ➔ Singapore Changi</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 3,75 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-icon">🌴</div>' +
                        '<div class="comm-info">' +
                            '<strong>Minyak Kelapa Sawit (CPO) Grade Ekspor</strong>' +
                            '<small>Pelabuhan Belawan (Medan) ➔ Shanghai Yangshan</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 98,40 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-icon">⚡</div>' +
                        '<div class="comm-info">' +
                            '<strong>Komponen Semikonduktor & Elektronik</strong>' +
                            '<small>Bandara Kualanamu (Medan) ➔ Tokyo Haneda</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 12,80 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-icon">🚚</div>' +
                        '<div class="comm-info">' +
                            '<strong>Batu Bara Pasokan PLTU & Kopi Gayo (Darat)</strong>' +
                            '<small>Hub Logistik Unimal Reuleuet ➔ KIM Mabar Medan</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 646 Juta</div>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            '<div class="summary-card">' +
                '<div class="summary-card-head">' +
                    '<h2>Pengecualian & Hambatan Cuaca Terkini</h2>' +
                    '<button class="button small-button subtle" data-view="exceptions">Buka Semua (' + ops.exceptions.length + ')</button>' +
                '</div>' +
                '<div class="exceptions-mini-list">' +
                    (ops.exceptions.length ? ops.exceptions.slice(0, 5).map(item => {
                        return '<div class="exc-row">' +
                            '<div class="exc-head">' +
                                '<button class="button subtle mono mini" data-open="' + item.shipment_id + '">' + e(item.shipment_number || 'CT-DEMO') + '</button>' +
                                '<span class="badge ' + e(item.severity) + '">' + e(item.severity) + '</span>' +
                            '</div>' +
                            '<div class="exc-body">' + e(item.description || item.type.replaceAll('_', ' ')) + '</div>' +
                            '<div class="exc-time">' + e(date(item.detected_at)) + ' · ' + e(item.status) + '</div>' +
                        '</div>';
                    }).join('') : '<div class="empty-mini">Semua jalur pengiriman kondusif tanpa kendala cuaca.</div>') +
                '</div>' +
            '</div>' +
        '</div>' +
    '</div>';

    // Render Clean Chart.js Visualizations
    renderDashboardCharts(ops.status_counts, { air: airCount, sea: seaCount, land: landCount }, ops.carriers, ops.exceptions);
};

function renderDashboardCharts(statusCounts, modes, carriers, exceptions) {
    if (typeof Chart === 'undefined') {
        // Fallback if Chart.js is offline/loading
        renderFallbackCharts(statusCounts, modes, carriers);
        return;
    }

    Chart.defaults.color = '#94a3b8';
    Chart.defaults.font.family = 'system-ui, -apple-system, sans-serif';
    Chart.defaults.font.size = 12;

    // 1. Status Chart (Doughnut)
    const ctxStatus = document.getElementById('chart-status');
    if (ctxStatus) {
        const statusKeys = Object.keys(opsStatusNames);
        const dataValues = statusKeys.map(k => Number(statusCounts[k] || 0));
        activeCharts.status = new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: statusKeys.map(k => opsStatusNames[k]),
                datasets: [{
                    data: dataValues,
                    backgroundColor: ['#64748b', '#3b82f6', '#06b6d4', '#10b981', '#6366f1'],
                    borderWidth: 2,
                    borderColor: '#0f172a',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, padding: 12 } }
                },
                cutout: '68%'
            }
        });
    }

    // 2. Modes Chart (Doughnut)
    const ctxModes = document.getElementById('chart-modes');
    if (ctxModes) {
        activeCharts.modes = new Chart(ctxModes, {
            type: 'doughnut',
            data: {
                labels: ['✈️ Udara (' + modes.air + ')', '🚢 Laut (' + modes.sea + ')', '🚚 Darat (' + modes.land + ')'],
                datasets: [{
                    data: [modes.air, modes.sea, modes.land],
                    backgroundColor: ['#38bdf8', '#10b981', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#0f172a',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, padding: 14 } }
                },
                cutout: '68%'
            }
        });
    }

    // 3. Carrier Chart (Horizontal Bar)
    const ctxCarriers = document.getElementById('chart-carriers');
    if (ctxCarriers) {
        const topCarriers = carriers.slice(0, 4);
        activeCharts.carriers = new Chart(ctxCarriers, {
            type: 'bar',
            data: {
                labels: topCarriers.map(c => (c.name || 'Armada').replace('CargoTrace Global ', '').replace('CargoTrace ', '')),
                datasets: [
                    {
                        label: 'Tepat Waktu',
                        data: topCarriers.map(c => Number(c.on_time || 0)),
                        backgroundColor: '#10b981',
                        borderRadius: 4
                    },
                    {
                        label: 'Total Pengiriman',
                        data: topCarriers.map(c => Number(c.total || 0)),
                        backgroundColor: '#1e293b',
                        borderColor: '#334155',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { color: '#1e293b' } },
                    y: { grid: { display: false } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12 } }
                }
            }
        });
    }

    // 4. Delay Severity & Weather Chart (Bar)
    const ctxDelays = document.getElementById('chart-delays');
    if (ctxDelays) {
        let low = 0, med = 0, high = 0;
        exceptions.forEach(ex => {
            if (ex.severity === 'LOW') low++;
            else if (ex.severity === 'MEDIUM') med++;
            else if (ex.severity === 'HIGH') high++;
        });

        activeCharts.delays = new Chart(ctxDelays, {
            type: 'bar',
            data: {
                labels: ['Ringan (LOW 0-6j)', 'Sedang (MED 6-24j)', 'Tinggi (HIGH >24j)'],
                datasets: [{
                    label: 'Jumlah Kasus',
                    data: [low, med, high],
                    backgroundColor: ['#0284c7', '#f59e0b', '#f43f5e'],
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false } },
                    y: { grid: { color: '#1e293b' }, ticks: { stepSize: 1 } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
}

function renderFallbackCharts(statusCounts, modes, carriers) {
    const el = document.getElementById('chart-status');
    if (el && el.parentElement) {
        el.parentElement.innerHTML = '<div class="fallback-chart">' +
            Object.keys(opsStatusNames).map(k => '<div><span>' + opsStatusNames[k] + '</span><strong>' + (statusCounts[k] || 0) + '</strong></div>').join('') +
        '</div>';
    }
}

// ==========================================
// 2. PETA GLOBAL LIVE (MULTI-MODA MAP VIEW)
// ==========================================
globalMap = async function () {
    destroyActiveCharts();
    const operations = await api('/workspace/operations');
    const ops = operations.data;
    const shipments = ops.shipments || [];
    const demoCount = shipments.filter(item => item.is_demo).length;

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    content.innerHTML = '<div class="map-view-layout">' +
        // Map View Top Header
        '<div class="map-view-header">' +
            '<div>' +
                '<h1>Peta Navigasi & Live Fleet Tracking</h1>' +
                '<p>Pelacakan live 36 armada kargo darat, laut, dan udara dengan simulasi cuaca & valuasi kargo.</p>' +
            '</div>' +
            '<div class="map-view-quick-stats">' +
                '<span class="stat-pill"><i class="mode-dot air"></i> ✈️ ' + airCount + ' Udara</span>' +
                '<span class="stat-pill"><i class="mode-dot sea"></i> 🚢 ' + seaCount + ' Laut</span>' +
                '<span class="stat-pill"><i class="mode-dot land"></i> 🚚 ' + landCount + ' Darat</span>' +
                '<button class="button small-button subtle" data-view="dashboard">← Kembali ke Ringkasan</button>' +
            '</div>' +
        '</div>' +

        // Full Interactive Map Card
        '<div class="ops-map-card">' +
            '<div class="ops-map" id="operations-map" aria-label="Peta operasi global CargoTrace"></div>' +

            // Floating Controls (Top-Left)
            '<div class="map-overlay" role="region" aria-label="Kontrol Tampilan Peta">' +
                '<div class="map-controls-group">' +
                    '<div class="group-title">Provider Peta (Gratis)</div>' +
                    '<div class="tile-switch-row">' +
                        '<button class="tile-btn ' + (currentTileKey === 'carto_dark' ? 'active' : '') + '" data-tile="carto_dark">Carto Dark</button>' +
                        '<button class="tile-btn ' + (currentTileKey === 'osm_standard' ? 'active' : '') + '" data-tile="osm_standard">OSM Standar</button>' +
                        '<button class="tile-btn ' + (currentTileKey === 'carto_light' ? 'active' : '') + '" data-tile="carto_light">Carto Light</button>' +
                    '</div>' +
                '</div>' +

                '<div class="map-controls-group">' +
                    '<div class="group-title">Filter Moda</div>' +
                    '<div class="mode-filter-row" role="group">' +
                        '<button class="mode-filter active" data-mode="ALL">Semua (' + shipments.length + ')</button>' +
                        '<button class="mode-filter" data-mode="AIR"><span class="mode-dot air"></span>✈️ Udara</button>' +
                        '<button class="mode-filter" data-mode="SEA"><span class="mode-dot sea"></span>🚢 Laut</button>' +
                        '<button class="mode-filter" data-mode="LAND"><span class="mode-dot land"></span>🚚 Darat</button>' +
                    '</div>' +
                '</div>' +

                '<div class="map-controls-group">' +
                    '<div class="group-title">Cari Armada / Kargo</div>' +
                    '<div class="map-search-wrap">' +
                        '<input type="text" id="map-search-input" class="map-search-field" placeholder="Batu Bara, Unimal, Belawan, LHK...">' +
                        '<button type="button" id="map-search-clear" class="map-search-clear" title="Hapus">×</button>' +
                    '</div>' +
                '</div>' +

                '<div class="map-controls-group">' +
                    '<div class="group-title">Lapisan Fasilitas (OSM)</div>' +
                    '<div class="facility-row">' +
                        '<button class="layer-toggle active" data-layer="shipments">Armada Live</button>' +
                        '<button class="layer-toggle" data-layer="ports">Pelabuhan</button>' +
                        '<button class="layer-toggle" data-layer="airports">Bandara</button>' +
                        '<button class="layer-toggle" data-layer="land">Depo Kargo</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            // Top-Right Quick Focus Presets
            '<div class="map-quick-views">' +
                '<button class="quick-view-btn" data-view="aceh">📍 Fokus Aceh & Unimal</button>' +
                '<button class="quick-view-btn" data-view="sumut">📍 Fokus Sumatra Utara</button>' +
                '<button class="quick-view-btn" data-view="global">🌐 Tampilan Global (Dunia)</button>' +
            '</div>' +

            '<div class="map-source" id="map-source">Peta Berbasis Data © OpenStreetMap contributors · Live tracking ' + demoCount + ' armada kargo darat, laut & udara secara real-time.</div>' +
        '</div>' +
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

    const weatherCond = shipment.weather_condition || 'Cerah Berawan (Kondusif)';
    const weatherTemp = shipment.weather_temp_c != null ? shipment.weather_temp_c + '°C' : '28°C';
    const weatherImpact = shipment.weather_impact || 'Kondisi cuaca mendukung perjalanan. Kecepatan optimal.';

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

    const mapElement = document.getElementById('operations-map');
    if (!mapElement) return;

    if (typeof L === 'undefined') {
        mapElement.innerHTML = alertBox('Peta Belum Termuat', 'Periksa koneksi internet untuk memuat Leaflet dan OpenStreetMap.');
        return;
    }

    operationsMap = L.map('operations-map', {
        worldCopyJump: true,
        zoomControl: false,
        attributionControl: true
    }).setView([4.8, 98.2], 5);

    L.control.zoom({ position: 'bottomleft' }).addTo(operationsMap);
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
                operationsMap.flyTo([5.25, 96.6], 8, { duration: 1.2 });
            } else if (view === 'sumut') {
                operationsMap.flyTo([3.55, 98.9], 8.5, { duration: 1.2 });
            } else if (view === 'global') {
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
                const el = document.getElementById('map-source');
                if (el) el.textContent = 'Peta © OpenStreetMap contributors · Live tracking ' + allMovingEntries.length + ' armada kargo darat, laut & udara secara real-time.';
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
        if (source) source.textContent = 'Perbesar peta ke level 8 untuk memuat fasilitas pelabuhan/bandara nyata dari OpenStreetMap.';
        facilityLayer.clearLayers();
        return;
    }
    const bounds = operationsMap.getBounds();
    if (bounds.getNorth() - bounds.getSouth() > 3 || bounds.getEast() - bounds.getWest() > 4) {
        if (source) source.textContent = 'Perbesar lagi sampai area lebih spesifik (< 3° × 4°).';
        facilityLayer.clearLayers();
        return;
    }
    const type = facilityType, request = ++facilityRequest;
    if (source) source.textContent = 'Memuat fasilitas ' + ({ports: 'pelabuhan', airports: 'bandara', land: 'gudang kargo'}[type]) + ' dari OpenStreetMap Overpass…';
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
        if (source) source.textContent = result.data.length + ' fasilitas teridentifikasi · OpenStreetMap / Overpass.';
    } catch (error) {
        if (request === facilityRequest && source) source.textContent = 'Data fasilitas OpenStreetMap sementara belum tersedia: ' + error.message;
    }
}

document.getElementById('global-search').addEventListener('submit', event => {
    event.preventDefault();
    state.filters = {shipment_number: document.getElementById('global-search-input').value.trim()};
    setView('shipments');
});

render();
