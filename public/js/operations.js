let operationsMap = null;
let currentTileLayer = null;
let currentTileKey = 'osm_standard';
let facilityLayer = null;
let facilityType = null;
let facilityRequest = 0;
let demoAnimation = null;
let allShipmentEntries = [];
let allMovingEntries = [];
let activeModeFilter = 'ALL';
let activeSearchQuery = '';
let activeCharts = {};
let activeInspectedShipmentId = null;

const tileProviders = {
    osm_standard: {
        name: 'OpenStreetMap',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a> contributors'
    },
    osm_hot: {
        name: 'OSM Cerah',
        url: 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        attribution: '© OpenStreetMap contributors, Humanitarian OpenStreetMap Team'
    },
    esri_gray: {
        name: 'Kanvas Abu-abu',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles © Esri, DeLorme, NAVTEQ'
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
    BOOKED: '#0284c7',
    PICKED_UP: '#0d9488',
    IN_TRANSIT: '#059669',
    DELIVERED: '#6366f1'
};

const modeNames = {
    AIR: 'Kargo Udara',
    SEA: 'Kargo Laut',
    LAND: 'Logistik Darat'
};

const modeColors = {
    AIR: '#0284c7',
    SEA: '#0d9488',
    LAND: '#d97706'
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

    document.getElementById('nav-unread').textContent = data.unread_notifications ? '(' + data.unread_notifications + ')' : '';

    if (role === 'CUSTOMER') {
        renderCustomerDashboard(data, ops, shipments);
        return;
    }

    renderStaffDashboard(data, ops, shipments, role);
};

function renderCustomerDashboard(data, ops, shipments) {
    window.currentCustomerShipments = shipments;
    const totalShipments = Number(data.shipments || shipments.length || 0);
    const inTransitCount = Number(data.in_transit || 0);
    const deliveredCount = Number(data.delivered || 0);
    const delayedCount = Number(data.delayed || 0);
    const openExceptionsCount = Number(data.open_exceptions || 0);
    const totalValuation = shipments.reduce((sum, s) => sum + Number(s.total_declared_value || 0), 0) || Number(data.total_cargo_value || 0);
    const onTimeRate = totalShipments > 0 ? Math.round(((totalShipments - delayedCount) / totalShipments) * 100) : 100;

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    // Collect recent timeline updates across customer shipments
    const recentMilestones = [];
    shipments.forEach(s => {
        (s.trackingEvents || []).forEach(evt => {
            recentMilestones.push({
                shipmentId: s.id,
                shipmentNumber: s.number,
                cargo: s.cargo_type,
                eventType: evt.event_type,
                occurredAt: evt.occurred_at,
                location: evt.location?.name,
                desc: evt.description
            });
        });
    });
    recentMilestones.sort((a, b) => new Date(b.occurredAt) - new Date(a.occurredAt));

    content.innerHTML = '<div class="dashboard-wrap">' +
        // Customer Welcome Header
        '<div class="customer-portal-header">' +
            '<div>' +
                '<div class="customer-badge-row">' +
                    '<span class="customer-portal-badge">Portal Pelacakan Pelanggan</span>' +
                    '<span class="customer-user-badge">Akun: ' + e(user.name) + '</span>' +
                '</div>' +
                '<h1>Halo, ' + e(user.name) + '</h1>' +
                '<p class="customer-portal-subtitle">Visibilitas kargo pribadi Anda. Pantau posisi live armada, jadwal tiba (ETA), rute transit Aceh, Sumut & Global, serta nilai proteksi muatan barang.</p>' +
            '</div>' +
            '<div class="customer-header-actions">' +
                '<button class="button primary live-map-btn" data-view="map">' +
                    '<span class="live-indicator"></span>' +
                    '<span>Peta Pelacakan Kiriman (' + totalShipments + ' Armada)</span>' +
                '</button>' +
                '<button class="button subtle" data-view="shipments">Daftar Kiriman Saya</button>' +
            '</div>' +
        '</div>' +

        // 5 Customer-Centric KPI Cards
        '<div class="dashboard-kpis">' +
            '<div class="kpi-card">' +
                '<div class="kpi-label">Total Kiriman Saya</div>' +
                '<div class="kpi-value">' + money(totalShipments) + '</div>' +
                '<div class="kpi-context">Pesanan kargo aktif Anda</div>' +
            '</div>' +
            '<div class="kpi-card highlight-transit">' +
                '<div class="kpi-label">Dalam Perjalanan</div>' +
                '<div class="kpi-value">' + money(inTransitCount) + '</div>' +
                '<div class="kpi-context">' + airCount + ' Udara · ' + seaCount + ' Laut · ' + landCount + ' Darat</div>' +
            '</div>' +
            '<div class="kpi-card highlight-ontime">' +
                '<div class="kpi-label">Terkirim Sukses</div>' +
                '<div class="kpi-value">' + money(deliveredCount) + '</div>' +
                '<div class="kpi-context">Telah sampai di tujuan akhir</div>' +
            '</div>' +
            '<div class="kpi-card highlight-val">' +
                '<div class="kpi-label">Total Nilai Kargo Anda</div>' +
                '<div class="kpi-value">' + formatRupiah(totalValuation) + '</div>' +
                '<div class="kpi-context">Nilai komoditas terproteksi</div>' +
            '</div>' +
            '<div class="kpi-card ' + (delayedCount > 0 ? 'highlight-alert' : '') + '">' +
                '<div class="kpi-label">Kendala Cuaca / Delay</div>' +
                '<div class="kpi-value">' + (delayedCount > 0 ? money(delayedCount) + ' Delays' : '0 Kendala') + '</div>' +
                '<div class="kpi-context">' + (delayedCount > 0 ? (openExceptionsCount + ' catatan investigasi') : 'Seluruh kiriman tepat waktu') + '</div>' +
            '</div>' +
        '</div>' +

        // Clean Minimalist Map Toolbar (Identical to admin: mode filters, regional focus, tile switchers, search)
        '<div class="map-toolbar customer-map-toolbar" role="toolbar" aria-label="Kontrol Peta Pelacakan">' +
            '<div class="map-toolbar-row primary-controls">' +
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Moda:</span>' +
                    '<div class="button-group mode-group" role="group">' +
                        '<button type="button" class="tool-btn mode-filter active" data-mode="ALL">Semua (' + shipments.length + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="AIR"><span class="mode-dot air"></span>Udara (' + airCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="SEA"><span class="mode-dot sea"></span>Laut (' + seaCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="LAND"><span class="mode-dot land"></span>Darat (' + landCount + ')</button>' +
                    '</div>' +
                '</div>' +

                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Fokus Wilayah:</span>' +
                    '<div class="button-group region-group">' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="aceh">Aceh & Unimal</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="sumut">Sumatera Utara</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="global">Seluruh Dunia</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            '<div class="map-toolbar-row secondary-controls">' +
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Peta:</span>' +
                    '<div class="button-group tile-group">' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_standard' ? 'active' : '') + '" data-tile="osm_standard">OpenStreetMap</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_hot' ? 'active' : '') + '" data-tile="osm_hot">OSM Cerah</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'esri_gray' ? 'active' : '') + '" data-tile="esri_gray">Kanvas Abu-abu</button>' +
                    '</div>' +
                '</div>' +

                '<div class="toolbar-group search-group">' +
                    '<div class="map-search-wrap">' +
                        '<input type="text" id="map-search-input" class="map-search-field" placeholder="Cari kargo atau nomor resi Anda...">' +
                        '<button type="button" id="map-search-clear" class="map-search-clear" title="Hapus pencarian">×</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>' +

        // Customer Live OpenStreetMap Card (Identical Leaflet OSM engine, strictly scoped to this customer\'s cargo)
        '<div class="ops-map-card">' +
            '<div class="ops-map" id="operations-map" aria-label="Peta Pelacakan Kargo Anda"></div>' +
            '<div class="map-source" id="map-source">Basis data OpenStreetMap · Menampilkan ' + shipments.length + ' armada kargo milik Anda yang bergerak secara live.</div>' +
        '</div>' +

        // Active Shipments Showcase Panel
        '<section class="customer-showcase-panel">' +
            '<div class="customer-showcase-head">' +
                '<div>' +
                    '<h2>Daftar Kargo & Paket Kiriman Anda</h2>' +
                    '<p class="muted">Klik nomor pengiriman atau tombol lacak rincian untuk membuka rute, status cuaca, dan timeline.</p>' +
                '</div>' +
                '<div class="customer-filter-tabs">' +
                    '<button type="button" class="cust-tab-btn active" data-cust-filter="ALL">Semua (' + shipments.length + ')</button>' +
                    '<button type="button" class="cust-tab-btn" data-cust-filter="IN_TRANSIT">Dalam Perjalanan (' + inTransitCount + ')</button>' +
                    '<button type="button" class="cust-tab-btn" data-cust-filter="DELIVERED">Terkirim (' + deliveredCount + ')</button>' +
                    '<button type="button" class="cust-tab-btn" data-cust-filter="DELAYED">Ada Kendala (' + delayedCount + ')</button>' +
                '</div>' +
            '</div>' +
            '<div class="customer-shipments-container" id="cust-shipments-list">' +
                renderCustomerShipmentCards(shipments) +
            '</div>' +
        '</section>' +

        // Bottom Section: Recent Milestones & Service Assurance
        '<div class="customer-bottom-grid">' +
            '<section class="panel customer-milestones-panel">' +
                '<div class="panel-head">' +
                    '<h2>Pembaruan Posisi & Checkpoint Terkini</h2>' +
                    '<span class="chart-tag">Log Perjalanan</span>' +
                '</div>' +
                (recentMilestones.length ? '<ol class="customer-milestone-list">' +
                    recentMilestones.slice(0, 5).map(item => {
                        return '<li>' +
                            '<div class="ms-head">' +
                                '<strong>' + e(item.eventType.replaceAll('_', ' ')) + '</strong>' +
                                '<button class="button subtle mono mini" data-open="' + item.shipmentId + '">' + e(item.shipmentNumber) + '</button>' +
                            '</div>' +
                            '<div class="ms-meta">' + e(date(item.occurredAt)) + (item.location ? ' · ' + e(item.location) : '') + '</div>' +
                            '<p class="ms-desc">' + e(item.desc || ('Muatan ' + item.cargo + ' tiba di titik transit.')) + '</p>' +
                        '</li>';
                    }).join('') +
                '</ol>' : '<div class="empty-mini">Pembaruan checkpoint akan tampil saat armada mulai bergerak.</div>') +
            '</section>' +

            '<section class="panel customer-assurance-panel">' +
                '<div class="panel-head">' +
                    '<h2>Jaminan & Standar Layanan Pengiriman</h2>' +
                    '<span class="chart-tag">Layanan CargoTrace</span>' +
                '</div>' +
                '<div class="assurance-list">' +
                    '<div class="assurance-item">' +
                        '<div class="assurance-title">Transparansi Nilai Deklarasi</div>' +
                        '<p>Setiap komoditas yang Anda kirimkan terdaftar dengan nominal valuasi resmi untuk jaminan proteksi dan asuransi transit hingga tiba di tujuan.</p>' +
                    '</div>' +
                    '<div class="assurance-item">' +
                        '<div class="assurance-title">Radar Cuaca Maritim & Penerbangan Otomatis</div>' +
                        '<p>Sistem CargoTrace secara otomatis mengintegrasikan sensor cuaca global untuk memitigasi potensi badai, gelombang tinggi Selat Malaka, dan kabut.</p>' +
                    '</div>' +
                    '<div class="assurance-item">' +
                        '<div class="assurance-title">Bantuan Operasional Logistik 24/7</div>' +
                        '<p>Butuh penyesuaian penerima, pergudangan transit di Krueng Geukueh atau Belawan, atau jadwal khusus? Tim operator kami siap berkoordinasi langsung.</p>' +
                    '</div>' +
                '</div>' +
            '</section>' +
        '</div>' +
    '</div>';

    initializeOperationsMap(shipments);
}

function renderCustomerShipmentCards(list) {
    if (!list || !list.length) {
        return '<div class="empty-customer-box">Tidak ada kiriman kargo yang sesuai dengan filter ini.</div>';
    }
    return '<div class="customer-cards-grid">' + list.map(s => {
        const mode = s.transport_mode || 'LAND';
        const modeColor = modeColors[mode] || '#0284c7';
        const isDelayed = Boolean(s.is_delayed || (s.delay && s.delay.is_delayed));
        const delayHours = s.delay_hours || (s.delay ? s.delay.delay_hours : 0);
        const activeExc = (s.active_exceptions && s.active_exceptions.length) ? s.active_exceptions[0] : null;

        return '<div class="cust-cargo-card ' + (isDelayed ? 'has-delay' : '') + '">' +
            '<div class="cust-card-top">' +
                '<div class="cust-card-id">' +
                    '<button class="button subtle mono bold" data-open="' + s.id + '">' + e(s.number) + '</button>' +
                    '<span class="cust-mode-pill" style="border-color:' + modeColor + ';color:' + modeColor + '">' +
                        modeNames[mode] +
                    '</span>' +
                '</div>' +
                '<div class="cust-card-badges">' +
                    badge(s.status) +
                    (isDelayed ? '<span class="badge ' + (s.delay_severity || 'HIGH') + '">Delay ' + (delayHours ? '+' + delayHours + 'j' : '') + '</span>' : '<span class="badge DELIVERED">Tepat Waktu</span>') +
                '</div>' +
            '</div>' +
            '<div class="cust-card-body">' +
                '<div class="cust-commodity-name">' + e(s.cargo_type) + '</div>' +
                '<div class="cust-route-row">' +
                    '<div class="cust-point origin">' +
                        '<span class="point-dot origin-dot"></span>' +
                        '<div><strong>' + e(s.origin_city || s.origin) + '</strong><small>' + e(s.origin) + '</small></div>' +
                    '</div>' +
                    '<div class="cust-route-arrow">&rarr;</div>' +
                    '<div class="cust-point dest">' +
                        '<span class="point-dot dest-dot"></span>' +
                        '<div><strong>' + e(s.destination_city || s.destination) + '</strong><small>' + e(s.destination) + '</small></div>' +
                    '</div>' +
                '</div>' +
                '<div class="cust-details-grid">' +
                    '<div><span class="cust-det-label">Pengangkut:</span><strong>' + e(s.carrier || 'CargoTrace Logistics') + '</strong></div>' +
                    '<div><span class="cust-det-label">Valuasi Deklarasi:</span><strong class="cust-val-highlight">' + formatRupiah(s.total_declared_value) + '</strong></div>' +
                    '<div><span class="cust-det-label">Estimasi Tiba (ETA):</span><span>' + date(s.eta_at || s.expected_arrival_at) + '</span></div>' +
                '</div>' +
                (activeExc ? '<div class="cust-exception-alert"><span class="alert-icon-clean">!</span><div><strong>Kendala Perjalanan:</strong> ' + e(activeExc.description || activeExc.type.replaceAll('_', ' ')) + '</div></div>' : '') +
            '</div>' +
            '<div class="cust-card-foot">' +
                '<button class="button primary small-button" data-open="' + s.id + '">Lacak Rincian & Peta &rarr;</button>' +
            '</div>' +
        '</div>';
    }).join('') + '</div>';
}

function renderStaffDashboard(data, ops, shipments, userRole) {
    const totalShipments = Number(data.shipments || shipments.length || 0);
    const inTransitCount = Number(data.in_transit || 0);
    const deliveredCount = Number(data.delivered || 0);
    const delayedCount = Number(data.delayed || 0);
    const openExceptionsCount = Number(data.open_exceptions || 0);

    const onTimeRate = totalShipments > 0 ? Math.round(((totalShipments - delayedCount) / totalShipments) * 100) : 100;
    const totalValuation = shipments.reduce((sum, s) => sum + Number(s.total_declared_value || 0), 0) || Number(data.total_cargo_value || 0);

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    const isAdmin = userRole === 'ADMINISTRATOR';

    content.innerHTML = '<div class="dashboard-wrap">' +
        // Top Clean Header
        '<div class="dashboard-header">' +
            '<div>' +
                '<h1>' + (isAdmin ? 'Konsol Administrator Utama' : 'Konsol Operasional Logistik') + '</h1>' +
                '<p class="dashboard-subtitle">' +
                    (isAdmin
                        ? 'Pengawasan menyeluruh sistem CargoTrace, tata kelola armada, hak akses pengguna, dan riwayat audit.'
                        : 'Monitoring armada multi-moda Aceh, Sumut & Global, pemantauan jadwal, serta penanganan kendala rantai pasok.') +
                '</p>' +
            '</div>' +
            '<div class="dashboard-actions">' +
                (isAdmin
                    ? '<button class="button subtle" data-view="users">Akun Pengguna</button>' +
                      '<button class="button subtle" data-view="settings">Ambang SLA</button>' +
                      '<button class="button subtle" data-view="audits">Log Audit</button>'
                    : '<button class="button primary" data-action="shipment-new">+ Buat Pengiriman</button>' +
                      '<button class="button subtle" data-view="exceptions">Pengecualian (' + ops.exceptions.length + ')</button>'
                ) +
                '<button class="button primary live-map-btn" data-view="map">' +
                    '<span class="live-indicator"></span>' +
                    '<span>Buka Peta Global Live (' + totalShipments + ' Armada)</span>' +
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
                '<div class="kpi-value">' + formatRupiah(totalValuation) + '</div>' +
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
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Distribusi Status Pengiriman</h2>' +
                    '<span class="chart-tag">Siklus Hidup Kargo</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-status"></canvas>' +
                '</div>' +
            '</div>' +
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Sebaran Moda Transportasi</h2>' +
                    '<span class="chart-tag">Multi-Moda Global</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-modes"></canvas>' +
                '</div>' +
            '</div>' +
            '<div class="chart-panel">' +
                '<div class="chart-panel-head">' +
                    '<h2>Performa Ketepatan Waktu Armada</h2>' +
                    '<span class="chart-tag">Efisiensi Carrier</span>' +
                '</div>' +
                '<div class="chart-container">' +
                    '<canvas id="chart-carriers"></canvas>' +
                '</div>' +
            '</div>' +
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
                        '<div class="comm-category">Tambang</div>' +
                        '<div class="comm-info">' +
                            '<strong>Batu Bara Bituminus & Pupuk PIM</strong>' +
                            '<small>Pelabuhan Krueng Geukueh (Lhokseumawe) &rarr; Rotterdam</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 21,75 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-category">Pertanian</div>' +
                        '<div class="comm-info">' +
                            '<strong>Biji Kopi Arabika Gayo Specialty</strong>' +
                            '<small>Bandara Malikussaleh (Unimal) &rarr; Singapore Changi</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 3,75 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-category">Ekspor CPO</div>' +
                        '<div class="comm-info">' +
                            '<strong>Minyak Kelapa Sawit (CPO) Grade Ekspor</strong>' +
                            '<small>Pelabuhan Belawan (Medan) &rarr; Shanghai Yangshan</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 98,40 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-category">Teknologi</div>' +
                        '<div class="comm-info">' +
                            '<strong>Komponen Semikonduktor & Elektronik</strong>' +
                            '<small>Bandara Kualanamu (Medan) &rarr; Tokyo Haneda</small>' +
                        '</div>' +
                        '<div class="comm-val">Rp 12,80 Miliar</div>' +
                    '</div>' +
                    '<div class="commodity-row">' +
                        '<div class="comm-category">Logistik Darat</div>' +
                        '<div class="comm-info">' +
                            '<strong>Batu Bara Pasokan PLTU & Kopi Gayo</strong>' +
                            '<small>Hub Logistik Unimal Reuleuet &rarr; KIM Mabar Medan</small>' +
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

    // Render Clean Chart.js Visualizations for Light Mode
    renderDashboardCharts(ops.status_counts, { air: airCount, sea: seaCount, land: landCount }, ops.carriers, ops.exceptions);
}

    // Render Clean Chart.js Visualizations for Light Mode
    renderDashboardCharts(ops.status_counts, { air: airCount, sea: seaCount, land: landCount }, ops.carriers, ops.exceptions);
};

