let operationsMap = null;
let currentTileLayer = null;
let currentTileKey = 'terrain';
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
let latestMapShipments = [];
let mapMotionPaused = false;

const tileProviders = {
    terrain: {
        name: 'Terrain',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles © Esri · USGS, NOAA, FAO, Garmin, OpenStreetMap contributors and the GIS User Community'
    },
    osm_standard: {
        name: 'OpenStreetMap',
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">OpenStreetMap</a> contributors'
    },
    osm_hot: {
        name: 'OSM Light',
        url: 'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        attribution: '© OpenStreetMap contributors, Humanitarian OpenStreetMap Team'
    },
    esri_gray: {
        name: 'Gray canvas',
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}',
        attribution: 'Tiles © Esri, DeLorme, NAVTEQ'
    }
};

const opsStatusNames = {
    CREATED: 'Created',
    BOOKED: 'Booked',
    PICKED_UP: 'Picked up',
    IN_TRANSIT: 'In transit',
    DELIVERED: 'Delivered'
};

const opsColors = {
    CREATED: '#64748b',
    BOOKED: '#447ec4',
    PICKED_UP: '#8b65b1',
    IN_TRANSIT: '#0E8991',
    DELIVERED: '#318357'
};

const modeNames = {
    AIR: 'Air freight',
    SEA: 'Ocean freight',
    LAND: 'Road freight'
};

const modeColors = {
    AIR: '#447ec4',
    SEA: '#16817e',
    LAND: '#b86d41'
};

const vehicleShapes = {
    AIR: '<path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>',
    SEA: '<path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0-1.22.85-2.61 1.32-4 1.32H2v2h2c1.38 0 2.74-.35 4-.99 2.53 1.32 5.47 1.32 8 0 1.26.64 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.34-.42-.6-.47L20 11V4c0-.55-.45-1-1-1h-6c-.55 0-1 .45-1 1v2H7V4c0-.55-.45-1-1-1H3c-.55 0-1 .45-1 1v7.62c-.28.06-.52.24-.65.49-.13.25-.14.54-.04.81L3.95 19zM14 5h4v6h-4V5z"/>',
    LAND: '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>'
};

function formatRupiah(value) {
    if (value == null || !Number.isFinite(Number(value))) return 'IDR —';
    return new Intl.NumberFormat(window.CargoI18n?.locale||'en-GB', {style:'currency', currency:'IDR', notation:'compact', maximumFractionDigits:2}).format(Number(value));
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
    window.scrollTo(0, 0);

    document.getElementById('nav-unread').textContent = data.unread_notifications ? '(' + data.unread_notifications + ')' : '';

    if (role === 'CUSTOMER') {
        renderCustomerDashboard(data, ops, shipments);
        return;
    }

    renderStaffDashboard(data, ops, shipments, role);
};

let customerSummarySnapshot = '';
let refreshingSummary = false;
setInterval(async () => {
    const portal = document.querySelector('.client-portal');
    if (!portal || document.hidden || refreshingSummary || state.view !== 'dashboard') return;
    refreshingSummary = true;
    try {
        const {data} = await api('/workspace/summary');
        if (JSON.stringify(data) !== customerSummarySnapshot && portal.isConnected) {
            const y = window.scrollY;
            await render();
            if (state.view === 'dashboard') window.scrollTo(0, y);
        }
    } catch (_) {
        // Keep the last loaded dashboard during a connection interruption.
    } finally {
        refreshingSummary = false;
    }
}, 30000);

function renderCustomerDashboard(data, ops, shipments) {
    window.currentCustomerShipments = shipments;
    const total = Number(data.shipments ?? shipments.length);
    const bookings = data.bookings || {};
    customerSummarySnapshot = JSON.stringify(data);
    const bookingLink = (label, count) => count ? '<a class="button subtle" href="/orders"><span>' + label + '</span> (' + Number(count) + ')</a>' : '';
    const bookingLinks = bookingLink('Awaiting staff scheduling', bookings.awaiting_schedule) + bookingLink('Awaiting payment', bookings.awaiting_payment);
    const transit = Number(data.in_transit || 0), delivered = Number(data.delivered || 0);
    const waiting = Math.max(0, total - transit - delivered);
    const delayed = Number(data.delayed || 0), issues = Number(data.open_exceptions || 0);
    const valuation = Number(data.total_cargo_value ?? shipments.reduce((sum, item) => sum + Number(item.total_declared_value || 0), 0));
    const recent = shipments.filter(item => item.latest_event_at).sort((a, b) => new Date(b.latest_event_at) - new Date(a.latest_event_at)).slice(0, 3);
    const stat = (kind, label, value, note) => '<button type="button" class="client-stat" data-kpi="' + kind + '"><span>' + label + '</span><strong>' + money(value) + '</strong><small>' + note + '</small></button>';
    content.innerHTML = '<div class="dashboard-wrap client-portal">' +
        '<div class="dashboard-intro client-intro">' +
            '<section class="customer-portal-header client-hero" aria-labelledby="client-title">' +
                '<img class="customer-hero-image" src="/images/cargotrace-panorama.webp" width="2172" height="724" fetchpriority="high" alt="Cargo transport by road, sea and air">' +
                '<div class="customer-hero-copy"><span class="client-eyebrow">CARGOTRACE / CUSTOMER PORTAL</span><h1 id="client-title">Every journey.<br><em>Within reach.</em></h1><p class="customer-portal-subtitle">Welcome, ' + e(user.name) + '. <br>Follow your shipments from departure to arrival.</p></div>' +
                (total === 0 && !data.bookings?.total ? '<div class="customer-header-actions"><span>No shipments yet</span><a class="button primary" href="/orders/new">Book your first shipment</a></div>' :
                '<div class="customer-header-actions"><button type="button" class="button primary" data-view="shipments">My shipments</button><button type="button" class="button subtle" data-view="map">Open tracking map</button></div>') +
            '</section>' +
            '<section class="customer-journey-panel client-film" aria-labelledby="customer-journey-title"><div class="customer-journey-copy"><span class="client-eyebrow">01 / CARGO JOURNEYS</span><h2 id="customer-journey-title">Different distances.<br> One connected journey.</h2><p>Explore how cargo travels across land, sea and air.</p><span class="client-film-caption">CargoTrace film · 20 seconds</span></div><div class="customer-journey-media"><video data-journey controls playsinline preload="metadata" width="1280" height="720" poster="/images/cargotrace-journey-poster.webp" aria-label="CargoTrace journey film"><source src="/videos/cargo-journey-hd-audio.mp4" type="video/mp4">Your browser does not support video playback.</video></div></section>' +
        '</div>' +
        '<section class="client-overview" aria-labelledby="client-overview-title">' +
        (bookings.total ? '<div class="client-account-line"><a href="/orders">Orders &amp; payments</a>' + bookingLinks + '</div>' : '') + '<div class="client-section-head"><div><span class="client-eyebrow">02 / OVERVIEW</span><h2 id="client-overview-title">Your journeys at a glance.</h2></div><button type="button" class="client-text-action" data-kpi="all">' + money(total) + ' registered shipments</button></div><div class="client-stats">' +
            stat('not_started', 'Not departed', waiting, 'Awaiting departure') + stat('in_transit', 'In transit', transit, 'Heading to destination') + stat('delivered', 'Delivered', delivered, 'Journey completed') + stat('delayed', 'Delayed ETA', delayed, 'ETA exceeds the planned arrival') +
        '</div><div class="client-account-line"><button type="button" data-kpi="value"><span>Recorded cargo value</span><strong>' + e(formatRupiah(valuation)) + '</strong></button><button type="button" data-kpi="exceptions"><span>Active exceptions</span><strong>' + money(issues) + '</strong></button></div></section>' +
        '<section class="customer-showcase-panel client-shipments" aria-labelledby="client-shipments-title"><div class="customer-showcase-head"><div><span class="client-eyebrow">03 / SHIPMENTS</span><h2 id="client-shipments-title">The details that matter.</h2><p>Select a shipment to review its route and history.</p></div><div class="customer-filter-tabs" role="group" aria-label="Filter shipments">' +
            [['ALL','All',total],['IN_TRANSIT','In transit',transit],['DELIVERED','Delivered',delivered],['DELAYED','Delayed',delayed]].map(([key,label,count],i)=>'<button type="button" class="cust-tab-btn'+(i===0?' active':'')+'" aria-pressed="'+(i===0)+'" data-cust-filter="'+key+'">'+label+' <span>'+money(count)+'</span></button>').join('') +
        '</div></div><div id="cust-shipments-list">' + renderCustomerShipmentList(shipments) + '</div></section>' +
        '<div class="client-support-grid"><section class="client-updates" aria-labelledby="client-updates-title"><div class="client-section-head"><div><span class="client-eyebrow">04 / UPDATES</span><h2 id="client-updates-title">Journey updates.</h2></div><button type="button" class="client-text-action" data-view="notifications">Notifications</button></div>' +
            (recent.length ? '<ol class="client-event-list">' + recent.map(item => '<li><button type="button" data-open="'+e(item.id)+'"><span class="client-event-meta"><strong class="mono">'+e(item.number)+'</strong><time datetime="'+e(item.latest_event_at)+'">'+e(date(item.latest_event_at))+'</time></span><strong>'+e(({IN_TRANSIT:'In transit',DELIVERED:'Arrived at destination',PICKED_UP:'Shipment picked up',BOOKED:'Departure booked',ARRIVED:'Arrived at checkpoint',DEPARTED:'Departed checkpoint'})[item.latest_event_type] || String(item.latest_event_type || 'Journey update').replaceAll('_',' '))+'</strong><span>'+e(item.latest_event_location || item.latest_event_description || 'An update was recorded for this shipment.')+'</span></button></li>').join('')+'</ol>' : '<p class="client-empty">No journey updates yet. New events will appear here when recorded.</p>') +
        '</section><section class="client-guide" aria-labelledby="client-guide-title"><span class="client-eyebrow">ABOUT TRACKING</span><h2 id="client-guide-title">Clear information.<br>Confident decisions.</h2><p>Positions reflect recorded events. Arrival estimates may change as the journey progresses.</p><dl><div><dt>Shipment position</dt><dd>See the latest recorded location and history in shipment details.</dd></div><div><dt>Estimated arrival</dt><dd>Compare the latest ETA with the planned arrival.</dd></div></dl><button type="button" class="button" data-view="map">Explore tracking map</button></section></div>' +
        '<footer class="client-footer"><strong>CargoTrace</strong><span>Road. Sea. Air.</span></footer></div>';
}

