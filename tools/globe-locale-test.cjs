const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const {pathToFileURL}=require('node:url');
const root=path.resolve(__dirname,'..');
(async()=>{
    const geo=await import(pathToFileURL(path.join(root,'public/js/globe-geometry.mjs')));
    const close=(actual,expected)=>assert.ok(Math.abs(actual-expected)<1e-6,`${actual} differs from ${expected}`);
    assert.equal(geo.validCoordinate([null,0]),false);assert.equal(geo.validCoordinate([91,0]),false);assert.equal(geo.validCoordinate([0,181]),false);assert.equal(geo.validCoordinate([0,0]),true);
    close(geo.interpolateRoute([[0,0],[0,90]],.5)[1],45);
    close(Math.abs(geo.interpolateRoute([[0,170],[0,-170]],.5)[1]),180);
    close(geo.interpolateRoute([[0,0],[0,10],[0,90]],.5)[1],45);
    close(geo.interpolateRoute([[10,20],[10,20]],.5)[0],10);
    assert.ok(geo.interpolateRoute([[0,0],[0,180]],.5).every(Number.isFinite));
    close(geo.interpolateRoute([[0,0],[0,90]],-3)[1],0);close(geo.interpolateRoute([[0,0],[0,90]],4)[1],90);
    close(geo.nearestProgress([[0,0],[0,90]],[0,45]),.5);
    assert.equal(geo.interpolateRoute([],0),null);
    const parent={closest(){return null;}};
    const nodes=[{parentElement:parent,nodeValue:' Overview '},{parentElement:parent,nodeValue:'CT-SEA-01'},{parentElement:parent,nodeValue:'Catatan asli dari pelanggan'}];
    const document={body:{},documentElement:{},title:'Global map · CargoTrace',getElementById(){return null;},querySelectorAll(){return [];},createTreeWalker(){let i=0;return {nextNode(){return nodes[i++]||null;}};},addEventListener(){},dispatchEvent(){}};
    const storage=new Map();
    const context=vm.createContext({window:{},document,NodeFilter:{SHOW_TEXT:4},MutationObserver:class{disconnect(){}observe(){}},CustomEvent:class{},requestAnimationFrame(){},setTimeout(){},localStorage:{getItem:key=>storage.get(key),setItem:(key,value)=>storage.set(key,value)}});
    for(const file of ['locale-catalog.js','i18n.js'])vm.runInContext(fs.readFileSync(path.join(root,'public/js',file),'utf8'),context);
    const {CargoI18n:i18n,CargoLocaleCatalog:catalog}=context.window;
    assert.equal(catalog.languages.length,10);
    for(const [source,translations] of Object.entries(catalog.rows)){assert.equal(translations.length,9,source);assert.ok(translations.every(item=>typeof item==='string'&&item.trim()),source);}
    for(const [language]of catalog.languages){i18n.change(language);assert.equal(document.documentElement.lang,language);if(language!=='en')assert.notEqual(i18n.t('Shipments'),'Shipments');assert.equal(i18n.t('Unknown technical phrase'),'Unknown technical phrase');}
    i18n.change('id');assert.equal(nodes[0].nodeValue,' Ringkasan ');assert.equal(i18n.t('All (12)'),'Semua (12)');assert.equal(i18n.t('7 days'),'7 hari');assert.equal(i18n.t('7 on time out of 9 recorded deliveries'),'7 tepat waktu dari 9 pengiriman tercatat');
    assert.equal(nodes[1].nodeValue,'CT-SEA-01');assert.equal(nodes[2].nodeValue,'Catatan asli dari pelanggan');
    i18n.change('ar');assert.equal(document.documentElement.dir,'rtl');
    i18n.change('en');assert.equal(nodes[0].nodeValue,' Overview ');assert.equal(document.title,'Global map · CargoTrace');assert.equal(document.documentElement.dir,'ltr');
    i18n.change('not-a-language');assert.equal(i18n.language,'en');
    assert.equal(storage.get('cargotrace-language:guest'),'en');
    const luminance=hex=>{const rgb=hex.match(/[a-f0-9]{2}/gi).map(channel=>parseInt(channel,16)/255).map(n=>n<=.04045?n/12.92:((n+.055)/1.055)**2.4);return rgb[0]*.2126+rgb[1]*.7152+rgb[2]*.0722;};
    for(const [foreground,background]of [['e2eef1','0c2631'],['ffffff','143c49'],['48656c','ffffff'],['345760','ffffff'],['0c313a','ffffff']]){
        const values=[luminance(foreground),luminance(background)].sort((a,b)=>b-a);
        assert.ok((values[0]+.05)/(values[1]+.05)>=4.5,`${foreground}/${background} text contrast`);
    }
    console.log(`Globe geometry and 10-language checks passed (${Object.keys(catalog.rows).length} phrases per translated locale): antimeridian, route distance, invalid coordinates, reversible DOM text, RTL, fallbacks and stored preferences.`);
})().catch(error=>{console.error(error);process.exitCode=1;});