function renderDashboardCharts(statusCounts, modes, carriers, exceptions) {
    if (typeof Chart === 'undefined') {
        renderFallbackCharts(statusCounts, modes, carriers);
        return;
    }

    Chart.defaults.color = '#475569';
    Chart.defaults.font.family = "'Source Sans 3', system-ui, -apple-system, sans-serif";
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
                    backgroundColor: ['#94a3b8', '#0284c7', '#0d9488', '#059669', '#6366f1'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, padding: 12, color: '#475569' } }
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
                labels: ['Kargo Udara (' + modes.air + ')', 'Kargo Laut (' + modes.sea + ')', 'Logistik Darat (' + modes.land + ')'],
                datasets: [{
                    data: [modes.air, modes.sea, modes.land],
                    backgroundColor: ['#0284c7', '#059669', '#d97706'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, padding: 14, color: '#475569' } }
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
                        backgroundColor: '#059669',
                        borderRadius: 4
                    },
                    {
                        label: 'Total Pengiriman',
                        data: topCarriers.map(c => Number(c.total || 0)),
                        backgroundColor: '#e2e8f0',
                        borderColor: '#cbd5e1',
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
                    x: { grid: { color: '#f1f5f9' }, ticks: { color: '#64748b' } },
                    y: { grid: { display: false }, ticks: { color: '#334155' } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, color: '#475569' } }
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
                    backgroundColor: ['#0284c7', '#d97706', '#e11d48'],
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#475569' } },
                    y: { grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, color: '#64748b' } }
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
// PETA DETAIL PENGIRIMAN (LEAFLET OPENSTREETMAP)
// ==========================================
let detailMapInstance = null;
drawMap = function (data) {
    setTimeout(() => {
        initDetailLeafletMap(data);
    }, 30);
    return '<div class="detail-map-frame" id="detail-leaflet-map" style="height:320px;width:100%;border-radius:8px;overflow:hidden;border:1px solid var(--line);margin:12px 0;background:#f8fafc"></div>' +
        '<div class="map-legend"><span><b>●</b> Asal: ' + e(data.origin.name) + '</span><span style="color:#b45309">● Checkpoint (' + (data.points || []).length + ')</span><span style="color:#15803d">● Tujuan: ' + e(data.destination.name) + '</span></div>';
};