function renderCustomerShipmentList(list) {
    if (!list?.length) return '<div class="empty-customer-box">No shipments match these filters.</div>';
    const modes = { AIR: 'Air', SEA: 'Sea', LAND: 'Road' };
    return '<table class="customer-shipment-list"><caption class="sr-only">Your shipments, routes, statuses and arrival estimates</caption><thead><tr><th scope="col">Shipment</th><th scope="col">Origin</th><th scope="col">Destination</th><th scope="col">Status</th><th scope="col">Estimated arrival</th><th scope="col"><span class="sr-only">Details</span></th></tr></thead><tbody>' + list.map(s => {
        const delayed = Boolean(s.is_delayed || s.delay?.is_delayed);
        const hours = Number(s.delay_hours || s.delay?.delay_hours || 0);
        const issue = s.active_exception || s.active_exceptions?.[0];
        const status = opsStatusNames[s.status] || String(s.status || 'Not recorded').replaceAll('_', ' ');
        return '<tr>' +
            '<td class="shipment-info"><div class="shipment-identity"><button type="button" class="shipment-number" data-open="' + e(s.id) + '">' + e(s.number) + '</button><span class="shipment-mode">' + e(modes[s.transport_mode] || 'Mode not recorded') + '</span></div><span class="shipment-cargo">' + e(s.cargo_type || s.commodity || 'Cargo not recorded') + '</span></td>' +
            '<td data-label="Origin">' + e(s.origin_city || s.origin || 'Not recorded') + '</td>' +
            '<td data-label="Destination">' + e(s.destination_city || s.destination || 'Not recorded') + '</td>' +
            '<td data-label="Status"><span class="shipment-status status-' + e(s.status) + '">' + e(status) + '</span>' + (delayed ? '<small class="shipment-delay">Delayed ETA' + (hours > 0 ? ' ' + e(hours) + ' hours' : '') + '</small>' : issue ? '<small class="shipment-delay">Issue recorded</small>' : '') + '</td>' +
            '<td data-label="Estimated arrival">' + e(date(s.eta_at || s.expected_arrival_at)) + '</td>' +
            '<td class="shipment-action"><button type="button" class="shipment-detail-link" data-open="' + e(s.id) + '" aria-label="View details ' + e(s.number) + '">Details</button></td>' +
        '</tr>';
    }).join('') + '</tbody></table>';
}

function renderCargoSummary(shipments) {
    const groups = new Map();
    shipments.forEach(item => {
        const name = (item.commodity || item.cargo_type || 'Cargo').replace(/\s*\(Main cargo\)$/i, '');
        if (!groups.has(name)) groups.set(name, { items: [], value: 0 });
        const group = groups.get(name); group.items.push(item); group.value += Number(item.total_declared_value || 0);
    });
    return Array.from(groups).slice(0, 3).map(([name, group]) =>
        '<details class="cargo-summary-group"><summary><span><strong>' + e(name) + '</strong><small>' + group.items.length + ' shipments</small></span><span class="cargo-summary-value">' + formatRupiah(group.value) + '</span></summary><div class="cargo-summary-items">' + group.items.map(item => '<button class="button subtle mono" data-open="' + e(item.id) + '">' + e(item.number) + '</button>').join('') + '</div></details>'
    ).join('') || '<p class="muted">No cargo items recorded.</p>';
}

function renderExceptionSummary(exceptions) {
    const severityNames = { HIGH: 'High', MEDIUM: 'Medium', LOW: 'Low' };
    return exceptions.filter(item => item.status !== 'RESOLVED').slice(0, 3).map(item =>
        '<button type="button" class="exception-summary-row" data-exception="' + e(item.id) + '"><span class="exception-summary-head"><strong class="mono">' + e(item.shipment_number || 'Shipments') + '</strong><span class="severity-text severity-' + e(item.severity) + '">' + e(severityNames[item.severity] || item.severity) + '</span></span><span class="exception-summary-description">' + e(item.description || item.type.replaceAll('_', ' ')) + '</span><small>' + e(date(item.detected_at)) + '</small></button>'
    ).join('') || '<p class="muted">None active exceptions.</p>';
}

