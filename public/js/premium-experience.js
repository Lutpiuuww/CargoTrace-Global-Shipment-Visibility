function cargoLoadingMarkup(screen) {
    const map=screen.view==='map'&&!screen.shipment;
    const dashboard=screen.view==='dashboard'&&!screen.shipment;
    const label=screen.shipment?'Loading shipment details':map?'Loading global map':dashboard?'Loading your overview':'Loading records';
    return '<section class="page-skeleton" role="status" aria-label="'+label+'"><span class="sr-only">'+label+'…</span><div class="skeleton skeleton-heading" aria-hidden="true"></div>'+(map?'<div class="skeleton skeleton-map" aria-hidden="true"></div>':dashboard?'<div class="skeleton skeleton-hero" aria-hidden="true"></div><div class="skeleton-metrics" aria-hidden="true">'+Array(4).fill('<div class="skeleton"></div>').join('')+'</div>':'<div class="skeleton-table" aria-hidden="true">'+Array(6).fill('<div class="skeleton"></div>').join('')+'</div>')+'</section>';
}

function cargoEmptyMarkup(screen) {
    const filtered=screen.view==='shipments'&&Object.keys(screen.filters||{}).length>0;
    const title=filtered?'No shipments match these filters':screen.view==='shipments'?'No shipments yet':screen.view==='exceptions'?'No exceptions in this view':'No records in this view';
    const note=filtered?'Clear the current filters to see your accessible shipments.':screen.view==='shipments'?(staff?'Create a shipment to start its journey.':'Your shipments will appear here when the logistics team registers them.'):'Records will appear here when relevant activity is recorded.';
    return '<div class="purposeful-empty"><span class="empty-line" aria-hidden="true"></span><h3>'+title+'</h3><p>'+note+'</p>'+(filtered?'<button type="button" class="button" data-reset-filters>Clear filters</button>':screen.view==='shipments'&&staff?'<button type="button" class="button primary" data-action="shipment-new">Create shipment</button>':'')+'</div>';
}

