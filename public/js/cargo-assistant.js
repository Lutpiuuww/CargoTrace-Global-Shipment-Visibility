(() => {
    'use strict';
    const widget=document.createElement('div');widget.className='cargo-assistant';
    widget.innerHTML=`<button type="button" class="assistant-launcher" aria-label="Open shipment assistant" aria-controls="cargo-assistant-panel" aria-expanded="false" title="CargoTrace Assistant"><img src="/images/cargotrace-airbot-head.png" alt="" width="60" height="60"></button>
    <section id="cargo-assistant-panel" class="assistant-panel" role="dialog" aria-modal="false" aria-labelledby="assistant-title" hidden>
      <header class="assistant-header"><img src="/images/cargotrace-airbot-head.png" alt="" width="44" height="44"><div><h2 id="assistant-title">CargoTrace Assistant</h2><p>Shipment help, in your language</p></div><button type="button" class="assistant-close" aria-label="Close assistant">×</button></header>
      <div class="assistant-thread" role="log" aria-label="Assistant conversation" aria-live="polite" aria-relevant="additions text"></div>
      <div class="assistant-error" role="alert" hidden><p></p><button type="button" class="assistant-retry">Try again</button></div>
      <form class="assistant-composer"><label for="assistant-message">Your message</label><div class="assistant-input-row"><textarea id="assistant-message" name="message" rows="2" maxlength="1600" placeholder="Ask about a shipment or how to use CargoTrace…" required></textarea><button type="submit" class="assistant-send" aria-label="Send message"><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m3 4 18 8-18 8 3-8-3-8Zm3 8h15" stroke-linejoin="round"/></svg></button></div><div class="assistant-composer-meta"><button type="button" class="assistant-reset">New conversation</button><span class="assistant-counter" translate="no">0/1600</span></div><p class="assistant-disclosure">Uses Groq with your message and relevant shipment records. Check important details.</p></form>
    </section>`;
    document.body.append(widget);
    const launcher=widget.querySelector('.assistant-launcher'),panel=widget.querySelector('.assistant-panel'),thread=widget.querySelector('.assistant-thread'),form=widget.querySelector('form'),input=widget.querySelector('textarea'),send=widget.querySelector('.assistant-send'),errorBox=widget.querySelector('.assistant-error');
    const t=value=>window.CargoI18n?.t(value)||value;
    let history=[],controller=null,sequence=0,lastRequest=null;
    const currentShipment=()=>typeof state==='undefined'?null:state.shipment||(document.querySelector('.cargo-inspector')&&typeof activeInspectedShipmentId!=='undefined'?activeInspectedShipmentId:null);
    function intro(){
        const welcome=document.createElement('div');welcome.className='assistant-intro';
        welcome.innerHTML='<h3>What can I help you find?</h3><p>Ask about recorded shipment status, delays, maps or PDF summaries.</p><div class="assistant-prompts"><button type="button" data-assistant-prompt="How do I download a shipment summary PDF?">How do I download a PDF?</button><button type="button" data-assistant-prompt="Show a few of my accessible shipments that are in transit, with their last recorded updates.">Which shipments are in transit?</button><button type="button" data-assistant-prompt="Explain how to use the 2D map and the 3D globe in CargoTrace.">Help me use the map</button></div>';
        thread.replaceChildren(welcome);
    }
    function positionPanel(){
        if(panel.hidden)return;
        const anchor=launcher.getBoundingClientRect();
        const width=document.documentElement.clientWidth,height=window.innerHeight;
        panel.style.width=Math.min(410,width-24)+'px';
        const bounds=panel.getBoundingClientRect();
        panel.style.left=Math.max(12,Math.min(width-bounds.width-12,anchor.right-bounds.width))+'px';
        const above=anchor.top-bounds.height-12;
        panel.style.top=Math.max(12,Math.min(height-bounds.height-12,above>=12?above:anchor.bottom+12))+'px';
    }
    function open(){panel.hidden=false;positionPanel();launcher.setAttribute('aria-expanded','true');input.focus({preventScroll:true});}
    function close(){panel.hidden=true;launcher.setAttribute('aria-expanded','false');launcher.focus({preventScroll:true});}
    function bubble(role,message){
        const article=document.createElement('article');article.className='assistant-message '+role;
        article.setAttribute('translate','no');article.setAttribute('dir','auto');
        const label=document.createElement('span');label.className='sr-only';label.textContent=t(role==='user'?'You':'CargoTrace Assistant');
        const text=document.createElement('p');text.textContent=message;article.append(label,text);thread.append(article);return article;
    }
    function scroll(){thread.scrollTop=thread.scrollHeight;}
    function busy(value){send.disabled=value;input.setAttribute('aria-busy',String(value));}
    function showError(code){
        const message=code==='ASSISTANT_NOT_CONFIGURED'?'The assistant is not configured yet. Contact your administrator.':code==='ASSISTANT_CONFIGURATION'?'The assistant connection needs attention. Contact your administrator.':code==='ASSISTANT_BUSY'||code==='TOO_MANY_REQUESTS'?'The assistant is busy. Please wait a moment before retrying.':code==='NOT_FOUND'?'This shipment is unavailable or you do not have access.':code==='UNAUTHENTICATED'||code==='CSRF_TOKEN_MISMATCH'?'Your session has expired. Refresh the page and sign in again.':'The assistant could not respond. Please try again.';
        errorBox.querySelector('p').textContent=message;errorBox.hidden=false;
        errorBox.querySelector('button').disabled=['ASSISTANT_NOT_CONFIGURED','ASSISTANT_CONFIGURATION','UNAUTHENTICATED','CSRF_TOKEN_MISMATCH','NOT_FOUND'].includes(code);
    }
    async function submit(request,retry=false){
        if(controller)return;
        const current=++sequence;controller=new AbortController();lastRequest=request;errorBox.hidden=true;
        if(!retry){thread.querySelector('.assistant-intro')?.remove();bubble('user',request.display);}
        const pending=document.createElement('p');pending.className='assistant-pending';pending.setAttribute('role','status');pending.textContent='Preparing your answer…';thread.append(pending);busy(true);scroll();
        try{
            const response=await fetch('/api/assistant/chat',{method:'POST',credentials:'same-origin',signal:controller.signal,headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({message:request.message,language:window.CargoI18n?.language||'en',shipment_id:request.shipmentId||null,history:history.slice(-6)})});
            const payload=await response.json().catch(()=>({}));
            if(current!==sequence)return;
            if(!response.ok){showError(payload.code||'UNAVAILABLE');return;}
            if(typeof payload.data?.answer!=='string'){showError('UNAVAILABLE');return;}
            const answer=bubble('assistant',payload.data.answer);
            if(Array.isArray(payload.data.sources)&&payload.data.sources.length){
                const sources=document.createElement('div');sources.className='assistant-sources';sources.setAttribute('aria-label',t('Related shipments'));
                for(const source of payload.data.sources){
                    if(!Number.isSafeInteger(Number(source.id))||Number(source.id)<1)continue;
                    const link=document.createElement('a');link.href='/app?view=shipments&shipment='+encodeURIComponent(source.id);link.textContent=String(source.number);sources.append(link);
                }answer.append(sources);
            }
            const time=document.createElement('small');time.className='assistant-record-time';time.textContent=payload.data.kind==='shipment'?t('Recorded data checked at')+' '+new Intl.DateTimeFormat(window.CargoI18n?.locale||'en-GB',{hour:'2-digit',minute:'2-digit',timeZone:'UTC',timeZoneName:'short'}).format(new Date(payload.data.retrieved_at)):t('AI-generated guidance');answer.append(time);
            history.push({role:'user',content:request.message},{role:'assistant',content:payload.data.answer.slice(0,2000)});history=history.slice(-6);lastRequest=null;
        }catch(error){if(error.name!=='AbortError'&&current===sequence)showError('UNAVAILABLE');}
        finally{pending.remove();if(current===sequence){controller=null;busy(false);scroll();}}
    }
    let drag=null,suppressClick=false,customPosition=false;
    function moveLauncher(x,y,persist=false){
        const width=document.documentElement.clientWidth,height=window.innerHeight;
        const bounds=launcher.getBoundingClientRect();
        x=Math.max(12,Math.min(width-bounds.width-12,x));y=Math.max(12,Math.min(height-bounds.height-12,y));
        Object.assign(widget.style,{left:x+'px',top:y+'px',right:'auto',bottom:'auto'});customPosition=true;
        positionPanel();
        if(persist)try{localStorage.setItem('cargotrace-assistant-position',JSON.stringify({x:x/width,y:y/height}));}catch{}
    }
    try{
        const saved=JSON.parse(localStorage.getItem('cargotrace-assistant-position'));
        if(saved&&Number.isFinite(saved.x)&&Number.isFinite(saved.y))moveLauncher(saved.x*document.documentElement.clientWidth,saved.y*window.innerHeight);
    }catch{}
    launcher.setAttribute('aria-keyshortcuts','Alt+ArrowUp Alt+ArrowDown Alt+ArrowLeft Alt+ArrowRight Alt+Home');
    launcher.addEventListener('pointerdown',event=>{
        if(event.button!==0)return;
        const bounds=launcher.getBoundingClientRect();drag={id:event.pointerId,x:event.clientX,y:event.clientY,left:bounds.left,top:bounds.top,moved:false};
        suppressClick=false;launcher.setPointerCapture(event.pointerId);
    });
    launcher.addEventListener('pointermove',event=>{
        if(!drag||drag.id!==event.pointerId)return;
        const dx=event.clientX-drag.x,dy=event.clientY-drag.y;
        if(!drag.moved&&Math.hypot(dx,dy)<6)return;
        drag.moved=true;widget.classList.add('is-dragging');moveLauncher(drag.left+dx,drag.top+dy);
    });
    function endDrag(event){
        if(!drag||drag.id!==event.pointerId)return;
        suppressClick=drag.moved&&event.type!=='pointercancel';
        if(drag.moved){const bounds=launcher.getBoundingClientRect();moveLauncher(bounds.left,bounds.top,true);}
        drag=null;widget.classList.remove('is-dragging');
        if(launcher.hasPointerCapture(event.pointerId))launcher.releasePointerCapture(event.pointerId);
    }
    launcher.addEventListener('pointerup',endDrag);launcher.addEventListener('pointercancel',endDrag);
    launcher.addEventListener('keydown',event=>{
        if(event.key==='Enter'||event.key===' ')suppressClick=false;
        if(!event.altKey)return;
        const directions={ArrowLeft:[-24,0],ArrowRight:[24,0],ArrowUp:[0,-24],ArrowDown:[0,24]};
        if(event.key==='Home'){
            event.preventDefault();widget.removeAttribute('style');customPosition=false;
            try{localStorage.removeItem('cargotrace-assistant-position');}catch{}positionPanel();
        }else if(directions[event.key]){
            event.preventDefault();const bounds=launcher.getBoundingClientRect(),[x,y]=directions[event.key];moveLauncher(bounds.left+x,bounds.top+y,true);
        }
    });
    window.addEventListener('resize',()=>{if(customPosition){const bounds=launcher.getBoundingClientRect();moveLauncher(bounds.left,bounds.top);}positionPanel();});
    launcher.addEventListener('click',event=>{if(suppressClick){suppressClick=false;event.preventDefault();return;}panel.hidden?open():close();});
    widget.querySelector('.assistant-close').addEventListener('click',close);
    form.addEventListener('submit',event=>{event.preventDefault();const message=input.value.trim();if(!message||controller)return;input.value='';widget.querySelector('.assistant-counter').textContent='0/1600';submit({message,display:message,shipmentId:currentShipment()});});
    input.addEventListener('input',()=>widget.querySelector('.assistant-counter').textContent=input.value.length+'/1600');
    input.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing){event.preventDefault();form.requestSubmit();}});
    widget.querySelector('.assistant-reset').addEventListener('click',()=>{sequence++;controller?.abort();controller=null;history=[];lastRequest=null;input.value='';widget.querySelector('.assistant-counter').textContent='0/1600';errorBox.hidden=true;busy(false);intro();input.focus();});
    widget.querySelector('.assistant-retry').addEventListener('click',()=>{if(lastRequest)submit(lastRequest,true);});
    thread.addEventListener('click',event=>{const button=event.target.closest('[data-assistant-prompt]');if(button&&!controller)submit({message:button.dataset.assistantPrompt,display:button.textContent,shipmentId:currentShipment()});});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.hidden&&panel.contains(document.activeElement)){event.preventDefault();event.stopImmediatePropagation();close();}},true);
    intro();
})();