let visibleDetailStatus = null;
let visibleDetailEventId = null;
let detailRefreshInProgress = false;
setInterval(async () => {
    if (document.hidden || !state.shipment || detailRefreshInProgress || document.querySelector('dialog[open]') || document.activeElement?.closest('#status-form')) return;
    const shipmentId = state.shipment;
    detailRefreshInProgress = true;
    try {
        const [shipment, map] = await Promise.all([
            api('/shipments/' + shipmentId),
            api('/shipments/' + shipmentId + '/map')
        ]);
        if (state.shipment !== shipmentId) return;
        const eventId = map.data?.latest_position?.event_id ?? null;
        if (shipment.data.status !== visibleDetailStatus || eventId !== visibleDetailEventId) {
            const scrollY = window.scrollY;
            await shipmentDetail(shipmentId);
            window.scrollTo(0, scrollY);
        }
    } catch (_) {
        // A temporary connection failure keeps the last confirmed status visible.
    } finally {
        detailRefreshInProgress = false;
    }
}, 30000);
setInterval(async () => {
    if (document.hidden || state.view !== 'map' || state.shipment || !document.getElementById('operations-map')) return;
    try {
        const response = await api('/workspace/operations');
        if (state.view !== 'map' || state.shipment || !document.getElementById('operations-map')) return;
        document.dispatchEvent(new CustomEvent('cargotrace:positions-updated', {detail:{shipments:response.data.shipments || [],at:new Date().toISOString()}}));
    } catch (_) {
        document.dispatchEvent(new CustomEvent('cargotrace:positions-stale'));
        // Keep the last confirmed positions until the connection recovers.
    }
}, 30000);
function renderShipmentJourney(shipment) {
    visibleDetailStatus = shipment.status;
    const stages = [['CREATED','Created'],['BOOKED','Booked'],['PICKED_UP','Picked up'],['IN_TRANSIT','In transit'],['DELIVERED','Delivered']];
    const index = stages.findIndex(([key]) => key === shipment.status);
    const mode = ({AIR:'Air',SEA:'Sea',LAND:'Road'})[shipment.transport_mode] || 'Mode not recorded';
    return '<section class="journey-overview" aria-labelledby="journey-stage-title"><div class="journey-overview-head"><div><span class="mega-overline">SHIPMENT JOURNEY</span><h2 id="journey-stage-title">'+e(shipment.origin?.city || shipment.origin?.name || 'Origin unavailable')+' <span>to</span> '+e(shipment.destination?.city || shipment.destination?.name || 'Destination unavailable')+'</h2></div><span class="journey-mode">'+e(mode)+'</span></div><ol class="journey-stages">'+stages.map(([key,label],i)=>'<li class="'+(i<index?'completed':i===index?'current':'pending')+'"'+(i===index?' aria-current="step"':'')+'><span class="journey-step-index">'+String(i+1).padStart(2,'0')+'</span><span>'+label+'</span>'+(i===index?'<small>Recorded status</small>':'')+'</li>').join('')+'</ol></section>';
}

function renderPriorityDesk(exceptions, userRole) {
    const severity = {HIGH:0,MEDIUM:1,LOW:2};
    const active = exceptions.filter(item => item.status !== 'RESOLVED');
    const priority = [...active].sort((a,b)=>(severity[a.severity] ?? 3)-(severity[b.severity] ?? 3) || new Date(b.detected_at)-new Date(a.detected_at)).slice(0,3);
    return '<section class="priority-desk"><div class="priority-desk-intro"><span class="mega-overline">'+(userRole==='ADMINISTRATOR'?'OVERSIGHT':'FOLLOW UP')+'</span><h2>Needs your attention.</h2><p>'+active.length+' active exceptions in the loaded records.</p><button class="button subtle" data-view="exceptions">View all exceptions</button></div><div class="priority-desk-list">'+(priority.length?priority.map(item=>'<button type="button" class="priority-item" data-exception="'+e(item.id)+'"><span class="priority-item-top"><strong class="mono">'+e(item.shipment_number)+'</strong><span class="severity-text severity-'+e(item.severity)+'">'+e(({HIGH:'High',MEDIUM:'Medium',LOW:'Low'})[item.severity]||item.severity)+'</span></span><span>'+e(item.description||String(item.type).replaceAll('_',' '))+'</span><small>'+e(date(item.detected_at))+'</small></button>').join(''):'<p class="muted">No active exceptions need follow-up.</p>')+'</div></section>';
}

function renderStaffActivity(shipments) {
    const recent = shipments.filter(item => item.latest_event_at).sort((a,b)=>new Date(b.latest_event_at)-new Date(a.latest_event_at)).slice(0,3);
    return recent.map(item=>'<button type="button" class="priority-item" data-open="'+e(item.id)+'"><span class="priority-item-top"><strong class="mono">'+e(item.number)+'</strong><small>'+e(date(item.latest_event_at))+'</small></span><span>'+e(item.latest_event_location || item.latest_event_description || 'Journey update recorded')+'</span></button>').join('') || '<p class="muted">No journey updates yet.</p>';
}

