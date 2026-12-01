/* Shared interaction behavior for the global workspace. */
(() => {
    'use strict';
    const allowedViews = new Set(['dashboard', 'shipments', 'map', 'exceptions', 'notifications', 'carriers', 'locations', 'users', 'settings', 'audits', 'dashboard-detail']);
    const pageObserver = new MutationObserver(() => {
        const heading = content.querySelector('.page-head h1, h1');
        if (heading) document.title = heading.textContent + ' · CargoTrace';
        const form = content.querySelector('#shipment-form');
        if (form && !form.querySelector('.timezone-hint')) {
            const hint = document.createElement('p'); hint.className='muted timezone-hint';
            hint.textContent='Enter schedule times in your device timezone ('+Intl.DateTimeFormat().resolvedOptions().timeZone+'). Saved times are converted to UTC.';
            form.prepend(hint);
        }
    });
    pageObserver.observe(content,{childList:true});
    let restoring = false;
    let renderSequence = 0;
    const navigation = document.querySelector('.nav');
    const secondary = [...document.querySelectorAll('.nav-item')].filter(item => ['carriers','locations','users','settings','audits'].includes(item.dataset.view));
    if (secondary.length) {
        const more = document.createElement('details');
        more.className = 'nav-more';
        const label = document.createElement('summary');
        label.textContent = admin ? 'Administration' : 'Workspace tools';
        const menu = document.createElement('div');
        menu.className = 'nav-more-menu';
        secondary.forEach(item => menu.append(item));
        more.append(label, menu); navigation.append(more);
        menu.addEventListener('click', () => { more.open = false; });
        document.addEventListener('keydown', event => { if(event.key==='Escape' && more.open) {more.open=false;label.focus();} });
        document.addEventListener('click', event => {if(!more.contains(event.target))more.open=false;});
    }
    if (navigation) {
        const primaryNavigation = document.createElement('div');
        primaryNavigation.className = 'nav-primary';
        for (const item of [...navigation.children]) {
            if (!item.classList.contains('nav-more')) primaryNavigation.append(item);
        }
        navigation.prepend(primaryNavigation);
    }
    content.addEventListener('click', event => { if(event.target.closest('[data-reset-filters]')) { state.filters={}; state.page=1; render(); } });
    const originalRender = render;
    render = async function () {
        const sequence = ++renderSequence;
        content.setAttribute('aria-busy', 'true');
        const snapshot = {view: state.view, shipment: state.shipment, exception: state.exception, audit: state.audit, dashboardDetail: state.dashboardDetail, page: state.page, filters: {...state.filters}};
        if (!restoring) {
            const query = new URLSearchParams({view: state.view});
            for (const key of ['shipment', 'exception', 'audit', 'dashboardDetail']) if (state[key]) query.set(key, state[key]);
            if (state.page > 1) query.set('page', state.page);
            for (const [key, value] of Object.entries(state.filters)) if (value) query.set('filter.' + key, value);
            const url = '/app?' + query;
            if (location.pathname + location.search !== url) history.pushState(snapshot, '', url);
            else history.replaceState(snapshot, '', url);
        }
        await originalRender();
        if (sequence !== renderSequence) return;
        content.setAttribute('aria-busy', 'false');
        document.querySelectorAll('.nav-item').forEach(item => {
            if (item.dataset.view === state.view) item.setAttribute('aria-current', 'page');
            else item.removeAttribute('aria-current');
        });
        const heading = content.querySelector('h1') || content.querySelector('h2');
        document.title = (heading?.textContent || 'Workspace') + ' · CargoTrace';
        if (heading) { heading.tabIndex = -1; heading.focus({preventScroll: true}); }
        const feed = content.querySelector('.notification-list');
        if (state.view === 'notifications' && feed) {
            const controls = document.createElement('div'); controls.className='button-row notification-filters';
            for (const unread of [false,true]) {
                const button = document.createElement('button'); button.type='button'; button.className='button small-button';
                button.textContent=unread?'Unread on this page':'All on this page'; button.setAttribute('aria-pressed',String(!unread));
                button.addEventListener('click',()=>{
                    controls.querySelectorAll('button').forEach(item=>item.setAttribute('aria-pressed',String(item===button)));
                    feed.querySelectorAll('.notification-item').forEach(item=>item.hidden=unread&&!item.classList.contains('unread'));
                });
                controls.append(button);
            }
            feed.before(controls);
        }
        const snapshots = content.querySelector('.audit-snapshots');
        if (snapshots) {
            try {
                const blocks = [...snapshots.querySelectorAll('pre')];
                const before = JSON.parse(blocks[0].textContent === 'Unavailable' ? '{}' : blocks[0].textContent) || {};
                const after = JSON.parse(blocks[1].textContent === 'Unavailable' ? '{}' : blocks[1].textContent) || {};
                const keys = [...new Set([...Object.keys(before),...Object.keys(after)])].filter(key => JSON.stringify(before[key]) !== JSON.stringify(after[key]));
                const summary = document.createElement('section');
                summary.innerHTML = '<h2>Changed fields</h2>' + (keys.length ? keys.map(key => '<div class="audit-change"><strong>'+e(key.replaceAll('_',' '))+'</strong><span>'+e(JSON.stringify(before[key])??'—')+'</span><span>'+e(JSON.stringify(after[key])??'—')+'</span></div>').join('') : '<p>No field differences recorded.</p>');
                const technical = document.createElement('details');
                const label = document.createElement('summary'); label.textContent = 'Technical record';
                snapshots.before(summary, technical); technical.append(label,snapshots);
            } catch (_) { /* Legacy snapshots remain readable even when they are not JSON objects. */ }
        }
        const status = content.querySelector('#status-form');
        if (status) {
            const stages = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
            const index = stages.indexOf(visibleDetailStatus);
            const next = stages[index + 1];
            status.querySelectorAll('select[name="status"] option').forEach(option => { option.disabled = option.value !== next; option.hidden = option.value !== next; });
            if (next) status.elements.status.value = next;
            else { status.innerHTML = '<p class="notice success">This shipment has completed its journey.</p>'; }
        }
        const filter = content.querySelector('#shipment-filter');
        if (filter && state.filters.sort) filter.elements.sort.value = state.filters.sort;
        content.querySelectorAll('table.data-table').forEach(table => {
            table.setAttribute('aria-label', heading?.textContent || 'Records');
            table.querySelectorAll('th').forEach(th => th.scope = 'col');
        });
    };

    function restore(saved) {
        const params = new URLSearchParams(location.search);
        if (saved) Object.assign(state, saved);
        else {
            const requested = params.get('view');
            state.view = allowedViews.has(requested) ? requested : 'dashboard';
            for (const key of ['shipment', 'exception', 'audit']) state[key] = /^\d+$/.test(params.get(key) || '') ? params.get(key) : null;
            state.dashboardDetail = params.get('dashboardDetail');
            state.page = Math.max(1, Number(params.get('page')) || 1);
            state.filters = Object.fromEntries([...params].filter(([key]) => key.startsWith('filter.')).map(([key,value]) => [key.slice(7),value]));
        }
        if (!staff && ['exceptions','carriers','locations','users','settings','audits'].includes(state.view)) state.view = 'dashboard';
        if (!admin && ['users','audits'].includes(state.view)) state.view = 'dashboard';
        restoring = true;
        Promise.resolve(render()).finally(() => { restoring = false; });
    }
    window.addEventListener('popstate', event => restore(event.state));
    document.addEventListener('DOMContentLoaded', () => {
        if (location.search) restore(null);
        else render();
    }, {once:true});
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !content.contains(form) || form.id === 'shipment-filter') return;
        if (form.dataset.submitting === 'true') { event.preventDefault(); event.stopImmediatePropagation(); return; }
        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
        form.querySelector('.saving-status')?.remove();
        const saving = document.createElement('p'); saving.className='saving-status'; saving.setAttribute('role','status'); saving.textContent='Saving your changes…'; form.append(saving);
        form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
        form.querySelectorAll('.field-error').forEach(error => error.remove());
        const buttons = [...form.querySelectorAll('button[type="submit"],button:not([type])')];
        buttons.forEach(button => button.disabled = true);
        const observer = new MutationObserver(() => {
            const error = form.querySelector('.notice.error');
            if (!error) return;
            form.dataset.submitting = 'false'; form.removeAttribute('aria-busy'); buttons.forEach(button => button.disabled = false);
            saving.remove();
            error.tabIndex = -1; error.focus(); observer.disconnect();
        });
        observer.observe(form, {childList:true,subtree:true});
        // Detached forms are cleaned up after navigation; the observer never outlives a request screen.
        const cleanup = new MutationObserver(() => { if (!form.isConnected) { observer.disconnect(); cleanup.disconnect(); } });
        cleanup.observe(content, {childList:true});
    }, true);
})();
