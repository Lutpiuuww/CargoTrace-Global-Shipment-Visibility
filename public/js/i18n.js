(() => {
    'use strict';
    const catalog=window.CargoLocaleCatalog;
    const supported=new Map(catalog.languages);
    let language='en';
    const userId=(()=>{try{return JSON.parse(document.getElementById('shell')?.dataset.user||'{}').id||'guest';}catch{return 'guest';}})();
    const preference='cargotrace-language:'+userId;
    try{const stored=localStorage.getItem(preference)||localStorage.getItem('cargotrace-language');if(supported.has(stored))language=stored;}catch{}
    const originals=new WeakMap(), attributes=new WeakMap();let scheduled=false,observer=null,titleRecord=null;
    const localize=source=>{
        if(language==='en')return source;
        const index=catalog.languages.findIndex(([code])=>code===language)-1;
        const exact=catalog.rows[source]?.[index];if(exact)return exact;
        let match=source.match(/^(All|Air|Sea|Road|In transit|Delivered)\s*\((\d+)\)$/);
        if(match)return localize(match[1])+' ('+match[2]+')';
        match=source.match(/^(Air|Sea|Road):\s*(\d+)$/);if(match)return localize(match[1])+': '+match[2];
        match=source.match(/^(\d+) days$/);if(match)return template('days',match[1]);
        match=source.match(/^Explore delivery records \((\d+)\)$/);if(match)return template('records',match[1]);
        match=source.match(/^(\d+) on time out of (\d+) recorded deliveries$/);if(match)return template('deliveries',match[1],match[2]);
        match=source.match(/^Last (\d+) calendar days, including today · UTC · Based on recorded delivery events$/);if(match)return template('period',match[1]);
        match=source.match(/^Open global map \((\d+) shipments\)$/);if(match)return template('map',match[1]);
        match=source.match(/^Records refreshed at (.+)$/);if(match)return localize('Records refreshed at')+' '+match[1];
        match=source.match(/^Welcome, (.+)$/);if(match)return localize('Welcome,')+' '+match[1];
        match=source.match(/^(\d+) registered shipments$/);if(match)return match[1]+' '+localize('Shipments').toLocaleLowerCase(language);
        match=source.match(/^(\d+) shipments$/);if(match)return match[1]+' '+localize('Shipments').toLocaleLowerCase(language);
        match=source.match(/^(\d+) active exceptions$/);if(match)return match[1]+' '+localize('Exceptions').toLocaleLowerCase(language);
        match=source.match(/^(\d+) active exceptions in the loaded records\.$/);if(match)return match[1]+' '+localize('Exceptions').toLocaleLowerCase(language);
        return source;
    };
    const patterns={
        days:['{0} hari','{0} hari','{0} días','{0} jours','{0} Tage','{0} dias','{0} أيام','{0} 天','{0}日間'],
        records:['Lihat catatan pengiriman ({0})','Lihat rekod penghantaran ({0})','Ver registros de entrega ({0})','Voir les livraisons ({0})','Zustellnachweise ansehen ({0})','Ver registros de entrega ({0})','عرض سجلات التسليم ({0})','查看交付记录（{0}）','配達記録を表示（{0}）'],
        deliveries:['{0} tepat waktu dari {1} pengiriman tercatat','{0} tepat masa daripada {1} penghantaran direkodkan','{0} puntuales de {1} entregas registradas','{0} à l’heure sur {1} livraisons enregistrées','{0} pünktlich von {1} erfassten Zustellungen','{0} no prazo de {1} entregas registradas','{0} في الموعد من أصل {1} تسليمات مسجلة','{1} 次交付记录中有 {0} 次准时','記録された{1}件中{0}件が定刻配達'],
        period:['{0} hari kalender terakhir, termasuk hari ini · UTC · Berdasarkan kejadian pengiriman tercatat','{0} hari kalendar terakhir, termasuk hari ini · UTC · Berdasarkan rekod penghantaran','Últimos {0} días, incluido hoy · UTC · Basado en entregas registradas','{0} derniers jours, aujourd’hui inclus · UTC · Livraisons enregistrées','Letzte {0} Kalendertage einschließlich heute · UTC · Erfasste Zustellereignisse','Últimos {0} dias, incluindo hoje · UTC · Entregas registradas','آخر {0} يومًا بما فيها اليوم · UTC · حسب أحداث التسليم المسجلة','最近 {0} 天（含今天）· UTC · 基于交付记录','本日を含む過去{0}日間 · UTC · 配達記録に基づく'],
        map:['Buka peta global ({0} pengiriman)','Buka peta global ({0} penghantaran)','Abrir mapa global ({0} envíos)','Ouvrir la carte mondiale ({0} expéditions)','Weltkarte öffnen ({0} Sendungen)','Abrir mapa global ({0} remessas)','فتح خريطة العالم ({0} شحنة)','打开全球地图（{0} 票货运）','世界地図を開く（{0}件）']
    };
    function template(key,...values){const index=catalog.languages.findIndex(([code])=>code===language)-1;return patterns[key][index].replace(/\{(\d+)\}/g,(_,i)=>values[Number(i)]??'');}
    function translated(source){const match=source.match(/^(\s*)([\s\S]*?)(\s*)$/);return match[1]+localize(match[2])+match[3];}
    function shouldSkip(element){return !element||element.closest('script,style,svg,canvas,pre,code,[translate="no"],[data-no-translate],#sidebar-name,#avatar');}
    function apply(){
        scheduled=false;if(!document.body)return;
        observer?.disconnect();
        document.documentElement.lang=language;document.documentElement.dir=language==='ar'?'rtl':'ltr';
        const walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);
        let node;while((node=walker.nextNode())){
            if(shouldSkip(node.parentElement)||!node.nodeValue.trim())continue;
            let record=originals.get(node);if(!record||record.output!==node.nodeValue)record={source:node.nodeValue};
            record.output=translated(record.source);if(node.nodeValue!==record.output)node.nodeValue=record.output;originals.set(node,record);
        }
        document.querySelectorAll('[placeholder],[aria-label],[title],[alt],[data-label]').forEach(element=>{
            if(shouldSkip(element)&&element.tagName!=='CANVAS')return;const stored=attributes.get(element)||{};
            for(const name of ['placeholder','aria-label','title','alt','data-label']){
                const current=element.getAttribute(name);if(current==null)continue;
                let record=stored[name];if(!record||record.output!==current)record={source:current};record.output=translated(record.source);
                if(current!==record.output)element.setAttribute(name,record.output);stored[name]=record;
            }attributes.set(element,stored);
        });
        if(!titleRecord||titleRecord.output!==document.title)titleRecord={source:document.title};
        const title=titleRecord.source.split(' · CargoTrace');titleRecord.output=title.length>1?localize(title[0])+' · CargoTrace':titleRecord.source;document.title=titleRecord.output;
        document.querySelectorAll('[data-language-select]').forEach(select=>select.setAttribute('aria-label',localize('Language')));
        observer?.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['placeholder','aria-label','title','alt']});
    }
    function schedule(){if(!scheduled){scheduled=true;requestAnimationFrame(apply);}}
    function change(code){
        if(!supported.has(code))return;
        document.dispatchEvent(new CustomEvent('cargotrace:before-language-change'));
        language=code;
        try{localStorage.setItem(preference,code);localStorage.setItem('cargotrace-language',code);}catch{}
        document.querySelectorAll('[data-language-select]').forEach(select=>select.value=code);
        const clock=document.getElementById('clock');if(clock)clock.textContent=new Intl.DateTimeFormat(window.CargoI18n.locale,{dateStyle:'medium',timeStyle:'short'}).format(new Date());
        apply();document.dispatchEvent(new CustomEvent('cargotrace:language-changed',{detail:{language:code}}));
        // Keep active forms, map orientation and unsaved input intact when changing language.
        if(typeof state!=='undefined'&&typeof render==='function'&&!document.querySelector('#content form')&&state.view!=='map')render();
    }
    window.CargoI18n={t:localize,get language(){return language;},get locale(){return language==='en'?'en-GB':language==='zh'?'zh-CN':language==='pt'?'pt-BR':language;},change,apply};
    document.addEventListener('DOMContentLoaded',()=>{
        document.querySelectorAll('[data-language-select]').forEach(select=>{
            for(const [code,name]of catalog.languages){const option=document.createElement('option');option.value=code;option.textContent=name;option.lang=code;option.setAttribute('translate','no');select.append(option);}
            select.value=language;select.addEventListener('change',()=>change(select.value));
        });
        observer=new MutationObserver(schedule);apply();
    });
})();
