import * as THREE from './vendor/three.module.min.js';

// Shared geometry keeps repeated vehicles lightweight on the tracking globe.
export function createCargoVehicles() {
    const geometries=new Set(),materials=new Set();
    function material(color,roughness=.55,metalness=.12){const value=new THREE.MeshStandardMaterial({color,roughness,metalness});materials.add(value);return value;}
    const ivory=material(0xe8edf0,.38,.23),navy=material(0x173a4a),teal=material(0x267b80),steel=material(0x83939a,.4,.5),glass=material(0x173344,.18,.4),rubber=material(0x171e23,.9,0),orange=material(0xbb8059),red=material(0x87493e);
    function mesh(group,geometry,surface,position=[0,0,0]){geometries.add(geometry);const part=new THREE.Mesh(geometry,surface);part.position.set(...position);group.add(part);return part;}
    function box(group,size,position,surface){return mesh(group,new THREE.BoxGeometry(...size),surface,position);}
    function cylinder(group,radius,length,position,surface){const part=mesh(group,new THREE.CylinderGeometry(radius,radius,length,12),surface,position);part.rotation.x=Math.PI/2;return part;}
    function wing(group,points,y,surface){
        const outline=new THREE.Shape();points.forEach(([x,z],index)=>index?outline.lineTo(x,z):outline.moveTo(x,z));outline.closePath();
        const part=mesh(group,new THREE.ExtrudeGeometry(outline,{depth:.018,bevelEnabled:false}),surface,[0,y,0]);part.rotation.x=-Math.PI/2;return part;
    }
    function plane(){
        const group=new THREE.Group();
        const profile=[[-.68,.008],[-.58,.035],[-.43,.074],[.3,.078],[.47,.067],[.57,.04],[.62,.003]].map(([z,r])=>new THREE.Vector2(r,z));
        const fuselage=mesh(group,new THREE.LatheGeometry(profile,24),ivory);fuselage.rotation.x=Math.PI/2;
        // The local +Z axis is the direction of travel for all three models.
        wing(group,[[-.055,-.04],[-.56,.25],[-.58,.32],[-.49,.34],[-.08,.19],[.08,.19],[.49,.34],[.58,.32],[.56,.25],[.055,-.04]],-.015,ivory);
        wing(group,[[-.04,.43],[-.26,.56],[-.24,.63],[0,.56],[.24,.63],[.26,.56],[.04,.43]],.025,ivory);
        // Wing geometry uses -Z from its 2D plane, giving the aircraft a swept planform.
        const fin=new THREE.Shape();fin.moveTo(-.59,.035);fin.lineTo(-.62,.31);fin.lineTo(-.51,.3);fin.lineTo(-.35,.04);fin.closePath();
        const tail=mesh(group,new THREE.ExtrudeGeometry(fin,{depth:.018,bevelEnabled:false}),teal);tail.rotation.y=-Math.PI/2;tail.position.x=.009;
        const cockpit=mesh(group,new THREE.SphereGeometry(.068,16,10),glass,[0,.041,.45]);cockpit.scale.set(.8,.45,1.02);
        for(const x of [-.21,.21]){
            cylinder(group,.054,.18,[x,-.08,.035],ivory);
            cylinder(group,.042,.012,[x,-.08,.13],rubber);
            mesh(group,new THREE.TorusGeometry(.047,.008,6,16),steel,[x,-.08,.13]);
            box(group,[.015,.07,.07],[x,-.035,.015],steel);
        }
        box(group,[.12,.012,.68],[0,-.065,-.04],navy);
        return group;
    }
    function ship(){
        const group=new THREE.Group();
        const sections=[[-.69,.13],[-.58,.2],[.32,.2],[.52,.15],[.7,.018]];
        const positions=[],indices=[];
        for(const [z,width]of sections)positions.push(-width,.09,z,width,.09,z,-width*.68,-.07,z,width*.68,-.07,z);
        for(let i=0;i<sections.length-1;i++){
            const a=i*4,b=a+4;
            for(const [p,q]of [[0,1],[0,2],[1,3],[2,3]])indices.push(a+p,b+p,a+q,a+q,b+p,b+q);
        }
        indices.push(0,2,1,1,2,3,16,17,18,17,19,18);
        const hull=new THREE.BufferGeometry();hull.setAttribute('position',new THREE.Float32BufferAttribute(positions,3));hull.setIndex(indices);hull.computeVertexNormals();
        const hullMaterial=navy.clone();hullMaterial.side=THREE.DoubleSide;materials.add(hullMaterial);mesh(group,hull,hullMaterial);
        box(group,[.35,.016,1.08],[0,.098,-.035],steel);
        for(let row=0;row<5;row++)for(let col=0;col<3;col++){
            const x=(col-1)*.108,z=.37-row*.165,surface=[teal,ivory,orange,red][(row+col)%4];
            box(group,[.098,.096,.154],[x,.154,z],surface);
            if(row<3)box(group,[.098,.085,.154],[x,.244,z],surface);
        }
        box(group,[.31,.26,.17],[0,.235,-.52],ivory);
        box(group,[.34,.07,.2],[0,.37,-.51],ivory);
        box(group,[.285,.033,.012],[0,.375,-.402],glass);
        for(const x of [-.176,.176])box(group,[.012,.033,.14],[x,.375,-.51],glass);
        box(group,[.065,.13,.055],[.09,.455,-.54],red);
        box(group,[.012,.2,.012],[-.055,.49,-.53],steel);
        box(group,[.13,.008,.01],[-.055,.56,-.53],steel);
        box(group,[.012,.11,.012],[0,.16,.59],ivory);
        return group;
    }
    function truck(){
        const group=new THREE.Group();
        box(group,[.28,.055,1.22],[0,.085,-.02],steel);
        box(group,[.32,.34,.87],[0,.29,-.19],teal);
        box(group,[.338,.025,.89],[0,.47,-.19],ivory);
        for(let z=-.59;z<.24;z+=.085)for(const x of [-.165,.165])box(group,[.009,.305,.012],[x,.29,z],steel);
        mesh(group,new THREE.BoxGeometry(.31,.31,.3),ivory,[0,.245,.455]);
        const roof=mesh(group,new THREE.SphereGeometry(.16,12,8),ivory,[0,.385,.43]);roof.scale.set(.97,.5,1.1);
        box(group,[.264,.105,.014],[0,.3,.613],glass);
        for(const x of [-.158,.158])box(group,[.012,.1,.17],[x,.3,.47],glass);
        box(group,[.224,.07,.014],[0,.16,.614],rubber);
        for(let y=.14;y<.185;y+=.015)box(group,[.21,.004,.017],[0,y,.621],steel);
        for(const x of [-.115,.115])box(group,[.05,.033,.019],[x,.145,.624],ivory);
        box(group,[.33,.035,.025],[0,.105,.622],steel);
        for(const x of [-.195,.195]){box(group,[.018,.06,.055],[x,.3,.55],navy);box(group,[.042,.009,.012],[x*.88,.28,.55],steel);}
        for(const z of [-.51,-.37,.12,.48])for(const x of [-.175,.175]){
            const wheel=mesh(group,new THREE.CylinderGeometry(.068,.068,.052,16),rubber,[x,.077,z]);wheel.rotation.z=Math.PI/2;
            const hub=mesh(group,new THREE.CylinderGeometry(.033,.033,.055,12),steel,[x,.077,z]);hub.rotation.z=Math.PI/2;
        }
        return group;
    }
    const unknown=new THREE.Group();mesh(unknown,new THREE.SphereGeometry(.075,12,8),steel);
    const templates={AIR:plane(),SEA:ship(),LAND:truck(),UNKNOWN:unknown};
    return {geometries,materials,create(type){const group=(templates[type]||templates.UNKNOWN).clone(true);group.scale.setScalar(.047);group.userData.sharedVehicle=true;return group;}};
}
