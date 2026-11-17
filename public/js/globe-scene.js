import * as THREE from './vendor/three.module.min.js';
import { createCargoVehicles } from './cargo-vehicle-models.js';
import { unitPosition } from './globe-geometry.mjs';
import './cargo-motion.js';

export function mountGlobe(canvas, { onComplete = () => {}, preview = false } = {}) {
    const renderer = new THREE.WebGLRenderer({canvas, antialias:true, alpha:true, powerPreference:'low-power'});
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.1;
    const scene = new THREE.Scene(), world = new THREE.Group();
    const camera = new THREE.PerspectiveCamera(38, 1, .1, 50);
    scene.add(world); scene.add(new THREE.HemisphereLight(0xc7d6e6, 0x080f18, 1.3));
    const sun = new THREE.DirectionalLight(0xfff5e8, 2.1); sun.position.set(-4, 2, 5); scene.add(sun);
    const earth = new THREE.Mesh(new THREE.SphereGeometry(1.25, 80, 56), new THREE.MeshPhongMaterial({color:0xffffff, shininess:3, specular:0x142332}));
    earth.visible = false; world.add(earth);
    let disposed = false, readyAt = null, frameId = 0, last = 0;
    const texture = new THREE.TextureLoader().load('/images/earth-surface.webp', loaded => {
        if (disposed) { loaded.dispose(); return; }
        loaded.colorSpace = THREE.SRGBColorSpace;
        loaded.anisotropy = Math.min(renderer.capabilities.getMaxAnisotropy(), 4);
        earth.material.map = loaded; earth.material.needsUpdate = true;
        earth.visible = true; readyAt = performance.now();
    }, undefined, onComplete);
    world.add(new THREE.Mesh(new THREE.SphereGeometry(1.267, 64, 48), new THREE.ShaderMaterial({
        transparent:true, depthWrite:false, side:THREE.BackSide,
        vertexShader:'varying vec3 n;varying vec3 v;void main(){vec4 p=modelViewMatrix*vec4(position,1.);n=normalize(normalMatrix*normal);v=normalize(-p.xyz);gl_Position=projectionMatrix*p;}',
        fragmentShader:'varying vec3 n;varying vec3 v;void main(){float rim=pow(1.-abs(dot(normalize(n),normalize(v))),3.);gl_FragColor=vec4(.38,.59,.79,rim*.16);}'
    })));
    const vehicles = createCargoVehicles();
    const routes = [
        {mode:'AIR', points:[[1.35,103.82],[25,65],[50.03,8.57]], offset:.38, color:0xd2b28b},
        {mode:'SEA', points:[[5.9,80],[4.8,88],[6.4,96],[1.15,103.6]], offset:.55, color:0x789cae},
        {mode:'LAND', points:[[19.08,72.88],[23,74.6],[26,75.8],[28.61,77.2]], offset:.28, color:0xb2b4a2}
    ].map(item => {
        const journey = CargoMotion.plan(item.points, item.mode);
        const points = Array.from({length:97}, (_, i) => new THREE.Vector3(...unitPosition(CargoMotion.sample(journey, i / 96))).multiplyScalar(1.255 + (item.mode === 'AIR' ? .025 * Math.sin(Math.PI * i / 96) : .003)));
        const line = new THREE.Line(new THREE.BufferGeometry().setFromPoints(points), new THREE.LineBasicMaterial({color:item.color, transparent:true, opacity:.26}));
        const model = vehicles.create(item.mode); model.scale.setScalar(item.mode === 'AIR' ? .026 : .022);
        world.add(line, model); return {...item, journey, model, line};
    });
    const up = new THREE.Vector3(), forward = new THREE.Vector3(), right = new THREE.Vector3(), basis = new THREE.Matrix4();
    function resize() {
        const rect = canvas.parentElement.getBoundingClientRect(); renderer.setSize(rect.width, rect.height, false);
        camera.aspect = rect.width / Math.max(1, rect.height); camera.updateProjectionMatrix();
    }
    resize(); window.addEventListener('resize', resize);
    function frame(now) {
        if (disposed) return; frameId = requestAnimationFrame(frame);
        if (now - last < 32 || document.hidden) return; last = now;
        const elapsed = readyAt == null ? 0 : (now - readyAt) / 1000;
        const progress = preview ? 0 : Math.min(elapsed / 2.7, 1), ease = progress * progress * (3 - 2 * progress);
        const fit = Math.max(5.5, 1.25 / Math.sin(Math.atan(Math.tan(19 * Math.PI / 180) * camera.aspect)) * 1.18);
        camera.position.set(0, .1, fit - ease * .55); camera.lookAt(0, .06, 0);
        world.rotation.set(-.03, -3.43 + Math.min(elapsed, 4) * .035, -.08); world.position.y = .16;
        for (const entry of routes) {
            entry.model.visible = entry.line.visible = earth.visible;
            const p = Math.min(.99, entry.offset + elapsed * ({AIR:.009, SEA:.0012, LAND:.0025}[entry.mode]));
            const position = new THREE.Vector3(...unitPosition(CargoMotion.sample(entry.journey, p)));
            const ahead = new THREE.Vector3(...unitPosition(CargoMotion.sample(entry.journey, p + .0001)));
            up.copy(position).normalize(); forward.copy(ahead).sub(position); forward.addScaledVector(up, -forward.dot(up)).normalize();
            right.crossVectors(up, forward).normalize(); basis.makeBasis(right, up, forward);
            entry.model.quaternion.setFromRotationMatrix(basis);
            entry.model.position.copy(position.multiplyScalar(1.26 + (entry.mode === 'AIR' ? .025 : 0)));
        }
        renderer.render(scene, camera);
        if (!preview && readyAt != null && progress >= 1) onComplete();
    }
    frameId = requestAnimationFrame(frame);
    return {dispose() {
        if (disposed) return; disposed = true; cancelAnimationFrame(frameId); window.removeEventListener('resize', resize);
        const geometries = new Set(vehicles.geometries), materials = new Set(vehicles.materials);
        scene.traverse(object => {if (object.geometry) geometries.add(object.geometry); if (object.material) materials.add(object.material);});
        geometries.forEach(item => item.dispose()); materials.forEach(item => item.dispose());
        texture.dispose(); renderer.dispose(); renderer.forceContextLoss();
    }};
}