function renderStaffDashboard(data, ops, shipments, userRole) {
    const totalShipments = Number(data.shipments || shipments.length || 0);
    const inTransitCount = Number(data.in_transit || 0);
    const deliveredCount = Number(data.delivered || 0);
    const delayedCount = Number(data.delayed || 0);
    const openExceptionsCount = Number(data.open_exceptions || 0);

    const onTimeRate = totalShipments > 0 ? Math.round(((totalShipments - delayedCount) / totalShipments) * 100) : 100;
    const totalValuation = Number(data.total_cargo_value ?? shipments.reduce((sum, s) => sum + Number(s.total_declared_value || 0), 0));

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    const isAdmin = userRole === 'ADMINISTRATOR';

    content.innerHTML = '<div class="dashboard-wrap staff-premium">' +
        '<div class="dashboard-intro">' +
        '<section class="staff-visual-banner"><img src="/images/cargotrace-panorama.webp" alt="Worldwide road, sea and air transport"><div><span class="mega-overline">CARGOTRACE / GLOBAL LOGISTICS</span><h2>Across the world.<br><em>Clarity at every stage.</em></h2><p>Every journey recorded. Every next step in view.</p></div></section>' +
        // Top Clean Header
        '<div class="dashboard-header">' +
            '<div>' +
                '<h1>' + (isAdmin ? 'Administrator overview' : 'Logistics operations') + '</h1>' +
                '<p class="dashboard-subtitle">' +
                    (isAdmin
                        ? 'Manage the worldwide network, user access and operational history.'
                        : 'Worldwide multimodal visibility, schedule monitoring and exception management.') +
                '</p>' +
            '</div>' +
            '<div class="dashboard-actions">' +
                (!isAdmin ? '<button class="button primary" data-action="shipment-new">Create shipment</button>' : '') +
                '<button class="button primary live-map-btn" data-view="map">' +
                    '<span>Open global map (' + totalShipments + ' shipments)</span>' +
                '</button>' +
            '</div>' +
        '</div>' +

        '<section class="customer-journey-panel" aria-label="Cargo journey"><div class="customer-journey-copy"><span class="mega-overline">CARGO JOURNEYS</span><h2>Road. Sea.<br><em>Connected worldwide.</em></h2><p>A connected journey across road, sea and air.</p></div><div class="customer-journey-media"><video data-journey controls playsinline preload="metadata" width="1280" height="720" poster="/images/cargotrace-journey-poster.webp" aria-label="Multimodal cargo journey"><source src="/videos/cargo-journey-hd-audio.mp4" type="video/mp4">Your browser does not support video playback.</video></div></section>' +

        '</div>' +

        // 5 Executive Minimalist KPI Cards
        '<div class="dashboard-kpis">' +
            '<button type="button" class="kpi-card" data-kpi="all">' +
                '<div class="kpi-label">Total shipments</div>' +
                '<div class="kpi-value">' + money(totalShipments) + '</div>' +
                '<div class="kpi-context">Every journey stage</div>' +
            '</button>' +
            '<button type="button" class="kpi-card highlight-transit" data-kpi="in_transit">' +
                '<div class="kpi-label">In transit</div>' +
                '<div class="kpi-value">' + money(inTransitCount) + '</div>' +
                '<div class="kpi-context">Shipments moving toward destination</div>' +
            '</button>' +
            '<button type="button" class="kpi-card highlight-ontime" data-kpi="delivered">' +
                '<div class="kpi-label">Delivered</div>' +
                '<div class="kpi-value">' + money(deliveredCount) + '</div>' +
                '<div class="kpi-context">' + 'Completed shipments</div>' +
            '</button>' +
            '<button type="button" class="kpi-card highlight-val" data-kpi="value">' +
                '<div class="kpi-label">Declared cargo value</div>' +
                '<div class="kpi-value">' + formatRupiah(totalValuation) + '</div>' +
                '<div class="kpi-context">Based on recorded cargo values</div>' +
            '</button>' +
            '<button type="button" class="kpi-card ' + (delayedCount > 0 ? 'highlight-alert' : '') + '" data-kpi="delayed">' +
                '<div class="kpi-label">Delayed ETA</div>' +
                '<div class="kpi-value">' + money(delayedCount) + '</div>' +
                '<div class="kpi-context">' + openExceptionsCount + ' active exceptions</div>' +
            '</button>' +
        '</div>' +

        renderPriorityDesk(ops.exceptions || [], userRole) +
        '<div class="analytics-grid">' +
            '<section class="chart-panel"><div class="chart-panel-head"><h2>Shipment status</h2></div><div class="chart-container"><canvas id="chart-status" aria-label="Shipment count by status" role="img"></canvas></div></section>' +
            '<section class="chart-panel"><div class="chart-panel-head"><h2>Transport modes</h2></div><div class="chart-container"><canvas id="chart-modes" aria-label="Shipment count by transport mode" role="img"></canvas></div></section>' +
        '</div>' +
        '<details class="advanced-analytics"><summary>Advanced analytics</summary><div class="analytics-grid">' +
            '<section class="chart-panel"><div class="chart-panel-head"><h2>Carrier on-time performance</h2></div><div class="chart-container"><canvas id="chart-carriers"></canvas></div></section>' +
            '<section class="chart-panel"><div class="chart-panel-head"><h2>Delay severity</h2></div><div class="chart-container"><canvas id="chart-delays"></canvas></div></section>' +
        '</div></details>' +

        // Bottom Overview: Key Commodities & Recent Exceptions
        '<div class="dashboard-bottom">' +
            '<div class="summary-card">' +
                '<div class="summary-card-head">' +
                    '<h2>Cargo overview</h2>' +
                    '<button class="button small-button subtle" data-view="shipments">View cargo</button>' +
                '</div>' +
                '<div class="commodities-list">' +
                    renderCargoSummary(shipments) +
                '</div>' +
            '</div>' +

            '<div class="summary-card">' +
                '<div class="summary-card-head">' +
                    '<h2>Journey activity</h2>' +
                    '<button class="button small-button subtle" data-view="notifications">View notifications</button>' +
                '</div>' +
                '<div class="exceptions-mini-list">' +
                    renderStaffActivity(shipments) +
                '</div>' +
            '</div>' +
        '</div>' +
    '</div>';

    // Render Clean Chart.js Visualizations for Light Mode
    const drawAnalytics = () => renderDashboardCharts(ops.status_counts || {}, { air: airCount, sea: seaCount, land: landCount }, ops.carriers || [], ops.exceptions || []);
    drawAnalytics();
    content.querySelector('.advanced-analytics')?.addEventListener('toggle', event => {
        if (event.currentTarget.open) { destroyActiveCharts(); drawAnalytics(); }
    });
};

