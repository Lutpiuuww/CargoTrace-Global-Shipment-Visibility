import * as THREE from './vendor/three.module.min.js';
import { validCoordinate, unitPosition, interpolateRoute, nearestProgress } from './globe-geometry.mjs';
import { createCargoVehicles } from './cargo-vehicle-models.js';

export function mountTrackingGlobe(canvas, { shipments, select, status }) {
    const renderer = new THREE.WebGLRenderer({canvas, antialias:true, powerPreference:'low-power'});
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.setClearColor(0x0c2631);
    const scene = new THREE.Scene(), world = new THREE.Group();
    scene.add(world);
    const camera = new THREE.PerspectiveCamera(38, 1, .1, 40);
    scene.add(new THREE.HemisphereLight(0xe5f4ff, 0x22343b, 2.5));
    const light = new THREE.DirectionalLight(0xffffff, 2.1); light.position.set(-3,4,5); scene.add(light);
    const earth = new THREE.Mesh(new THREE.SphereGeometry(1,64,48), new THREE.MeshPhongMaterial({color:0xffffff,shininess:4}));
    world.add(earth);
    let disposed=false, frame=0, last=0, visible=true, paused=matchMedia('(prefers-reduced-motion: reduce)').matches;
    let yaw=3.2, pitch=.18, distance=3.8, selected=null, mode='ALL', search='';
    let records=new Map(), focusTarget=null;
    const textures=new Set(), shapes=new Set(), materials=new Set();
    const texture=new THREE.TextureLoader().load('/images/earth-surface.webp', loaded=>{
        if(disposed){loaded.dispose();return;} loaded.colorSpace=THREE.SRGBColorSpace;
        loaded.anisotropy=Math.min(renderer.capabilities.getMaxAnisotropy(),4);earth.material.map=loaded;earth.material.needsUpdate=true;
    },undefined,()=>status('Earth texture could not load. Switch to the 2D map.'));
    textures.add(texture);
    const aura=new THREE.Mesh(new THREE.SphereGeometry(1.025,48,32),new THREE.ShaderMaterial({
        transparent:true,depthWrite:false,side:THREE.BackSide,
        vertexShader:'varying vec3 n; varying vec3 v; void main(){vec4 p=modelViewMatrix*vec4(position,1.);n=normalize(normalMatrix*normal);v=normalize(-p.xyz);gl_Position=projectionMatrix*p;}',
        fragmentShader:'varying vec3 n; varying vec3 v; void main(){float a=pow(1.-abs(dot(normalize(n),normalize(v))),2.5);gl_FragColor=vec4(.55,.71,.74,a*.35);}'
    }));world.add(aura);
    const palette={AIR:0xe8bba6,SEA:0x8db6bc,LAND:0xeaa27c,OTHER:0xd5e3e5};
    const vehicles=createCargoVehicles();
    vehicles.geometries.forEach(geometry=>shapes.add(geometry));
    vehicles.materials.forEach(material=>materials.add(material));
    function vehicle(type){return vehicles.create(type);}
    function disposeObject(object){if(!object.userData.sharedVehicle)object.traverse(child=>{child.geometry?.dispose();if(child.material&&!materials.has(child.material))child.material.dispose();});world.remove(object);}
    function update(data){
        const ids=new Set(data.map(item=>String(item.id)));
        for(const [id,entry] of records)if(!ids.has(id)){disposeObject(entry.model);disposeObject(entry.line);records.delete(id);}
        for(const shipment of data){
            const id=String(shipment.id), coordinate=[shipment.latitude,shipment.longitude];
            const route=(shipment.planned_route_points ?? shipment.demo_route_points ?? []).filter(validCoordinate);
            if(!validCoordinate(coordinate)&&!route.length)continue;
            const signature=JSON.stringify([shipment.transport_mode,route,shipment.latest_event_at,shipment.status,coordinate,shipment.illustrative_progress,shipment.speed_kmh]);
            const old=records.get(id);if(old?.signature===signature){old.shipment=shipment;continue;}
            if(old){disposeObject(old.model);disposeObject(old.line);}
            const model=vehicle(shipment.transport_mode), line=new THREE.Group();world.add(model,line);
            if(route.length>1){
                const points=[];
                for (let leg = 1; leg < route.length; leg++) {
                    const segment = [route[leg - 1], route[leg]];
                    const steps = Math.max(1, Math.ceil(160 / (route.length - 1)));
                    for (let step = leg === 1 ? 0 : 1; step <= steps; step++) {
                        const fraction = step / steps;
                        const progress = (leg - 1 + fraction) / (route.length - 1);
                        const height = shipment.transport_mode === 'AIR' ? .055 * Math.sin(Math.PI * progress) : 0;
                        points.push(new THREE.Vector3(...unitPosition(interpolateRoute(segment, fraction))).multiplyScalar(1.006 + height));
                    }
                }
                line.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(points),new THREE.LineBasicMaterial({color:palette[shipment.transport_mode]||palette.OTHER,transparent:true,opacity:.24})));
            }
            const progress=shipment.is_demo&&shipment.status==='IN_TRANSIT'&&shipment.illustrative_progress!=null&&Number.isFinite(Number(shipment.illustrative_progress))
                ? Math.max(0,Math.min(.95,Number(shipment.illustrative_progress))) : nearestProgress(route,coordinate);
            records.set(id,{shipment,model,line,route,journey:CargoMotion.plan(route,shipment.transport_mode,shipment.speed_kmh),signature,progress,coordinate:shipment.status==='DELIVERED'&&route.length?route.at(-1):validCoordinate(coordinate)?coordinate:route[0]});
        }
        filter(mode,search);
    }
    function filter(nextMode,query){mode=nextMode;search=String(query||'').toLowerCase().trim();for(const entry of records.values()){
        const text=[entry.shipment.number,entry.shipment.vehicle_name,entry.shipment.cargo_type,entry.shipment.origin,entry.shipment.destination,entry.shipment.origin_city,entry.shipment.destination_city].join(' ').toLowerCase().replaceAll('ct-demo-','ct-');
        entry.model.visible=(mode==='ALL'||entry.shipment.transport_mode===mode)&&(!search||text.includes(search));entry.line.visible=entry.model.visible;
    }}
    function focus(latitude,longitude){focusTarget={yaw:Math.PI/2+longitude*Math.PI/180,pitch:latitude*Math.PI/180};if(reduced.matches){yaw=focusTarget.yaw;pitch=focusTarget.pitch;focusTarget=null;}}
    function selectShipment(id){selected=id==null?null:String(id);for(const [key,entry]of records){entry.line.traverse(child=>{if(child.material){child.material.opacity=selected===key ? .9 : .18;}});}const entry=records.get(selected);if(entry)focus(...(entry.shipment.status==='IN_TRANSIT' && entry.route.length>1 ? CargoMotion.sample(entry.journey,entry.progress) : entry.coordinate));}
    const up=new THREE.Vector3(),forward=new THREE.Vector3(),right=new THREE.Vector3(),basis=new THREE.Matrix4();
    let firstSize=true;
    function resize(){const bounds=canvas.getBoundingClientRect();if(bounds.width<1||bounds.height<1)return;renderer.setSize(bounds.width,bounds.height,false);camera.aspect=bounds.width/bounds.height;camera.updateProjectionMatrix();if(firstSize){distance=Math.max(3.8,1.12/Math.tan(19*Math.PI/180)/camera.aspect);firstSize=false;}}
    const observer=new ResizeObserver(resize);observer.observe(canvas);
    const intersection=new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;});intersection.observe(canvas);
    const reduced=matchMedia('(prefers-reduced-motion: reduce)');
    function onReduced(){if(reduced.matches){paused=true;status('Vehicle motion paused.');}}reduced.addEventListener('change',onReduced);
    function renderFrame(now){
        if(disposed)return;frame=requestAnimationFrame(renderFrame);const elapsed=Math.min(now-last,100);if(now-last<40)return;last=now;
        if(document.hidden||!visible||canvas.hidden||!canvas.isConnected)return;
        if(focusTarget){const delta=Math.atan2(Math.sin(focusTarget.yaw-yaw),Math.cos(focusTarget.yaw-yaw));yaw+=delta*.16;pitch+=(focusTarget.pitch-pitch)*.16;if(Math.abs(delta)+Math.abs(focusTarget.pitch-pitch)<.001)focusTarget=null;}
        pitch=Math.max(-1.4,Math.min(1.4,pitch));camera.position.set(Math.sin(yaw)*Math.cos(pitch)*distance,Math.sin(pitch)*distance,Math.cos(yaw)*Math.cos(pitch)*distance);camera.lookAt(0,0,0);
        for(const [id,entry]of records){
            if(!entry.model.visible)continue;
            const illustrative=entry.route.length>1&&entry.shipment.status==='IN_TRANSIT';
            if(illustrative&&!paused&&selected!==id)entry.progress=CargoMotion.estimate(entry.shipment,entry.journey) ?? CargoMotion.advance(entry.progress,elapsed,entry.journey);
            const coordinate=illustrative?CargoMotion.sample(entry.journey,entry.progress):entry.coordinate;
            const altitude=illustrative&&entry.shipment.transport_mode==='AIR'?.055*Math.sin(Math.PI*entry.progress):0;
            const position=new THREE.Vector3(...unitPosition(coordinate)).multiplyScalar(1.018+altitude);entry.model.position.copy(position);up.copy(position).normalize();
            const ahead=CargoMotion.sample(entry.journey,Math.min(1,entry.progress+.0001));
            if(ahead&&entry.progress<.99999){forward.set(...unitPosition(ahead)).sub(up);forward.addScaledVector(up,-forward.dot(up));}
            else forward.set(0,1,0).addScaledVector(up,-up.y);
            if(forward.lengthSq()<1e-8)forward.set(1,0,0);forward.normalize();right.crossVectors(up,forward).normalize();basis.makeBasis(right,up,forward);entry.model.quaternion.setFromRotationMatrix(basis);
        }
        renderer.render(scene,camera);
    }
    const pointers=new Map();let gesture=null,moved=false,travel=0;
    const pointDistance=()=>{const p=[...pointers.values()];return p.length<2?null:Math.hypot(p[0].x-p[1].x,p[0].y-p[1].y);};
    function down(event){focusTarget=null;pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});canvas.setPointerCapture(event.pointerId);gesture={x:event.clientX,y:event.clientY,pinch:pointDistance()};moved=pointers.size>1;travel=0;}
    function move(event){if(!pointers.has(event.pointerId))return;const before=pointDistance();pointers.set(event.pointerId,{x:event.clientX,y:event.clientY});const after=pointDistance();
        const dx=event.clientX-gesture.x,dy=event.clientY-gesture.y;travel+=Math.abs(dx)+Math.abs(dy);if(travel>5||pointers.size>1)moved=true;
        if(before&&after)distance=Math.max(1.65,Math.min(6,distance*before/after));else{yaw-=dx*.006;pitch+=dy*.006;}
        gesture={x:event.clientX,y:event.clientY,pinch:after};
    }
    function upPointer(event){const click=!moved&&pointers.size===1;pointers.delete(event.pointerId);if(!click)return;
        const rect=canvas.getBoundingClientRect(),ray=new THREE.Raycaster();ray.setFromCamera(new THREE.Vector2((event.clientX-rect.left)/rect.width*2-1,-(event.clientY-rect.top)/rect.height*2+1),camera);
        const candidates=[...records.values()].filter(entry=>entry.model.visible);const hit=ray.intersectObjects([earth,...candidates.map(entry=>entry.model)],true)[0];if(!hit||hit.object===earth)return;
        const entry=candidates.find(item=>item.model===hit.object||item.model.children.includes(hit.object));if(entry){selectShipment(entry.shipment.id);select(entry.shipment,canvas);}
    }
    function cancel(event){pointers.delete(event.pointerId);moved=true;}
    function wheel(event){event.preventDefault();distance=Math.max(1.65,Math.min(6,distance+event.deltaY*.002));}
    function key(event){if(['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','+','-','=','Home'].includes(event.key)){event.preventDefault();control(event.key);}}
    function control(action){
        focusTarget=null;
        if(action==='ArrowLeft')yaw-=.15;if(action==='ArrowRight')yaw+=.15;
        if(action==='ArrowUp')pitch+=.15;if(action==='ArrowDown')pitch-=.15;
        if(action==='+'||action==='=')distance=Math.max(1.65,distance-.3);
        if(action==='-')distance=Math.min(6,distance+.3);
        if(action==='Home'){yaw=3.2;pitch=.18;distance=Math.max(3.8,1.12/Math.tan(19*Math.PI/180)/camera.aspect);}
    }
    canvas.addEventListener('pointerdown',down);canvas.addEventListener('pointermove',move);canvas.addEventListener('pointerup',upPointer);canvas.addEventListener('pointercancel',cancel);canvas.addEventListener('wheel',wheel,{passive:false});canvas.addEventListener('keydown',key);
    const lost=event=>{event.preventDefault();status('3D graphics stopped. Switch to the 2D map.');};canvas.addEventListener('webglcontextlost',lost);
    update(shipments);resize();frame=requestAnimationFrame(renderFrame);
    return {update,filter,focus,select:selectShipment,control,get paused(){return paused;},toggleMotion(){paused=!paused;return paused;},dispose(){
        if(disposed)return;disposed=true;cancelAnimationFrame(frame);observer.disconnect();intersection.disconnect();reduced.removeEventListener('change',onReduced);
        for(const [name,handler]of [['pointerdown',down],['pointermove',move],['pointerup',upPointer],['pointercancel',cancel],['wheel',wheel],['keydown',key],['webglcontextlost',lost]])canvas.removeEventListener(name,handler);
        scene.traverse(object=>{if(object.geometry)shapes.add(object.geometry);if(object.material)materials.add(object.material);});shapes.forEach(item=>item.dispose());materials.forEach(item=>item.dispose());textures.forEach(item=>item.dispose());renderer.dispose();renderer.forceContextLoss();records.clear();
    }};
}