/* Selection, context and feedback share the existing CargoTrace identity. */
(() => {
    'use strict';
    let insightChart = null, insightRequest = 0, period = 30, renderSequence = 0;
    let inspector = null, inspectorOpener = null, inspectorSequence = 0;
    const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    new MutationObserver(() => {if(state.shipment)addReportLink(state.shipment);}).observe(content,{childList:true});

    const renderBeforePremium = render;
    render = async function () {
        const sequence = ++renderSequence;
        const scroll = window.scrollY;
        if (inspector) closeInspector(false);
        insightRequest++;
        insightChart?.destroy(); insightChart = null;
        await renderBeforePremium();
        if (sequence !== renderSequence) return;
        if (content.getAttribute('aria-busy') === 'true') return;
        if (!reduced() && content.animate) content.animate([{opacity:.45,transform:'translateY(6px)'},{opacity:1,transform:'translateY(0)'}],{duration:220,easing:'ease-out'});
        if (state.shipment) addReportLink(state.shipment);
        if (state.view === 'dashboard' && !state.shipment) mountInsights();
        if (restoringPremiumHistory) { window.scrollTo(0, history.state?.scrollY ?? scroll); restoringPremiumHistory=false; }
    };
    let restoringPremiumHistory = false;
    window.addEventListener('popstate', () => {restoringPremiumHistory=true;});
    document.addEventListener('click', event => {
        if (!content.contains(event.target) && !event.target.closest('.nav-item')) return;
        if (event.target.closest('button[data-open],button[data-view],button[data-kpi]')) history.replaceState({...history.state,scrollY:window.scrollY},'',location.href);
        const row = event.target.closest('tr');
        if (row && !reduced() && row.animate) row.animate([{backgroundColor:'#dcefed'},{backgroundColor:'transparent'}],{duration:180});
    },true);

    function addReportLink(id) {
        const actions=content.querySelector('.page-head .button-row');
        if (!actions || actions.querySelector('[data-report-link]')) return;
        const link=document.createElement('a'); link.className='button report-download';
        link.href='/shipments/'+encodeURIComponent(id)+'/report.pdf'; link.textContent='Download summary PDF';
        link.dataset.reportLink='true'; actions.append(link);
    }

    function mountInsights() {
        const anchor=content.querySelector('.client-overview, .dashboard-kpis');
        if(!anchor)return;
        const section=document.createElement('section'); section.className='delivery-insights panel';
        section.setAttribute('aria-label','Recorded delivery performance'); anchor.after(section);
        section.addEventListener('click',event=>{
            const choice=event.target.closest('[data-insight-days]');
            if(choice){period=Number(choice.dataset.insightDays);loadInsights(section);}
            if(event.target.closest('[data-insight-retry]'))loadInsights(section);
        });
        loadInsights(section);
    }

    async function loadInsights(section) {
        const sequence=++insightRequest;
        insightChart?.destroy();insightChart=null;
        section.setAttribute('aria-busy','true');
        section.innerHTML='<div class="insight-head"><h2>Recorded delivery performance</h2></div><div class="skeleton skeleton-chart" aria-hidden="true"></div><p class="muted" role="status">Loading recorded deliveries…</p>';
        try {
            const data=(await api('/workspace/insights?days='+period)).data;
            if(sequence!==insightRequest||!section.isConnected)return;
            const current=data.current, previous=data.previous;
            const comparison=data.delta_points===null?'No comparable prior-period rate':(data.delta_points>0?'+':'')+data.delta_points+' percentage points vs previous '+period+' days';
            section.innerHTML='<div class="insight-head"><div><h2>How reliably are shipments arriving?</h2><p class="muted">Last '+period+' calendar days, including today · UTC · Based on recorded delivery events</p></div><div class="insight-period" role="group" aria-label="Delivery performance period">'+[7,30,90].map(days=>'<button type="button" class="button small-button" data-insight-days="'+days+'" aria-pressed="'+(days===period)+'">'+days+' days</button>').join('')+'</div></div><div class="insight-body"><div class="insight-numbers"><span class="muted">On-time delivery</span><strong>'+(current.rate===null?'—':current.rate+'%')+'</strong><p>'+current.on_time+' on time out of '+current.delivered+' recorded deliveries</p><small class="muted">'+e(comparison)+'</small><dl><div><dt>Late deliveries</dt><dd>'+current.late+'</dd></div><div><dt>Previous period</dt><dd>'+(previous.rate===null?'No deliveries':previous.rate+'% on time')+'</dd></div></dl><button type="button" class="button subtle" data-kpi="delivered">View delivered shipments</button></div><div class="insight-plot">'+(current.delivered?'<canvas role="img" aria-label="Daily recorded deliveries and on-time deliveries; exact records are available below."></canvas>':'<div class="insight-empty"><strong>No recorded deliveries in this period</strong><p>Choose a wider period or open a shipment to review its progress.</p></div>')+'</div></div><details class="insight-records"><summary>Explore delivery records ('+data.records.length+(current.delivered>data.records.length?' latest of '+current.delivered:'')+')</summary><div class="insight-records-content"></div></details>';
            const recordBox=section.querySelector('.insight-records-content');
            const showRecords=day=>{
                const records=day?data.records.filter(item=>item.delivered_at.slice(0,10)===day):data.records;
                recordBox.innerHTML=(day?'<p>Selected date: '+e(day)+' UTC <button type="button" class="button small-button" data-all-deliveries>Show all period records</button></p>':'')+(records.length?table(['Shipment','Delivered at (UTC)','Scheduled arrival','Result'],records.map(item=>row(['<button class="button subtle mono" data-open="'+item.id+'">'+e(item.number)+'</button>',e(date(item.delivered_at)),e(date(item.scheduled_at)),item.on_time?'On time':'Late']))):'<p class="empty">No records in the latest '+data.records_limit+' deliveries match this day.</p>');
                recordBox.querySelector('[data-all-deliveries]')?.addEventListener('click',()=>showRecords(null));
            };
            showRecords(null);
            const canvas=section.querySelector('canvas');
            if(canvas&&typeof Chart!=='undefined') {
                insightChart=new Chart(canvas,{type:'line',data:{labels:data.daily.map(item=>item.date),datasets:[{label:'Recorded deliveries',data:data.daily.map(item=>item.delivered),borderColor:'#0e8991',backgroundColor:'#0e899112',fill:true,tension:.25,pointRadius:period>30?0:2},{label:'On time',data:data.daily.map(item=>item.on_time),borderColor:'#9a623d',borderDash:[5,4],tension:.25,pointRadius:0}]},options:{responsive:true,maintainAspectRatio:false,animation:reduced()?false:{duration:350},interaction:{intersect:false,mode:'index'},scales:{x:{grid:{display:false},ticks:{maxTicksLimit:6}},y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#e7efed'}}},plugins:{legend:{position:'bottom'},tooltip:{callbacks:{title:items=>items[0]?.label+' UTC'}}},onClick:(event,elements)=>{if(elements.length){showRecords(data.daily[elements[0].index].date);section.querySelector('details').open=true;}}}});
            } else if(canvas) canvas.replaceWith(Object.assign(document.createElement('p'),{textContent:'Chart unavailable. Exact delivery records are listed below.'}));
        } catch(error) {
            if(sequence===insightRequest&&section.isConnected)section.innerHTML='<h2>Delivery performance unavailable</h2><p class="muted">'+e(error.message)+'</p><button type="button" class="button" data-insight-retry>Try again</button>';
        } finally {if(sequence===insightRequest)section.setAttribute('aria-busy','false');}
    }

    function closeInspector(restoreFocus=true) {
        inspectorSequence++;
        if(!inspector)return;
        inspector.remove();inspector=null;activeInspectedShipmentId=null;
        if(restoreFocus&&inspectorOpener?.isConnected)inspectorOpener.focus();
        inspectorOpener=null;
        allShipmentEntries.forEach(entry=>{if(entry.isRouteLine)entry.marker.setStyle?.({opacity:.22});else entry.marker.setOpacity?.(1);});
        document.dispatchEvent(new CustomEvent('cargotrace:selection-cleared'));
    }

    window.openCargoInspector=async function(shipment,opener) {
        closeInspector(false);
        const sequence=++inspectorSequence;
        inspectorOpener=opener||document.activeElement;
        activeInspectedShipmentId=shipment.id;
        allShipmentEntries.forEach(entry=>{if(!entry.isRouteLine)entry.marker.setOpacity?.(entry.shipment?.id===shipment.id?1:.3);});
        inspector=document.createElement('aside');inspector.className='cargo-inspector';
        inspector.setAttribute('role','dialog');inspector.setAttribute('aria-modal','false');inspector.setAttribute('aria-labelledby','cargo-inspector-title');
        inspector.innerHTML='<div class="inspector-head"><div><span class="muted">SHIPMENT INSPECTION</span><h2 id="cargo-inspector-title">'+e(shipment.number)+'</h2></div><button type="button" class="button inspector-close" aria-label="Close shipment panel">×</button></div><div class="inspector-body">'+shipmentPopup(shipment)+'<p class="muted" role="status">Loading recorded journey…</p></div>';
        document.querySelector('.map-view-layout')?.append(inspector);
        inspector.querySelector('.inspector-close').onclick=()=>closeInspector();
        inspector.querySelector('.inspector-close').focus({preventScroll:true});
        try {
            const [record,map]=await Promise.all([api('/shipments/'+shipment.id),api('/shipments/'+shipment.id+'/map')]);
            if(sequence!==inspectorSequence||!inspector?.isConnected)return;
            const s=record.data;
            const stages=['CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED'];
            const current=stages.indexOf(s.status);
            inspector.querySelector('.inspector-body').innerHTML=shipmentPopup(shipment)+'<section class="inspector-journey"><h3>Recorded journey stage</h3><ol>'+stages.map((stage,index)=>'<li class="'+(index<=current?'reached':'')+'" '+(index===current?'aria-current="step"':'')+'>'+e(statusLabels[stage])+'</li>').join('')+'</ol><p class="muted">Stage progression reflects recorded status, not distance travelled.</p></section><section><h3>Last recorded update</h3><p>'+e(shipment.position_location||shipment.latest_event_location||'No location name recorded')+'</p><p class="muted">'+e(date(shipment.position_at||shipment.latest_event_at))+'</p><p>'+e(shipment.latest_event_description||'No additional notes.')+'</p></section><a class="button" href="/shipments/'+shipment.id+'/report.pdf">Download summary PDF</a>';
            document.dispatchEvent(new CustomEvent('cargotrace:route-selected',{detail:{shipmentId:shipment.id,map:map.data}}));
        }catch(error){if(sequence===inspectorSequence&&inspector)inspector.querySelector('.inspector-body').insertAdjacentHTML('beforeend','<p class="notice error">'+e(error.message)+'</p>');}
    };
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&inspector){event.preventDefault();closeInspector();}});
    document.addEventListener('cargotrace:close-inspector',()=>closeInspector());
})();