function renderDashboardCharts(statusCounts, modes, carriers, exceptions) {
    if (typeof Chart === 'undefined') {
        renderFallbackCharts(statusCounts, modes, carriers);
        return;
    }

    Chart.defaults.color = '#41636a';
    Chart.defaults.font.family = "'Source Sans 3', system-ui, -apple-system, sans-serif";
    Chart.defaults.font.size = 12;

    // 1. Status comparison
    const ctxStatus = document.getElementById('chart-status');
    if (ctxStatus) {
        const statusKeys = Object.keys(opsStatusNames);
        const dataValues = statusKeys.map(k => Number(statusCounts[k] || 0));
        activeCharts.status = new Chart(ctxStatus, {
            type: 'bar',
            data: {
                labels: statusKeys.map(k => opsStatusNames[k]),
                datasets: [{
                    data: dataValues,
                    backgroundColor: Object.values(opsColors),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf3f2' } }, y: { grid: { display: false } } },
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 2. Transport mode comparison
    const classifiedModes = modes.air + modes.sea + modes.land;
    const unclassifiedModes = Math.max(0, Object.values(statusCounts).reduce((sum, count) => sum + Number(count || 0), 0) - classifiedModes);
    const ctxModes = document.getElementById('chart-modes');
    if (ctxModes) {
        activeCharts.modes = new Chart(ctxModes, {
            type: 'bar',
            data: {
                labels: ['Air (' + modes.air + ')', 'Sea (' + modes.sea + ')', 'Road (' + modes.land + ')', ...(unclassifiedModes ? ['Not recorded (' + unclassifiedModes + ')'] : [])],
                datasets: [{
                    data: [modes.air, modes.sea, modes.land, ...(unclassifiedModes ? [unclassifiedModes] : [])],
                    backgroundColor: [modeColors.AIR, modeColors.SEA, modeColors.LAND, '#8DB6BC'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf3f2' } }, y: { grid: { display: false } } },
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 3. Carrier Chart (Horizontal Bar)
    const ctxCarriers = document.getElementById('chart-carriers');
    if (ctxCarriers && ctxCarriers.closest('details')?.open) {
        const topCarriers = carriers.slice(0, 4);
        activeCharts.carriers = new Chart(ctxCarriers, {
            type: 'bar',
            data: {
                labels: topCarriers.map(c => displayText(c.name || 'Fleet').replace('CargoTrace Global ', '').replace('CargoTrace ', '')),
                datasets: [
                    {
                        label: 'On time',
                        data: topCarriers.map(c => Number(c.on_time || 0)),
                        backgroundColor: '#0E8991',
                        borderRadius: 4
                    },
                    {
                        label: 'Total shipments',
                        data: topCarriers.map(c => Number(c.total || 0)),
                        backgroundColor: '#d3e0e0',
                        borderColor: '#b9ced0',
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
                    x: { grid: { color: '#f1f5f9' }, ticks: { color: '#4f7075' } },
                    y: { grid: { display: false }, ticks: { color: '#36565e' } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, color: '#41636a' } }
                }
            }
        });
    }

    // 4. Delay Severity & Weather Chart (Bar)
    const ctxDelays = document.getElementById('chart-delays');
    if (ctxDelays && ctxDelays.closest('details')?.open) {
        let low = 0, med = 0, high = 0;
        exceptions.forEach(ex => {
            if (ex.severity === 'LOW') low++;
            else if (ex.severity === 'MEDIUM') med++;
            else if (ex.severity === 'HIGH') high++;
        });

        activeCharts.delays = new Chart(ctxDelays, {
            type: 'bar',
            data: {
                labels: ['Low', 'Medium', 'High'],
                datasets: [{
                    label: 'Active exceptions',
                    data: [low, med, high],
                    backgroundColor: ['#0E8991', '#b56943', '#e11d48'],
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#41636a' } },
                    y: { grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, color: '#4f7075' } }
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
    return '<div class="detail-map-frame" id="detail-leaflet-map" style="height:320px;width:100%;border-radius:8px;overflow:hidden;border:1px solid var(--line);margin:12px 0;background:#f3f7f6"></div>' +
        '<div class="map-legend"><span style="color:#0E8991">━ Route ' + e(({AIR:'air',SEA:'sea',LAND:'road'})[data.transport_mode] || 'shipments') + '</span><span style="color:#f97316">● Tracking points (' + (data.points || []).length + ')</span><span style="color:#15803d">● Destination</span></div><p id="detail-route-note" class="muted route-note">Loading route points and recorded positions…</p>';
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

    const tile = tileProviders[currentTileKey] || tileProviders.terrain;
    L.tileLayer(tile.url, { attribution: tile.attribution, className:'cargo-map-tiles' }).addTo(detailMapInstance);

    const planned = (data.planned_route_points || []).map(point => [Number(point[0]), Number(point[1])])
        .filter(point => Number.isFinite(point[0]) && Number.isFinite(point[1]));
    const observed = pts;
    let plannedRoute = [];
    if (data.transport_mode === 'AIR') {
        const airWaypoints = [from, ...(planned.length ? planned : []), to];
        plannedRoute = airWaypoints.slice(1).flatMap((point, index) => {
            const segment = greatCircleCoordinates(airWaypoints[index], point, 16).map(([lon, lat]) => [lat, lon]);
            return index ? segment.slice(1) : segment;
        });
    } else if (planned.length) {
        plannedRoute = [from, ...planned, to];
    }
    if (plannedRoute.length > 1) L.polyline(plannedRoute, {
        color: '#0E8991', weight: 4, opacity: .88,
        dashArray: data.is_demo ? '8 6' : null
    }).addTo(detailMapInstance);
    if (observed.length > 1) L.polyline(observed, {
        color: '#f97316', weight: 3, opacity: .9
    }).addTo(detailMapInstance);

    // Origin marker (Blue)
    L.circleMarker(from, {
        radius: 7,
        color: '#0E8991',
        fillColor: '#0E8991',
        fillOpacity: 1
    }).bindPopup('<strong>Titik Origin:</strong><br>' + e(data.origin.name) + (data.origin.city ? '<br><small>' + e(data.origin.city) + '</small>' : '')).addTo(detailMapInstance);

    // Destination marker (Green)
    L.circleMarker(to, {
        radius: 7,
        color: '#0E8991',
        fillColor: '#0E8991',
        fillOpacity: 1
    }).bindPopup('<strong>Titik Destination:</strong><br>' + e(data.destination.name) + (data.destination.city ? '<br><small>' + e(data.destination.city) + '</small>' : '')).addTo(detailMapInstance);

    // Checkpoint markers
    pts.forEach((pt, idx) => {
        const event = data.points[idx];
        const isLatest = idx === pts.length - 1;
        L.circleMarker(pt, {
            radius: isLatest ? 9 : 5,
            weight: isLatest ? 3 : 1,
            color: isLatest ? '#0c313a' : '#b56943',
            fillColor: isLatest ? '#eaa27c' : '#b56943',
            fillOpacity: 0.95
        }).bindPopup('<strong>' + (isLatest ? 'Latest recorded position' : 'Journey point ' + (idx + 1)) + '</strong><br>' + e(event.location_name || statusLabels[event.event_type] || event.event_type || 'Recorded coordinates') + '<br><small>' + e(date(event.occurred_at)) + '</small>').addTo(detailMapInstance);
    });

    try {
        detailMapInstance.fitBounds(L.latLngBounds([from, to, ...plannedRoute, ...observed]), { padding: [30, 30] });
    } catch (_) {}
    const note = document.getElementById('detail-route-note');
    if (note) {
        const mode = data.transport_mode || 'UNKNOWN';
        const labels = { AIR: 'Reference great-circle air route', SEA: planned.length === 2 ? 'Approximate sea route' : planned.length ? 'Planned shipping corridor' : 'No sea corridor recorded; showing tracking points only', LAND: planned.length === 2 ? 'Approximate road route' : planned.length ? 'Planned road waypoints' : 'No road geometry recorded; showing tracking points only' };
        note.textContent = (data.is_demo ? 'Planned route · ' : '') + (labels[mode] || 'Recorded journey positions; transport mode not recorded') + (observed.length ? ' · ' + observed.length + ' recorded positions. Latest: ' + (data.points.at(-1)?.location_name || 'latest coordinates') + ' (' + date(data.points.at(-1)?.occurred_at) + ')' : ' · No recorded journey positions.');
    }
}

function greatCircleCoordinates(from, to, count = 48) {
    const rad = Math.PI / 180, deg = 180 / Math.PI;
    const vector = ([lat, lon]) => { const p = lat * rad, l = lon * rad; return [Math.cos(p) * Math.cos(l), Math.cos(p) * Math.sin(l), Math.sin(p)]; };
    const a = vector(from), b = vector(to), dot = Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2]));
    const omega = Math.acos(dot), sinOmega = Math.sin(omega), output = [];
    for (let i = 0; i <= count; i++) {
        const t = i / count;
        const left = sinOmega < 1e-8 ? 1 - t : Math.sin((1 - t) * omega) / sinOmega;
        const right = sinOmega < 1e-8 ? t : Math.sin(t * omega) / sinOmega;
        const x = left * a[0] + right * b[0], y = left * a[1] + right * b[1], z = left * a[2] + right * b[2];
        output.push([Math.atan2(y, x) * deg, Math.atan2(z, Math.hypot(x, y)) * deg]);
    }
    return output;
}

// ==========================================
// 2. PETA GLOBAL LIVE (CLEAN MAP TOOLBAR & VIEW)
// ==========================================
operationsMapView = async function () {
    destroyActiveCharts();
    const operations = await api('/workspace/operations');
    const ops = operations.data;
    const shipments = ops.shipments || [];
    latestMapShipments = shipments;
    const demoCount = shipments.filter(item => item.is_demo).length;

    const airCount = shipments.filter(s => s.transport_mode === 'AIR').length;
    const seaCount = shipments.filter(s => s.transport_mode === 'SEA').length;
    const landCount = shipments.filter(s => s.transport_mode === 'LAND').length;

    content.innerHTML = '<div class="map-view-layout">' +
        // Map View Top Header
        '<div class="map-view-header">' +
            '<div>' +
                '<h1>' + (role === 'CUSTOMER' ? 'Your tracking map' : 'Global tracking map') + '</h1>' +
                '<p>' + (role === 'CUSTOMER' ? 'Explore shipment status and the latest recorded positions.' : 'Explore recorded positions and planned routes worldwide.') + '</p>' +
            '</div>' +
            '<div class="map-view-actions">' +
                '<span class="stat-pill"><i class="mode-dot air"></i> Air: ' + airCount + '</span>' +
                '<span class="stat-pill"><i class="mode-dot sea"></i> Sea: ' + seaCount + '</span>' +
                '<span class="stat-pill"><i class="mode-dot land"></i> Road: ' + landCount + '</span>' +
                '<button class="button small-button subtle" data-view="dashboard">' + (role === 'CUSTOMER' ? 'Back to overview' : 'Back to overview') + '</button>' +
            '</div>' +
        '</div>' +

        // Clean Minimalist Map Toolbar (Placed above the map, outside)
        '<div class="map-toolbar" role="toolbar" aria-label="Map controls">' +
            '<div class="map-toolbar-row primary-controls">' +
                // Mode Filters (Clean, No Emojis)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Mode:</span>' +
                    '<div class="button-group mode-group" role="group">' +
                        '<button type="button" class="tool-btn mode-filter active" data-mode="ALL">All (' + shipments.length + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="AIR"><span class="mode-dot air"></span>Air (' + airCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="SEA"><span class="mode-dot sea"></span>Sea (' + seaCount + ')</button>' +
                        '<button type="button" class="tool-btn mode-filter" data-mode="LAND"><span class="mode-dot land"></span>Road (' + landCount + ')</button>' +
                    '</div>' +
                '</div>' +

                // Regional Focus Presets (Fixed: uses data-region, not data-view!)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Region:</span>' +
                    '<div class="button-group region-group">' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="asia">Asia Pacific</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="europe">Europe & Africa</button>' +
                        '<button type="button" class="tool-btn quick-view-btn" data-region="americas">Americas</button><button type="button" class="tool-btn quick-view-btn" data-region="global">Worldwide</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +

            '<div class="map-toolbar-row secondary-controls">' +
                // Free Tile Switchers (No API key needed)
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Map:</span>' +
                    '<div class="button-group tile-group">' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'terrain' ? 'active' : '') + '" data-tile="terrain">Terrain</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_standard' ? 'active' : '') + '" data-tile="osm_standard">OpenStreetMap</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'osm_hot' ? 'active' : '') + '" data-tile="osm_hot">OSM Light</button>' +
                        '<button type="button" class="tool-btn tile-btn ' + (currentTileKey === 'esri_gray' ? 'active' : '') + '" data-tile="esri_gray">Gray canvas</button>' +
                    '</div>' +
                '</div>' +

                // Facility Toggles
                '<div class="toolbar-group">' +
                    '<span class="toolbar-label">Facilities:</span>' +
                    '<div class="button-group facility-group">' +
                        '<button type="button" class="tool-btn layer-toggle active" data-layer="shipments">Shipment positions</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="ports">Ports</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="airports">Airports</button>' +
                        '<button type="button" class="tool-btn layer-toggle" data-layer="land">Cargo hubs</button>' +
                    '</div>' +
                '</div>' +

                // Live Search Input Field
                '<div class="toolbar-group search-group">' +
                    '<div class="map-search-wrap">' +
                        '<input type="text" id="map-search-input" class="map-search-field" placeholder="Search shipments or locations..." role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="map-location-suggestions">' +
                        '<button type="button" id="map-search-clear" class="map-search-clear" title="Clear search">×</button>' +
                        '<div id="map-location-suggestions" class="map-location-suggestions" role="listbox" hidden></div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>' +

        // Clean Map Card (100% unobstructed, zero floating cards inside)
        '<div class="ops-map-card">' +
            '<div class="ops-map" id="operations-map" aria-label="CargoTrace global operations map"></div>' +
            '<div class="map-source" id="map-source">OpenStreetMap · Markers show recorded positions or origin fallback. Dashed lines indicate planned routes.</div>' +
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
    return Array.isArray(point) && point.length === 2 && point[0] != null && point[1] != null && Number.isFinite(Number(point[0])) && Number.isFinite(Number(point[1]));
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
    const mode = shipment.transport_mode || 'UNKNOWN';
    const modeName = modeNames[mode] || 'Mode not recorded';
    const isDelayed = Boolean(shipment.is_delayed);
    const delayHours = shipment.delay_hours || 0;
    const valuation = shipment.total_declared_value != null ? formatRupiah(shipment.total_declared_value) : 'IDR —';
    const vehicle = shipment.vehicle_name || ({AIR:'Cargo aircraft',SEA:'Container ship',LAND:'Cargo truck'}[mode] || 'Cargo vehicle');
    const cargoTitle = shipment.cargo_type || shipment.commodity || 'Recorded cargo';
    const weightText = shipment.weight ? Number(shipment.weight).toLocaleString('en-GB') + ' kg' : '—';
    const isDemo = Boolean(shipment.is_demo);
    const etaText = date(shipment.eta_at || shipment.expected_arrival_at);

    // Status label and alert logic
    let statusClass = 'ontime';
    let statusText = 'On time';
    let statusNote = '';

    if (shipment.active_exception) {
        statusClass = 'failed';
        const excType = shipment.active_exception.type;
        if (excType === 'CUSTOMS_HOLD') statusText = 'Customs hold';
        else if (excType === 'DAMAGED') statusText = 'Cargo damage';
        else if (excType === 'PORT_CONGESTION') statusText = 'Port congestion';
        else if (excType === 'WEATHER_DELAY') statusText = 'Weather delay';
        else if (excType === 'MISROUTED') statusText = 'Route deviation';
        else statusText = 'Active exception';
        statusNote = shipment.active_exception.description || 'The operational issue is under investigation.';
    } else if (isDelayed) {
        statusClass = 'delay';
        statusText = delayHours > 0 ? 'Delayed (+' + delayHours + ' hours)' : 'Delayed ETA';
        statusNote = 'The current ETA exceeds the planned arrival.';
    }

    return '<div class="shipment-popup compact">' +
        // Header Row: Vehicle Name & Status Pill
        '<div class="popup-top">' +
            '<div class="popup-title-area">' +
                '<strong>' + e(vehicle) + '</strong>' +
                '<span class="popup-code">' + e(shipment.number) + ' · <span>' + e(modeName) + '</span></span>' +
            '</div>' +
            '<span class="popup-pill ' + statusClass + '">' + e(statusText) + '</span>' +
        '</div>' +

        // Route Line
        '<div class="popup-route-compact">' +
            '<span class="origin"><small>Origin</small>' + e(shipment.origin || 'Not recorded') + '</span>' +
            '<span class="dest"><small>Destination</small>' + e(shipment.destination || 'Not recorded') + '</span>' +
        '</div>' +

        // 4-cell Clean Stats Grid
        '<div class="popup-grid-compact">' +
            '<div class="grid-cell">' +
                '<span class="label">Cargo</span>' +
                '<span class="value">' + e(cargoTitle) + ' (' + e(weightText) + ')</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Declared value</span>' +
                '<span class="value val-gold">' + e(valuation) + '</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Recorded position</span>' +
                '<span class="value">' + e(shipment.position_location || (shipment.position_source === 'tracking_event' ? 'Latest event coordinates' : 'Origin fallback')) + (shipment.position_at ? ' · ' + e(date(shipment.position_at)) : '') + '</span>' +
            '</div>' +
            '<div class="grid-cell">' +
                '<span class="label">Estimated arrival</span>' +
                '<span class="value">' + e(etaText) + '</span>' +
            '</div>' +
        '</div>' +

        // Compact Alert / Delay Notice Bar (Only if there is an alert or delay)
        (statusNote ? '<div class="popup-notice-bar ' + statusClass + '">' + e(statusNote) + '</div>' : '') +

        // Open Detail Action
        '<div class="popup-foot-compact">' +
            '<button type="button" class="btn-popup-inspect" data-open="' + shipment.id + '">View shipment details</button>' +
        '</div>' +
    '</div>';
}

function initializeOperationsMap(shipments) {
    activeModeFilter = 'ALL';
    activeSearchQuery = '';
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
        mapElement.innerHTML = alertBox('Map unavailable', 'Check your connection to load the map.');
        return;
    }

    operationsMap = L.map('operations-map', {
        worldCopyJump: true,
        zoomControl: false,
        attributionControl: true
    }).setView([12, 105], 4);

    L.control.zoom({ position: 'bottomleft' }).addTo(operationsMap);
    setTileLayer(currentTileKey);

    facilityLayer = L.layerGroup().addTo(operationsMap);
    const shipmentLayer = L.layerGroup().addTo(operationsMap);
    const locationSearchLayer = L.layerGroup().addTo(operationsMap);
    const routesDrawn = new Set();
    const selectedRoute = L.layerGroup().addTo(operationsMap);
    const selectionMap = operationsMap;
    const clearSelection = () => selectedRoute.clearLayers();
    const showSelectedRoute = event => {
        if (operationsMap !== selectionMap || !content.contains(mapElement)) return;
        selectedRoute.clearLayers();
        const data = event.detail.map;
        const from = [Number(data.origin.latitude),Number(data.origin.longitude)];
        const to = [Number(data.destination.latitude),Number(data.destination.longitude)];
        const planned = (data.planned_route_points||[]).filter(validPoint);
        const observed = (data.points||[]).map(point=>[Number(point.latitude),Number(point.longitude)]).filter(validPoint);
        let route = planned.length ? [from,...planned,to] : observed;
        if (data.transport_mode==='AIR' && planned.length) route=route.slice(1).flatMap((point,index)=>greatCircleCoordinates(route[index],point,24).map(([lon,lat])=>[lat,lon]));
        if(route.length>1)L.polyline(route,{color:'#0e8991',weight:4,opacity:.95,interactive:false}).addTo(selectedRoute);
        for(const [point,color] of [[from,'#245d77'],[to,'#9a623d']])L.circleMarker(point,{radius:6,color:'#fff',weight:2,fillColor:color,fillOpacity:1}).addTo(selectedRoute);
        if(!mapElement.hidden)selectionMap.fitBounds(L.latLngBounds([...route,from,to]),{paddingTopLeft:[30,30],paddingBottomRight:window.innerWidth>760?[410,45]:[30,45],maxZoom:9,animate:!window.matchMedia('(prefers-reduced-motion: reduce)').matches});
    };
    document.addEventListener('cargotrace:route-selected',showSelectedRoute);
    document.addEventListener('cargotrace:selection-cleared',clearSelection);
    selectionMap.on('remove',()=>{
        document.removeEventListener('cargotrace:route-selected',showSelectedRoute);
        document.removeEventListener('cargotrace:selection-cleared',clearSelection);
    });
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Map popup events to freeze marker while user inspects popup
    operationsMap.on('popupclose', () => {
        activeInspectedShipmentId = null;
    });

    function drawShipments(shipments) {
        for (const shipment of shipments) {
            const mode = shipment.transport_mode || 'LAND';
            const points = shipment.planned_route_points ?? shipment.demo_route_points;
            const route = Array.isArray(points)
                ? points.filter(validPoint).map(point => [Number(point[0]), Number(point[1])])
                : [];
            const hasRoute = modeNames[shipment.transport_mode] && route.length >= 2;
            const journey = hasRoute ? CargoMotion.plan(route, mode) : null;

            if (!hasRoute && (shipment.latitude === null || shipment.longitude === null || !Number.isFinite(Number(shipment.latitude)) || !Number.isFinite(Number(shipment.longitude)))) {
                continue;
            }

            const initialPos = { latLng: shipment.status === 'DELIVERED' && hasRoute ? route.at(-1) : validPoint([shipment.latitude, shipment.longitude]) ? [Number(shipment.latitude), Number(shipment.longitude)] : route[0], heading: 0 };

            const marker = L.marker(initialPos.latLng, {
                icon: modeNames[shipment.transport_mode] ? vehiclePin(shipment.transport_mode) : normalPin(shipment.is_delayed),
                title: displayText(shipment.number) + ' · ' + (shipment.vehicle_name || modeNames[shipment.transport_mode] || 'Mode not recorded')
            });

            marker.on('popupopen', () => {
                activeInspectedShipmentId = shipment.id;
            });
            marker.on('mouseover', () => {
                if (!activeInspectedShipmentId) activeInspectedShipmentId = shipment.id;
            });
            marker.on('mouseout', () => {
                if (!document.querySelector('.cargo-inspector') && activeInspectedShipmentId === shipment.id) activeInspectedShipmentId = null;
            });

            marker.on('click', () => {
                if (typeof window.openCargoInspector === 'function') window.openCargoInspector(entry.shipment, marker.getElement());
            });
            marker.addTo(shipmentLayer);

            const entry = {
                marker,
                mode: mode || 'OTHER',
                shipment,
                searchString: (displayText(shipment.number || '') + ' ' + (shipment.number || '') + ' ' + (shipment.vehicle_name || '') + ' ' + (shipment.cargo_type || '') + ' ' + (shipment.commodity || '') + ' ' + (shipment.origin || '') + ' ' + (shipment.origin_city || '') + ' ' + (shipment.origin_country || '') + ' ' + (shipment.destination || '') + ' ' + (shipment.destination_city || '') + ' ' + (shipment.destination_country || '')).toLowerCase()
            };
            allShipmentEntries.push(entry);

            if (hasRoute) {
                const routeKey = JSON.stringify(route);
                if (!routesDrawn.has(routeKey)) {
                    const samples = Array.from({length:161}, (_, index) => CargoMotion.sample(journey, index / 160));
                    for (let index=1;index<samples.length;index++) samples[index][1] += 360 * Math.round((samples[index-1][1]-samples[index][1])/360);
                    const line = L.polyline(samples, {
                        color: modeColors[mode] || '#0E8991',
                        weight: mode === 'SEA' ? 2.5 : 2,
                        opacity: 0.22,
                        dashArray: mode === 'AIR' ? '6 6' : mode === 'SEA' ? '8 5' : '4 4',
                        interactive: false
                    }).addTo(shipmentLayer);
                    allShipmentEntries.push({ marker: line, mode, isRouteLine: true });
                    routesDrawn.add(routeKey);
                }

                if (shipment.status === 'IN_TRANSIT') {
                    let nearest = 0, bestDistance = Infinity;
                    for (let index = 0; index <= 80; index++) {
                        const point = CargoMotion.position(journey, index / 80);
                        const distance = L.latLng(point.latLng).distanceTo(L.latLng(initialPos.latLng));
                        if (distance < bestDistance) { bestDistance = distance; nearest = index / 80; }
                    }
                    entry.motion = {route, progress:nearest, journey};
                    allMovingEntries.push(entry);
                }
            }
        }

        if (allMovingEntries.length) {
            const source = document.getElementById('map-source');
            if (source) source.textContent = 'Estimated vehicle positions';
        }
    }
    drawShipments(shipments);
    const mapInstance = operationsMap;
    let previousFrame = performance.now();
    const animateVehicles = now => {
        if (operationsMap !== mapInstance || !content.contains(mapElement) || state.view !== 'map' || state.shipment) { demoAnimation = null; return; }
        demoAnimation = requestAnimationFrame(animateVehicles);
        const elapsed = Math.min(now - previousFrame, 100);
        if (now - previousFrame < 40) return;
        previousFrame = now;
        if (document.hidden || reducedMotion.matches || mapMotionPaused || facilityType || mapElement.hidden) return;
        for (const entry of allMovingEntries) {
            if (entry.shipment.status !== 'IN_TRANSIT' || activeInspectedShipmentId === entry.shipment.id || !mapInstance.hasLayer(entry.marker)) continue;
            entry.motion.progress = CargoMotion.estimate(entry.shipment, entry.motion.journey) ?? CargoMotion.advance(entry.motion.progress, elapsed, entry.motion.journey);
            const point = CargoMotion.position(entry.motion.journey, entry.motion.progress);
            point.latLng[1] += 360 * Math.round((entry.motion.route[0][1]-point.latLng[1])/360);
            entry.marker.setLatLng(point.latLng);
            const icon = entry.marker.getElement()?.querySelector('.vehicle-pin');
            if (icon && entry.mode === 'AIR') icon.style.transform = 'rotate(' + point.heading + 'deg)';
        }
    };
    if (allMovingEntries.length) demoAnimation = requestAnimationFrame(animateVehicles);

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
        document.dispatchEvent(new CustomEvent('cargotrace:map-filtered',{detail:{mode:activeModeFilter,query:activeSearchQuery}}));
    };

    // Mode Filter Click Event
    let renderedRecords = JSON.stringify(shipments);
    const refreshMarkers = event => {
        const records = event.detail.shipments;
        const signature = JSON.stringify(records);
        if (signature === renderedRecords) return;
        renderedRecords = signature;
        latestMapShipments = records;
        shipmentLayer.clearLayers();
        routesDrawn.clear();
        allShipmentEntries = [];
        allMovingEntries = [];
        drawShipments(records);
        filterShipmentsOnMap();
        if (!demoAnimation && allMovingEntries.length) demoAnimation = requestAnimationFrame(animateVehicles);
    };
    document.addEventListener('cargotrace:positions-updated', refreshMarkers);
    selectionMap.on('remove', () => document.removeEventListener('cargotrace:positions-updated', refreshMarkers));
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
    const suggestionBox = document.getElementById('map-location-suggestions');
    let locationSearchTimer = null;
    let locationSearchSequence = 0;
    const closeSuggestions = () => { if (suggestionBox) { suggestionBox.hidden = true; suggestionBox.innerHTML = ''; } if (searchInput) searchInput.setAttribute('aria-expanded', 'false'); };
    const focusLocation = (location) => {
        const lat = Number(location.latitude), lng = Number(location.longitude);
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
        closeSuggestions();
        activeSearchQuery = '';
        if (searchInput) searchInput.value = location.name || location.city || '';
        filterShipmentsOnMap();
        locationSearchLayer.clearLayers();
        const pin = L.circleMarker([lat, lng], { radius: 7, color: '#0C313A', fillColor: '#38bdf8', fillOpacity: .9 }).addTo(locationSearchLayer);
        pin.bindPopup('<strong>' + e(location.name || 'Locations') + '</strong>' + (location.city ? '<br>' + e(location.city) : '') + (location.country ? '<br>' + e(location.country) : '')).openPopup();
        operationsMap.flyTo([lat, lng], Math.max(8, operationsMap.getZoom()), { duration: .7 });
        document.dispatchEvent(new CustomEvent('cargotrace:location-focused',{detail:{latitude:lat,longitude:lng}}));
    };
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            activeSearchQuery = searchInput.value;
            filterShipmentsOnMap();
            clearTimeout(locationSearchTimer);
            const query = searchInput.value.trim();
            if (query.length < 2) return closeSuggestions();
            locationSearchTimer = setTimeout(async () => {
                const sequence = ++locationSearchSequence;
                try {
                    const result = await api('/locations?search=' + encodeURIComponent(query) + '&per_page=8');
                    if (sequence !== locationSearchSequence || searchInput.value.trim() !== query) return;
                    const matches = (result.data || []).filter(item => item.latitude != null && item.longitude != null);
                    suggestionBox.innerHTML = matches.length ? matches.map(item => '<button type="button" role="option" class="map-location-option" data-location="' + e(item.id) + '"><strong>' + e(item.name) + '</strong><small>' + e([item.city, item.country].filter(Boolean).join(', ')) + '</small></button>').join('') : '<div class="map-location-empty">No saved locations match.</div>';
                    suggestionBox.hidden = false;
                    searchInput.setAttribute('aria-expanded', 'true');
                    suggestionBox.querySelectorAll('[data-location]').forEach(button => button.addEventListener('click', () => {
                        const selected = matches.find(item => String(item.id) === button.dataset.location);
                        if (selected) focusLocation(selected);
                    }));
                } catch (_) { closeSuggestions(); }
            }, 220);
        });
        searchInput.addEventListener('keydown', event => { if (event.key === 'Escape') closeSuggestions(); });
    }
    if (searchClear) {
        searchClear.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            if (searchInput) searchInput.value = '';
            activeSearchQuery = '';
            closeSuggestions();
            filterShipmentsOnMap();
        });
    }

    // Quick View Focus Buttons (Asia Pacific, Sumatra Utara, Global)
    document.querySelectorAll('.quick-view-btn').forEach(btn => {
        btn.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            const region = btn.dataset.region;
            document.querySelectorAll('.quick-view-btn').forEach(b => b.classList.toggle('active', b === btn));
            if (region === 'asia') {
                operationsMap.setView([15, 110], 3);
            } else if (region === 'europe') {
                operationsMap.setView([20, 15], 3);
            } else if (region === 'americas') {
                operationsMap.setView([10, -85], 3);
            } else if (region === 'global') {
                operationsMap.setView([20, 0], 2);
            }
            document.dispatchEvent(new CustomEvent('cargotrace:region-focused',{detail:{region}}));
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
                if (el) el.textContent = '© OpenStreetMap contributors · Markers show recorded positions or origin fallback.';
            }
        });
    });

    operationsMap.on('moveend', () => {
        if (facilityType) loadFacilities();
    });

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
        className: 'cargo-map-tiles',
        subdomains: key === 'esri_gray' ? '' : 'abc',
        attribution: config.attribution
    }).addTo(operationsMap);
}

async function loadFacilities() {
    if (!operationsMap || !facilityType) return;
    const source = document.getElementById('map-source');
    if (operationsMap.getZoom() < 8) {
        if (source) source.textContent = 'Zoom to level 8 to load ports, airports and hubs from OpenStreetMap.';
        facilityLayer.clearLayers();
        return;
    }
    const bounds = operationsMap.getBounds();
    if (bounds.getNorth() - bounds.getSouth() > 3 || bounds.getEast() - bounds.getWest() > 4) {
        if (source) source.textContent = 'Zoom in to a smaller area (under 3° × 4°).';
        facilityLayer.clearLayers();
        return;
    }
    const type = facilityType, request = ++facilityRequest;
    if (source) source.textContent = 'Loading facilities: ' + ({ports: 'ports', airports: 'airports', land: 'cargo hubs'}[type]) + ' from OpenStreetMap Overpass…';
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
            .bindPopup('<strong>' + e(item.name || 'Facility') + '</strong><br>' + e(item.id) + '<br>Source: OpenStreetMap')
            .addTo(facilityLayer);
        }
        if (source) source.textContent = result.data.length + ' facilities identified · OpenStreetMap / Overpass.';
    } catch (error) {
        if (request === facilityRequest && source) source.textContent = 'OpenStreetMap facilities are temporarily unavailable: ' + error.message;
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
    document.querySelectorAll('.cust-tab-btn').forEach(b => { b.classList.toggle('active', b === tabBtn); b.setAttribute('aria-pressed', String(b === tabBtn)); });
    const container = document.getElementById('cust-shipments-list');
    if (!container || !window.currentCustomerShipments) return;
    let filtered = window.currentCustomerShipments;
    if (filter === 'IN_TRANSIT') filtered = filtered.filter(s => s.status === 'IN_TRANSIT');
    else if (filter === 'DELIVERED') filtered = filtered.filter(s => s.status === 'DELIVERED');
    else if (filter === 'DELAYED') filtered = filtered.filter(s => s.is_delayed || (s.delay && s.delay.is_delayed));
    container.innerHTML = renderCustomerShipmentList(filtered);
});
