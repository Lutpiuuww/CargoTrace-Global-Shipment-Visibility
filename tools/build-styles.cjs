const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const files = ['cargotrace.css','operations.css','experience.css','workspace.css','customer-premium.css','mega-design.css','global-release.css','premium-experience.css','global-map-3d.css','cargo-assistant.css','brand-finish.css'];
const bundle = files.map(file => '/* Source: '+file+' */\n'+fs.readFileSync(path.join(root,'public/css',file),'utf8')).join('\n');
fs.writeFileSync(path.join(root,'public/css/cargotrace-bundle.css'),bundle);
console.log('Built workspace CSS bundle ('+Buffer.byteLength(bundle)+' bytes).');