function initDetailLeafletMap(data) {
    if (detailMapInstance) {
        detailMapInstance.remove();
        detailMapInstance = null;
    }
    const el = document.getElementById('detail-leaflet-map');
    if (!el || typeof L === 'undefined' || !data || !data.origin || !data.destination) return;

    const from = [Number(data.origin.latitude), Number(data.origin.longitude)];
    const to = [Number(data.destination.latitude), Number(data.destination.longitude)];
    const pts = (data.points || []).map(p => [Number(p.latitude), Number(p.longitude)]).filter(p => Number.isFinite(p[0]) && Number.isFinite(p[1]));

    detailMapInstance = L.map(el, {
        scrollWheelZoom: false,
        zoomControl: true
    }).setView(from, 6);

    const tile = tileProviders[currentTileKey] || tileProviders.osm_standard;
    L.tileLayer(tile.url, { attribution: tile.attribution }).addTo(detailMapInstance);

    const fullRoute = [from, ...pts, to];
    L.polyline(fullRoute, {
        color: '#0284c7',
        weight: 3,
        opacity: 0.8,
        dashArray: '6 6'
    }).addTo(detailMapInstance);

    // Origin marker (Blue)
    L.circleMarker(from, {
        radius: 7,
        color: '#0284c7',
        fillColor: '#0284c7',
        fillOpacity: 1
    }).bindPopup('<strong>Titik Asal:</strong><br>' + e(data.origin.name) + (data.origin.city ? '<br><small>' + e(data.origin.city) + '</small>' : '')).addTo(detailMapInstance);

    // Destination marker (Green)
    L.circleMarker(to, {
        radius: 7,
        color: '#059669',
        fillColor: '#059669',
        fillOpacity: 1
    }).bindPopup('<strong>Titik Tujuan:</strong><br>' + e(data.destination.name) + (data.destination.city ? '<br><small>' + e(data.destination.city) + '</small>' : '')).addTo(detailMapInstance);

    // Checkpoint markers
    pts.forEach((pt, idx) => {
        L.circleMarker(pt, {
            radius: 5,
            color: '#d97706',
            fillColor: '#d97706',
            fillOpacity: 0.9
        }).bindPopup('<strong>Titik Checkpoint #' + (idx + 1) + '</strong>').addTo(detailMapInstance);
    });

    try {
        detailMapInstance.fitBounds(L.latLngBounds(fullRoute), { padding: [30, 30] });
    } catch (_) {}
}

