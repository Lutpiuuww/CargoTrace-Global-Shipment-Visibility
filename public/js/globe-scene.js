import * as THREE from './vendor/three.module.min.js';

export function mountGlobe(canvas, { onComplete = () => {}, preview = false } = {}) {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(38, 1, .1, 100);
    const world = new THREE.Group();
    scene.add(world);
    scene.add(new THREE.HemisphereLight(0xe5f5f5, 0x22383d, 2.5));
    const sun = new THREE.DirectionalLight(0xffffff, 2.3);
    sun.position.set(-3, 4, 5); scene.add(sun);
    const earthGeometry = new THREE.SphereGeometry(1.25, 64, 48);
    const earthMaterial = new THREE.MeshPhongMaterial({ color: 0xffffff, shininess: 6, specular: 0x1c454b });
    const earth = new THREE.Mesh(earthGeometry, earthMaterial);
    world.add(earth);
    let disposed = false;
    const texture = new THREE.TextureLoader().load('/images/earth-surface.webp', loaded => {
        if (disposed) { loaded.dispose(); return; }
        loaded.colorSpace = THREE.SRGBColorSpace;
        loaded.anisotropy = Math.min(renderer.capabilities.getMaxAnisotropy(), 4);
        earthMaterial.map = loaded; earthMaterial.needsUpdate = true;
    }, undefined, onComplete);
    const atmosphere = new THREE.Mesh(new THREE.SphereGeometry(1.28, 48, 32), new THREE.ShaderMaterial({
        transparent: true, depthWrite: false, side: THREE.BackSide,
        vertexShader: 'varying vec3 n; varying vec3 v; void main(){ vec4 p=modelViewMatrix*vec4(position,1.0); n=normalize(normalMatrix*normal); v=normalize(-p.xyz); gl_Position=projectionMatrix*p; }',
        fragmentShader: 'varying vec3 n; varying vec3 v; void main(){float rim=pow(1.0-abs(dot(normalize(n),normalize(v))),2.5);gl_FragColor=vec4(0.55,0.78,0.81,rim*0.45);}'
    }));
    world.add(atmosphere);
    const white = new THREE.MeshStandardMaterial({ color: 0xf4f4ec, roughness: .55 });
    const peach = new THREE.MeshStandardMaterial({ color: 0xeaa27c, roughness: .6 });
    const teal = new THREE.MeshStandardMaterial({ color: 0x0e8991, roughness: .6 });
    const dark = new THREE.MeshStandardMaterial({ color: 0x0c313a, roughness: .6 });
    function box(parent, dimensions, position, material) {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(...dimensions), material);
        mesh.position.set(...position); parent.add(mesh); return mesh;
    }
    function vehicle(type) {
        const group = new THREE.Group();
        if (type === 'plane') {
            const body = new THREE.Mesh(new THREE.CylinderGeometry(.07,.10,1,12),white);
            body.rotation.x = Math.PI / 2; group.add(body);
            const nose = new THREE.Mesh(new THREE.SphereGeometry(.085,12,8),white);
            nose.scale.set(1,1,1.8); nose.position.z=.5;group.add(nose);
            const wing = new THREE.Shape();
            wing.moveTo(-.08,.2);wing.lineTo(-.72,-.22);wing.lineTo(-.7,-.34);wing.lineTo(.7,-.34);wing.lineTo(.72,-.22);wing.lineTo(.08,.2);
            const wings = new THREE.Mesh(new THREE.ExtrudeGeometry(wing,{depth:.035,bevelEnabled:false}),white);
            wings.rotation.x = Math.PI/2; group.add(wings);
            box(group,[.46,.035,.18],[0,.015,-.43],peach);
            const tail=box(group,[.035,.27,.22],[0,.13,-.41],teal);tail.rotation.x=-.25;
            for (const x of [-.27,.27]) { const engine=new THREE.Mesh(new THREE.CylinderGeometry(.06,.06,.22,10),dark);engine.rotation.x=Math.PI/2;engine.position.set(x,-.08,0);group.add(engine); }
        } else if (type === 'ship') {
            const outline=new THREE.Shape();
            outline.moveTo(0,.56);outline.lineTo(-.23,.33);outline.lineTo(-.23,-.5);outline.lineTo(.23,-.5);outline.lineTo(.23,.33);outline.closePath();
            const hull=new THREE.Mesh(new THREE.ExtrudeGeometry(outline,{depth:.16,bevelEnabled:false}),dark);
            hull.rotation.x=Math.PI/2;hull.position.y=.18;group.add(hull);
            box(group,[.39,.045,.88],[0,.18,0],white);
            for (let row=0;row<3;row++) for(let col=0;col<2;col++) box(group,[.17,.14,.19],[(col-.5)*.18,.27,.22-row*.21],row%2?peach:teal);
            box(group,[.3,.28,.17],[0,.32,-.37],white);
            box(group,[.08,.13,.07],[.06,.5,-.38],peach);
        } else {
            box(group,[.4,.07,.95],[0,.11,0],dark);
            box(group,[.4,.35,.62],[0,.32,-.15],peach);
            box(group,[.37,.32,.27],[0,.28,.36],white);
            box(group,[.3,.13,.012],[0,.36,.501],dark);
            for(const x of [-.22,.22]) for(const z of [-.36,-.17,.34]) {
                const wheel=new THREE.Mesh(new THREE.CylinderGeometry(.085,.085,.055,12),dark);
                wheel.rotation.z=Math.PI/2;wheel.position.set(x,.1,z);group.add(wheel);
            }
            for(let z=-.4;z<.13;z+=.075)box(group,[.012,.32,.018],[-.207,.32,z],teal);
        }
        group.scale.setScalar(type==='plane'?.21:.24);
        return group;
    }
    function location(lat,lon,radius) {
        const a=THREE.MathUtils.degToRad(lat),b=THREE.MathUtils.degToRad(lon);
        return new THREE.Vector3(Math.cos(a)*Math.cos(b),Math.sin(a),-Math.cos(a)*Math.sin(b)).multiplyScalar(radius);
    }
    function route(type, coordinates, altitude, color, offset) {
        const samples=[];
        coordinates.slice(1).forEach((point,segment)=> {
            const start=location(...coordinates[segment],1),end=location(...point,1);
            const angle=start.angleTo(end);
            for(let i=0;i<33;i++){
                const t=i/32;
                const p=start.clone().multiplyScalar(Math.sin((1-t)*angle)).addScaledVector(end,Math.sin(t*angle)).divideScalar(Math.sin(angle)).normalize();
                p.multiplyScalar(1.27+Math.sin(Math.PI*t)*altitude);samples.push(p);
            }
        });
        const curve=new THREE.CatmullRomCurve3(samples);
        const line=new THREE.Mesh(new THREE.TubeGeometry(curve,96,.004,5,false),new THREE.MeshBasicMaterial({color,transparent:true,opacity:.7}));
        world.add(line);
        const model=vehicle(type);world.add(model);
        coordinates.forEach(point=>{const dot=new THREE.Mesh(new THREE.SphereGeometry(.013,8,8),new THREE.MeshBasicMaterial({color}));dot.position.copy(location(...point,1.265));world.add(dot);});
        return {model,curve,offset};
    }
    const routes=[
        route('plane',[[1.35,103.82],[42,65],[50.03,8.57]],.17,0xeaa27c,.06),
        route('ship',[[5.9,80],[4.8,88],[6.4,96],[1.15,103.6]],.012,0x8db6bc,.38),
        route('truck',[[19.08,72.88],[23,74.6],[26,75.8],[28.61,77.2]],.007,0xe8bba6,.3)
    ];
    const up=new THREE.Vector3(),forward=new THREE.Vector3(),right=new THREE.Vector3(),basis=new THREE.Matrix4();
    let frameId=0,last=0,start=performance.now();
    function resize(){const rect=canvas.parentElement.getBoundingClientRect();renderer.setSize(rect.width,rect.height,false);camera.aspect=rect.width/rect.height;camera.updateProjectionMatrix();}
    resize();window.addEventListener('resize',resize);
    function frame(now){
        if(disposed)return;
        frameId=requestAnimationFrame(frame);
        if(now-last<32 || document.hidden)return;last=now;
        const elapsed=(now-start)/1000;
        const progress=preview?0:Math.min(elapsed/5.3,1);
        const zoom=Math.max(0,(progress-.78)/.22);
        const fitDistance=Math.max(5.2,1.25/Math.sin(Math.atan(Math.tan(THREE.MathUtils.degToRad(19))*camera.aspect))*1.16);
        camera.position.set(0,0,fitDistance-zoom*(fitDistance-2.1));
        camera.lookAt(0,-.04,0);
        world.rotation.y=-3.5+Math.min(elapsed,4.1)*.095;
        world.rotation.z=-.12;
        world.position.y=.16;
        routes.forEach(({model,curve,offset})=>{
            const t=(elapsed*.12+offset)%1;
            const p=curve.getPointAt(t);up.copy(p).normalize();forward.copy(curve.getTangentAt(t));
            forward.addScaledVector(up,-forward.dot(up)).normalize();right.crossVectors(up,forward).normalize();
            basis.makeBasis(right,up,forward);model.quaternion.setFromRotationMatrix(basis);model.position.copy(p);
        });
        renderer.render(scene,camera);
        if(!preview && progress>=1)onComplete();
    }
    frameId=requestAnimationFrame(frame);
    const dispose=()=>{
        if(disposed)return;disposed=true;cancelAnimationFrame(frameId);window.removeEventListener('resize',resize);
        const geometries=new Set(),materials=new Set();
        scene.traverse(object=>{if(object.geometry)geometries.add(object.geometry);if(object.material)(Array.isArray(object.material)?object.material:[object.material]).forEach(m=>materials.add(m));});
        geometries.forEach(g=>g.dispose());materials.forEach(m=>m.dispose());texture.dispose();renderer.dispose();renderer.forceContextLoss();
    };
    return {dispose};
}
