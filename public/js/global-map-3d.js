(() => {
    'use strict';
    let globe=null, host=null, generation=0, latest=[];
    const text=value=>value;
    const previous=operationsMapView;
    operationsMapView=async function(){
        dispose();await previous();
        if(state.view!=='map'||state.shipment)return;
        latest=latestMapShipments;
        const card=document.querySelector('.ops-map-card');if(!card)return;
        const toolbar=document.createElement('div');toolbar.className='map-dimension-controls';
        toolbar.innerHTML='<div class="button-group" role="group" aria-label="Map view"><button type="button" class="button small-button" data-map-dimension="3d" aria-pressed="false">3D globe</button><button type="button" class="button small-button" data-map-dimension="2d" aria-pressed="true">2D map</button></div><p class="map-refresh-status" role="status">Recorded positions refresh every 30 seconds.</p>';
        card.before(toolbar);
        const motionButton=document.createElement('button');motionButton.type='button';motionButton.className='button small-button';motionButton.dataset.flatMotion='';
        const updateMotionButton=()=>{motionButton.textContent=mapMotionPaused?'Resume vehicles':'Pause vehicles';motionButton.setAttribute('aria-pressed',String(mapMotionPaused));};
        updateMotionButton();toolbar.querySelector('.button-group').append(motionButton);
        motionButton.addEventListener('click',()=>{mapMotionPaused=!mapMotionPaused;updateMotionButton();});
        host=document.createElement('section');host.className='tracking-globe';host.hidden=true;
        host.innerHTML='<div class="globe-stage"><canvas class="tracking-globe-canvas" tabindex="0" aria-label="Interactive shipment globe"></canvas><div class="globe-tools" role="group" aria-label="Globe controls"><button type="button" class="button" data-globe-control="+" aria-label="Zoom in">+</button><button type="button" class="button" data-globe-control="-" aria-label="Zoom out">−</button><button type="button" class="button" data-globe-control="ArrowLeft" aria-label="Rotate left">↶</button><button type="button" class="button" data-globe-control="ArrowRight" aria-label="Rotate right">↷</button><button type="button" class="button" data-globe-control="Home">Reset view</button><button type="button" class="button" data-globe-motion aria-pressed="false">Pause vehicles</button></div><p class="globe-state" role="status">Loading 3D globe…</p></div><div class="globe-selection"><span>Estimated vehicle positions</span><label for="globe-shipment-select">Select shipment</label><select id="globe-shipment-select"><option value="">Select shipment</option></select><button type="button" class="button primary" data-globe-inspect disabled>Inspect shipment</button></div>';
        card.prepend(host);fillOptions();
        toolbar.addEventListener('click',event=>{const button=event.target.closest('[data-map-dimension]');if(button)show(button.dataset.mapDimension);});
        host.querySelector('.globe-tools').addEventListener('click',event=>{
            const button=event.target.closest('button');if(!globe||!button)return;
            if(button.hasAttribute('data-globe-motion')){const paused=globe.toggleMotion();button.textContent=text(paused?'Resume vehicles':'Pause vehicles');button.setAttribute('aria-pressed',String(paused));}
            else globe.control(button.dataset.globeControl);
        });
        host.querySelector('select').addEventListener('change',event=>{
            host.querySelector('[data-globe-inspect]').disabled=!event.target.value;
            globe?.select(event.target.value||null);
        });
        host.querySelector('[data-globe-inspect]').addEventListener('click',()=>{const shipment=latest.find(item=>String(item.id)===host.querySelector('select').value);if(shipment)window.openCargoInspector(shipment,host.querySelector('[data-globe-inspect]'));});
        await show(readPreference());
    };
    function readPreference(){try{return localStorage.getItem('cargotrace-map-dimension')||'3d';}catch{return '3d';}}
    function fillOptions(){
        if(!host)return;const select=host.querySelector('select'),value=select.value;
        const filtered=latest.filter(item=>(activeModeFilter==='ALL'||item.transport_mode===activeModeFilter)&&(!activeSearchQuery||[item.number,displayText(item.number),item.origin,item.destination,item.origin_city,item.destination_city,item.cargo_type].join(' ').toLowerCase().includes(activeSearchQuery.toLowerCase())));
        select.innerHTML='<option value="">'+e(text('Select shipment'))+'</option>'+filtered.map(item=>'<option value="'+e(item.id)+'">'+e(item.number)+'</option>').join('');
        select.value=filtered.some(item=>String(item.id)===value)?value:'';host.querySelector('[data-globe-inspect]').disabled=!select.value;
        if(globe)host.querySelector('.globe-state').textContent=filtered.length?'Select a vehicle or use the shipment selector.':latest.length?'No shipments match these filters':'No recorded shipment positions.';
    }
    async function show(dimension){
        const targetHost=host;if(!targetHost)return;const request=++generation;
        const three=dimension==='3d';targetHost.hidden=!three;
        document.querySelector('[data-flat-motion]').hidden=three;
        const flat=document.getElementById('operations-map');if(flat)flat.hidden=three;
        document.getElementById('map-source').hidden=three;
        document.querySelectorAll('[data-map-dimension]').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.mapDimension===dimension)));
        // Facility providers and raster tile choices belong to the street map.
        document.querySelectorAll('.tile-btn,.layer-toggle').forEach(button=>{button.disabled=three;button.title=three?text('Available in 2D map'):'';const group=button.closest('.toolbar-group');if(group){group.setAttribute('data-flat-only','');group.hidden=three;}});
        try{localStorage.setItem('cargotrace-map-dimension',dimension);}catch{}
        if(!three){
            operationsMap?.invalidateSize({pan:false});
            if(operationsMap&&flat&&!flat.dataset.initialized2d){
                operationsMap.setView([12,105],4,{animate:false});
                flat.dataset.initialized2d='true';
            }
            return;
        }
        if(globe)return;
        try{
            const {mountTrackingGlobe}=await import('./tracking-globe.js?v=20261122');
            if(request!==generation||!targetHost.isConnected)return;
            globe=mountTrackingGlobe(targetHost.querySelector('canvas'),{shipments:latest,select:(shipment,opener)=>window.openCargoInspector(shipment,opener),status:message=>{if(targetHost.isConnected)targetHost.querySelector('.globe-state').textContent=text(message);}});
            targetHost.querySelector('.globe-state').textContent=text(latest.length?'Select a vehicle or use the shipment selector.':'No recorded shipment positions.');
            const pause=targetHost.querySelector('[data-globe-motion]');pause.textContent=text(globe.paused?'Resume vehicles':'Pause vehicles');pause.setAttribute('aria-pressed',String(globe.paused));
            globe.filter(activeModeFilter,activeSearchQuery);
        }catch(error){
            if(request!==generation||!targetHost.isConnected)return;
            targetHost.querySelector('.globe-state').textContent=text('3D is unavailable on this device. Use the 2D map.');
            targetHost.querySelectorAll('.globe-tools button').forEach(button=>button.disabled=true);
        }
    }
    function dispose(){generation++;globe?.dispose();globe=null;host=null;latest=[];}
    const renderBeforeGlobe=render;
    render=async function(){dispose();return renderBeforeGlobe();};
    document.addEventListener('cargotrace:map-filtered',()=>{globe?.filter(activeModeFilter,activeSearchQuery);fillOptions();});
    document.addEventListener('cargotrace:region-focused',event=>{
        const center={asia:[15,110],europe:[20,15],americas:[10,-85],global:[15,75]}[event.detail.region];if(center)globe?.focus(...center);
    });
    document.addEventListener('cargotrace:location-focused',event=>globe?.focus(event.detail.latitude,event.detail.longitude));
    document.addEventListener('cargotrace:route-selected',event=>globe?.select(event.detail.shipmentId));
    document.addEventListener('cargotrace:selection-cleared',()=>globe?.select(null));
    document.addEventListener('cargotrace:positions-updated',event=>{
        if(!host?.isConnected)return;latest=event.detail.shipments;globe?.update(latest);fillOptions();
        const status=document.querySelector('.map-refresh-status');if(status)status.textContent=text('Records refreshed at')+' '+date(event.detail.at);
    });
    document.addEventListener('cargotrace:positions-stale',()=>{
        const status=document.querySelector('.map-refresh-status');if(status)status.textContent=text('Connection interrupted. Showing the last recorded positions.');
    });
})();
