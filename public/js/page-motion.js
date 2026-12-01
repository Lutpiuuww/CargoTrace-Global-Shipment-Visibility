(() => {
    'use strict';
    const {gsap, ScrollTrigger, Motion, Lenis} = window;
    if (!gsap || !ScrollTrigger || !Motion?.animate || !Lenis) return;
    gsap.registerPlugin(ScrollTrigger);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const compact = matchMedia('(max-width: 900px), (hover: none) and (pointer: coarse)');
    const card = '.panel,.booking-panel,.login-panel,.chart-panel,.summary-card,.kpi-card,.metric,.client-stat,.ops-map-card,.customer-journey-panel,.customer-showcase-panel,.client-updates,.client-guide,.booking-order-row,.insight-panel';
    const heading = 'h1,h2,h3,h4,h5,h6';
    const selector = heading + ',' + card;
    const nativeScroll = '.leaflet-container,.globe-stage,canvas,dialog,[role="dialog"],.assistant-thread,textarea,select,video,[data-lenis-prevent]';
    let stop;

    function start() {
        let lenis = null;
        let tick = null;
        if (!compact.matches) {
            lenis = new Lenis({
                autoRaf: false, smoothWheel: true, syncTouch: false, lerp: .17,
                allowNestedScroll: true,
                prevent: el => el.matches(nativeScroll) || document.body.inert ||
                    getComputedStyle(document.body).overflowY === 'hidden'
            });
            tick = seconds => lenis.raf(seconds * 1000);
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(tick);
        }

        const records = new Map();
        const activeTitles = new Set();
        const pending = new Set();
        let frame = 0;
        function revealTitle(el) {
            // Keep the actual translated text nodes so the locale catalog retains its original phrases.
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            const nodes = [];
            while (walker.nextNode()) {
                const node = walker.currentNode;
                if (node.data.trim() && !node.parentElement.closest('button,input,svg,.sr-only,[aria-hidden="true"]')) nodes.push(node);
            }
            const words = [], originals = [];
            for (const node of nodes) {
                const wrapper = document.createElement('span');
                wrapper.dataset.noTranslate = '';
                const value = node.data;
                const cjk = /[\u3000-\u30ff\u3400-\u9fff]/.test(value);
                const chunks = cjk && Intl.Segmenter
                    ? Array.from(new Intl.Segmenter(document.documentElement.lang, {granularity:'word'}).segment(value), item => item.segment)
                    : value.split(/(\s+)/);
                for (const chunk of chunks) {
                    if (!chunk.trim()) { wrapper.append(chunk); continue; }
                    const word = document.createElement('span');
                    word.style.display = 'inline-block';
                    word.textContent = chunk;
                    wrapper.append(word);
                    words.push(word);
                }
                node.replaceWith(wrapper);
                originals.push([wrapper, node]);
            }
            if (!words.length) return;
            let tween;
            const finish = () => {
                tween?.kill();
                for (const [wrapper, node] of originals) wrapper.replaceWith(node);
                activeTitles.delete(finish);
            };
            activeTitles.add(finish);
            tween = gsap.from(words, {opacity:0, y:7, duration:.34, stagger:Math.min(.045,.32 / words.length), ease:'power2.out', onComplete:finish});
        }

        const cards = new IntersectionObserver(entries => {
            for (const {target, isIntersecting} of entries) {
                const record = records.get(target);
                if (!record || !isIntersecting) continue;
                cards.unobserve(target);
                record.enter = Motion.animate(target, {opacity:[.65,1], translate:['0 8px','0 0px']}, {duration:.32, ease:'easeOut'});
                record.enter.then(() => record.enter?.cancel());
            }
        });
        function track(el) {
            if (!el.isConnected || records.has(el) || el.closest('.leaflet-pane,.page-skeleton')) return;
            if (compact.matches && el.matches(heading) && !el.matches('h1,h2')) return;
            const record = {};
            records.set(el, record);
            if (el.matches(heading)) {
                record.trigger = ScrollTrigger.create({trigger:el, start:'top 98%', once:true, onEnter:() => {
                    if (el.getClientRects().length) revealTitle(el);
                }});
            } else {
                cards.observe(el);
                if (!compact.matches && !el.matches('.ops-map-card') && !el.querySelector('.leaflet-container,canvas,video')) {
                    record.offHover = Motion.hover(el, () => {
                        const lift = Motion.animate(el, {y:-2}, {duration:.16});
                        record.hover = lift;
                        return () => {
                            lift.stop();
                            const settle = Motion.animate(el, {y:0}, {duration:.18});
                            record.hover = settle;
                            settle.then(() => settle.cancel());
                        };
                    });
                }
            }
        }
        function release(record) {
            record.trigger?.kill();
            record.offHover?.();
            record.enter?.cancel();
            record.hover?.cancel();
        }
        function scan() {
            frame = 0;
            for (const [el, record] of records) {
                if (!el.isConnected) { cards.unobserve(el); release(record); records.delete(el); }
            }
            for (const el of pending) {
                if (!el.isConnected) continue;
                if (el.matches(selector)) track(el);
                el.querySelectorAll(selector).forEach(track);
            }
            pending.clear();
            ScrollTrigger.refresh();
        }
        const observer = new MutationObserver(changes => {
            let dirty = false;
            for (const change of changes) {
                if (change.target.closest?.('.leaflet-container,[data-no-translate]')) continue;
                for (const el of change.addedNodes) {
                    if (el.nodeType === 1 && !el.hasAttribute('data-no-translate') && (el.matches(selector) || el.querySelector(selector))) {
                        pending.add(el); dirty = true;
                    }
                }
                for (const el of change.removedNodes) {
                    if (el.nodeType === 1 && (records.has(el) || el.querySelector(selector))) dirty = true;
                }
            }
            if (dirty && !frame) frame = requestAnimationFrame(scan);
        });
        pending.add(document.body);
        scan();
        observer.observe(document.body, {childList:true, subtree:true});
        const finishTitles = () => { for (const finish of [...activeTitles]) finish(); };
        document.addEventListener('cargotrace:before-language-change', finishTitles);
        return () => {
            observer.disconnect();
            cancelAnimationFrame(frame);
            cards.disconnect();
            finishTitles();
            records.forEach(release);
            if (tick) gsap.ticker.remove(tick);
            lenis?.destroy();
            document.removeEventListener('cargotrace:before-language-change', finishTitles);
        };
    }
    function configure() {
        stop?.();
        stop = reduced.matches ? null : start();
    }
    // Let the first localization pass finish before animating any text.
    if (document.readyState === 'loading' || document.readyState === 'interactive') {
        document.addEventListener('DOMContentLoaded', configure, {once:true});
    } else configure();
    reduced.addEventListener('change', configure);
    compact.addEventListener('change', configure);
})();