// ==========================================
// 2. PETA GLOBAL LIVE (CLEAN MAP TOOLBAR & VIEW)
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
                '<h1>' + (role === 'CUSTOMER' ? 'Peta Pelacakan Kiriman Kargo Anda' : 'Peta Navigasi & Pelacakan Armada Global') + '</h1>' +
                '<p>' + (role === 'CUSTOMER' ? 'Pelacakan langsung armada pembawa muatan kargo Anda di darat, laut, dan udara secara waktu nyata.' : 'Pelacakan seluruh 36 armada kargo darat, laut, dan udara secara waktu nyata dengan pengaruh cuaca dan valuasi nominal.') + '</p>' +
            '</div>' +
            '<div class="map-view-actions">' +
                '<span class="stat-pill"><i class="mode-dot air"></i> Udara: ' + airCount + '</span>' +
                '<span class="stat-pill"><i class="mode-dot sea"></i> Laut: ' + seaCount + '</span>' +
                '<span class="stat-pill"><i class="mode-dot land"></i> Darat: ' + landCount + '</span>' +
                '<button class="button small-button subtle" data-view="dashboard">' + (role === 'CUSTOMER' ? 'Kembali ke Portal Pelacakan' : 'Kembali ke Ringkasan') + '</button>' +
            '</div>' +
        '</div>' +

        // Clean Minimalist Map Toolbar (Placed above the map, outside)
        '<div class="map-toolbar" role="toolbar" aria-label="Kontrol Peta">' +
            '<div class="map-toolbar-row primary-controls">' +
                // Mode Filters (Clean, No Emojis)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Moda:</span>' +
                    '<div class="button-group mode-group" role="group">' +
                        '<button type="button" class="tool-btn mode-filter active" data-mode="ALL">Semua (' + shipments.length + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="AIR"><span class="mode-dot air"></span>Udara (' + airCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="SEA"><span class="mode-dot sea"></span>Laut (' + seaCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="LAND"><span class="mode-dot land"></span>Darat (' + landCount + ')</button>' +
                    '</div>' +
                '</div>' +

                // Regional Focus Presets (Fixed: uses data-region, not data-view!)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Fokus Wilayah:</span>' +
                    '<div class="button-group region-group">' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="aceh">Aceh & Unimal</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="sumut">Sumatera Utara</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="global">Seluruh Dunia</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            '<div class="map-toolbar-row secondary-controls">' +
                // Free Tile Switchers (No API key needed)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Peta:</span>' +
                    '<div class="button-group tile-group">' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_standard' ? 'active' : '') + '" data-tile="osm_standard">OpenStreetMap</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_hot' ? 'active' : '') + '" data-tile="osm_hot">OSM Cerah</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'esri_gray' ? 'active' : '') + '" data-tile="esri_gray">Kanvas Abu-abu</button>' +
                    '</div>' +
                '</div>' +

                // Facility Toggles
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Fasilitas:</span>' +
                    '<div class="button-group facility-group">' +
                        '<button type="button" class="tool-btn layer-toggle active" data-layer="shipments">Armada Bergerak</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="ports">Pelabuhan</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="airports">Bandara</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="land">Depo Kargo</button>' +
                    '</div>' +
                '</div>' +

                // Live Search Input Field
                '<div class="toolbar-group search-group">' +
                    '<div class="map-search-wrap">' +
                        '<input type="text" id="map-search-input" class="map-search-field" placeholder="Cari kargo, nomor, lokasi...">' +
                        '<button type="button" id="map-search-clear" class="map-search-clear" title="Hapus pencarian">×</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>' +

        // Clean Map Card (100% unobstructed, zero floating cards inside)
        '<div class="ops-map-card">' +
            '<div class="ops-map" id="operations-map" aria-label="Peta operasi global CargoTrace"></div>' +
            '<div class="map-source" id="map-source">Basis data OpenStreetMap · Pelacakan ' + demoCount + ' armada kargo darat, laut & udara secara real-time.</div>' +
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

// Compact & Minimalist Popup Card
function shipmentPopup(shipment) {
    const mode = shipment.transport_mode || 'LAND';
    const modeName = modeNames[mode] || 'Logistik';
    const isDelayed = Boolean(shipment.is_delayed);
    const delayHours = shipment.delay_hours || 0;
    const valuation = shipment.total_declared_value ? formatRupiah(shipment.total_declared_value) : 'Rp —';
    const vehicle = shipment.vehicle_name || (mode === 'AIR' ? 'Pesawat Kargo' : mode === 'SEA' ? 'Kapal Kontainer' : 'Truk Tronton');
    const cargoTitle = shipment.cargo_type || shipment.commodity || 'Kargo Terdaftar';
    const weightText = shipment.weight ? Number(shipment.weight).toLocaleString('id-ID') + ' Ton' : '—';
    const speed = shipment.speed_kmh ? shipment.speed_kmh + ' km/jam' : (mode === 'AIR' ? '820 km/jam' : mode === 'SEA' ? '24 km/jam' : '60 km/jam');
    const weatherCond = shipment.weather_condition || 'Cerah Kondusif';
    const etaText = date(shipment.eta_at || shipment.expected_arrival_at);

    // Status label and alert logic
    let statusClass = 'ontime';
    let statusText = 'Tepat Waktu';
    let statusNote = '';

    if (shipment.active_exception) {
        statusClass = 'failed';
        const excType = shipment.active_exception.type;
        if (excType === 'CUSTOMS_HOLD') statusText = 'Tertahan Bea Cukai';
        else if (excType === 'DAMAGED') statusText = 'Gagal Kirim (Rusak)';
        else if (excType === 'PORT_CONGESTION') statusText = 'Kongesti Pelabuhan';
        else if (excType === 'WEATHER_DELAY') statusText = 'Delay Cuaca Kritis';
        else if (excType === 'MISROUTED') statusText = 'Deviasi Rute';
        else statusText = 'Kendala Aktif';
        statusNote = shipment.active_exception.description || 'Pengecualian operasional sedang diselidiki.';
    } else if (isDelayed) {
        statusClass = 'delay';
        statusText = 'Terlambat (+' + (delayHours || 4) + ' Jam)';
        statusNote = shipment.weather_impact || 'Kecepatan pelayaran disesuaikan karena kondisi cuaca.';
    }

    return '<div class="shipment-popup compact">' +
        // Header Row: Vehicle Name & Status Pill
        '<div class="popup-top">' +
            '<div class="popup-title-area">' +
                '<strong>' + e(vehicle) + '</strong>' +
                '<span class="popup-code">' + e(shipment.number) + ' · ' + e(modeName) + '</span>' +
            '</div>' +
            '<span class="popup-pill ' + statusClass + '">' + e(statusText) + '</span>' +
        '</div>' +

        // Route Line
        '<div class="popup-route-compact">' +
            '<span class="origin">' + e(shipment.origin || 'Asal') + '</span>' +
            '<span class="arrow">&rarr;</span>' +
            '<span class="dest">' + e(shipment.destination || 'Tujuan') + '</span>' +
        '</div>' +

        // 4-cell Clean Stats Grid
        '<div class="popup-grid-compact">' +
            '<div class="grid-cell">' +
                '<span class="label">Muatan</span>' +
                '<span class="value">' + e(cargoTitle) + ' (' + e(weightText) + ')</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Valuasi</span>' +
                '<span class="value val-gold">' + e(valuation) + '</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Cuaca & Laju</span>' +
                '<span class="value">' + e(weatherCond) + ' · ' + e(speed) + '</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Estimasi Tiba</span>' +
                '<span class="value">' + e(etaText) + '</span>' +
            '</div>' +
        '</div>' +

        // Compact Alert / Delay Notice Bar (Only if there is an alert or delay)
        (statusNote ? '<div class="popup-notice-bar ' + statusClass + '">' + e(statusNote) + '</div>' : '') +

        // Open Detail Action
        '<div class="popup-foot-compact">' +
            '<button type="button" class="btn-popup-inspect" data-open="' + shipment.id + '">Buka Rincian Pengiriman</button>' +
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
    activeInspectedShipmentId = null;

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

    // Map popup events to freeze marker while user inspects popup
    operationsMap.on('popupclose', () => {
        activeInspectedShipmentId = null;
    });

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

        // Set active inspected ID on popup open
        marker.on('popupopen', () => {
            activeInspectedShipmentId = shipment.id;
        });

        // Bind sleek popup without autoPan fighting
        marker.bindPopup(shipmentPopup(shipment), {
            maxWidth: 330,
            minWidth: 280,
            autoPan: false,
            className: 'cargotrace-popup-custom'
        });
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
                    color: modeColors[mode] || '#0284c7',
                    weight: mode === 'SEA' ? 2.5 : 2,
                    opacity: 0.65,
                    dashArray: mode === 'AIR' ? '6 6' : mode === 'SEA' ? '8 5' : '4 4',
                    interactive: false
                }).addTo(shipmentLayer);
                allShipmentEntries.push({ marker: line, mode, isRouteLine: true });
                routesDrawn.add(routeKey);
            }

            // Slower, calm, realistic delivery speed (in milliseconds):
            // AIR: 240,000ms (4.0 min), LAND: 320,000ms (5.3 min), SEA: 450,000ms (7.5 min)
            allMovingEntries.push({
                marker,
                mode,
                shipment,
                route,
                offset: (allMovingEntries.length * 0.091) % 0.75,
                duration: mode === 'SEA' ? 450000 : (mode === 'AIR' ? 240000 : 320000)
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
        button.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            activeModeFilter = button.dataset.mode;
            document.querySelectorAll('.mode-filter').forEach(b => b.classList.toggle('active', b === button));
            filterShipmentsOnMap();
        });
    });

    // Tile Provider Switcher
    document.querySelectorAll('.tile-btn').forEach(btn => {
        btn.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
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
        searchClear.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            if (searchInput) searchInput.value = '';
            activeSearchQuery = '';
            filterShipmentsOnMap();
        });
    }

    // Quick View Focus Buttons (Aceh & Unimal, Sumatra Utara, Global)
    document.querySelectorAll('.quick-view-btn').forEach(btn => {
        btn.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            const region = btn.dataset.region;
            document.querySelectorAll('.quick-view-btn').forEach(b => b.classList.toggle('active', b === btn));
            if (region === 'aceh') {
                operationsMap.flyTo([5.23, 96.65], 8.5, { duration: 1.2 });
            } else if (region === 'sumut') {
                operationsMap.flyTo([3.58, 98.67], 8.5, { duration: 1.2 });
            } else if (region === 'global') {
                operationsMap.flyTo([16, 60], 2.5, { duration: 1.5 });
            }
        });
    });

    // Facility Layer Toggle
    document.querySelectorAll('.layer-toggle').forEach(button => {
        button.addEventListener('click', async (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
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
        if (timestamp - lastFrame >= 50 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            for (const item of allMovingEntries) {
                // When this vehicle is clicked and its popup is open, FREEZE its position!
                // This eliminates any popup jitter or stuttering ("macet-macet")!
                if (activeInspectedShipmentId && item.shipment && item.shipment.id === activeInspectedShipmentId) {
                    continue;
                }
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
        subdomains: key === 'esri_gray' ? '' : 'abc',
        attribution: config.attribution
    }).addTo(operationsMap);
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

document.addEventListener('click', event => {
    const tabBtn = event.target.closest('.cust-tab-btn');
    if (!tabBtn) return;
    const filter = tabBtn.dataset.custFilter;
    document.querySelectorAll('.cust-tab-btn').forEach(b => b.classList.toggle('active', b === tabBtn));
    const container = document.getElementById('cust-shipments-list');
    if (!container || !window.currentCustomerShipments) return;
    let filtered = window.currentCustomerShipments;
    if (filter === 'IN_TRANSIT') filtered = filtered.filter(s => s.status === 'IN_TRANSIT');
    else if (filter === 'DELIVERED') filtered = filtered.filter(s => s.status === 'DELIVERED');
    else if (filter === 'DELAYED') filtered = filtered.filter(s => s.is_delayed || (s.delay && s.delay.is_delayed));
    container.innerHTML = renderCustomerShipmentCards(filtered);
});

render();
