(() => {
    'use strict';
    document.querySelectorAll('.password-toggle').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) return;
        button.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            button.querySelector('[data-eye-slash]')?.toggleAttribute('hidden', !visible);
        });
    });
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const connection = navigator.connection;
    const constrained = connection?.saveData || /(^|-)2g$/.test(connection?.effectiveType || '');

    function createEntryEarthPainter(canvas, image) {
        const lowPower = (navigator.deviceMemory && navigator.deviceMemory <= 4) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4);
        const compact = canvas.clientWidth < 400;
        const maxSize = constrained ? 300 : compact ? (lowPower ? 340 : 380) : (lowPower ? 540 : 600);
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 1.5);
        const size = Math.min(maxSize, Math.max(256, Math.ceil(canvas.clientWidth * pixelRatio)));
        canvas.width = canvas.height = size;
        const context = canvas.getContext('2d');
        if (!context) return null;
        const source = document.createElement('canvas');
        source.width = image.naturalWidth;
        source.height = image.naturalHeight;
        const sourceContext = source.getContext('2d', { willReadFrequently: true });
        if (!sourceContext) return null;
        sourceContext.drawImage(image, 0, 0);
        const pixels = sourceContext.getImageData(0, 0, source.width, source.height).data;
        const frame = context.createImageData(size, size);
        const output = frame.data;
        const capacity = size * size;
        const targetPositions = new Uint32Array(capacity);
        const sourceColumns = new Float32Array(capacity);
        const sourceRows = new Uint32Array(capacity);
        const shading = new Float32Array(capacity);
        let count = 0;
        const centerLat = 0.18;
        const centerLon = 1.18;
        const sinLat = Math.sin(centerLat);
        const cosLat = Math.cos(centerLat);
        const radius = size / 2;
        for (let y = 0; y < size; y++) {
            const north = (radius - y - 0.5) / radius;
            for (let x = 0; x < size; x++) {
                const east = (x + 0.5 - radius) / radius;
                const distance = east * east + north * north;
                if (distance >= 1) continue;
                const front = Math.sqrt(1 - distance);
                const latitude = Math.asin(north * cosLat + front * sinLat);
                const longitude = centerLon + Math.atan2(east, front * cosLat - north * sinLat);
                const u = ((longitude / (2 * Math.PI) + 0.5) * source.width + source.width) % source.width;
                const v = (0.5 - latitude / Math.PI) * source.height;
                const light = Math.max(0.22, 0.54 + 0.46 * (-0.34 * east + 0.42 * north + 0.84 * front));
                targetPositions[count] = (y * size + x) * 4;
                sourceColumns[count] = u;
                sourceRows[count] = Math.min(source.height - 1, Math.floor(v)) * source.width;
                shading[count] = light;
                count++;
            }
        }
        return angle => {
            const shift = angle * source.width / (2 * Math.PI);
            for (let i = 0; i < count; i++) {
                let column = sourceColumns[i] + shift;
                if (column >= source.width) column -= source.width;
                const firstColumn = Math.floor(column);
                const blend = column - firstColumn;
                const from = (sourceRows[i] + firstColumn) * 4;
                const nextColumn = firstColumn + 1 === source.width ? 0 : firstColumn + 1;
                const next = (sourceRows[i] + nextColumn) * 4;
                const to = targetPositions[i];
                const light = shading[i];
                output[to] = (pixels[from] + (pixels[next] - pixels[from]) * blend) * light;
                output[to + 1] = (pixels[from + 1] + (pixels[next + 1] - pixels[from + 1]) * blend) * light;
                output[to + 2] = (pixels[from + 2] + (pixels[next + 2] - pixels[from + 2]) * blend) * light;
                output[to + 3] = 255;
            }
            context.putImageData(frame, 0, 0);
        };
    }

    function opening() {
        if (document.body.classList.contains('login-body')) {
            try { sessionStorage.removeItem('cargotrace-entry-v2'); } catch (_) { /* Storage may be disabled. */ }
        }
        if (!document.getElementById('shell') || reducedMotion.matches) return;
        let seen = false;
        try { seen = sessionStorage.getItem('cargotrace-entry-v2') === 'seen'; } catch (_) { /* Storage may be disabled. */ }
        if (seen) return;
        const overlay = document.createElement('div');
        overlay.className = 'globe-entry';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Entering CargoTrace');
        overlay.innerHTML = `<div class="globe-entry-earth" aria-hidden="true">
            <svg class="entry-wireframe" viewBox="0 0 600 600" focusable="false">
                <circle cx="300" cy="300" r="297"/><ellipse cx="300" cy="300" rx="126" ry="297"/>
                <ellipse cx="300" cy="300" rx="222" ry="297"/><path d="M17 300H583 M56 190Q300 276 544 190 M56 410Q300 324 544 410"/>
            </svg><canvas></canvas>
            <svg class="entry-routes" viewBox="0 0 600 600" focusable="false">
                <path class="entry-route entry-route-air" d="M115 260 C195 160 355 145 487 242"/>
                <path class="entry-route entry-route-sea" d="M120 410 C220 485 381 470 477 352"/>
                <path class="entry-route entry-route-land" d="M218 313 C274 281 337 282 385 315"/>
                <g class="entry-marker entry-marker-air"><circle r="14"/><path d="M-9 0H9M-2 0l-6-5M-2 0l-6 5M8 0l-4-2M8 0l-4 2"/><animateMotion dur="5.8s" repeatCount="indefinite" path="M115 260 C195 160 355 145 487 242"/></g>
                <g class="entry-marker entry-marker-sea"><circle r="14"/><path d="M-10 0H10L7 6H-7ZM-4 0v-5H4v5"/><animateMotion dur="7s" repeatCount="indefinite" path="M120 410 C220 485 381 470 477 352"/></g>
                <g class="entry-marker entry-marker-land"><circle r="14"/><path d="M-10-5H3v9H-10ZM3-2H8L10 1v3H3ZM-6 5h1M6 5h1"/><animateMotion dur="4.8s" repeatCount="indefinite" path="M218 313 C274 281 337 282 385 315"/></g>
            </svg></div><div class="globe-entry-copy"><span>CargoTrace</span><p>Every shipment, connected.</p></div><button type="button" class="entry-skip">Skip introduction</button>`;
        document.body.append(overlay);
        const shell = document.getElementById('shell');
        const previousFocus = document.activeElement;
        shell.inert = true;
        document.body.classList.add('entry-active');
        let exitTimer;
        let timer;
        let frameId = 0;
        let finished = false;
        const earthImage = new Image();
        earthImage.decoding = 'async';
        earthImage.onload = () => {
            if (finished) return;
            const render = createEntryEarthPainter(overlay.querySelector('canvas'), earthImage);
            if (!render) return;
            render(0);
            const canvas = overlay.querySelector('canvas');
            canvas.classList.add('is-ready');
            canvas.parentElement.classList.add('is-ready');
            const started = performance.now();
            let previousFrame = started;
            let frameInterval = constrained ? 95 : 33;
            const step = now => {
                if (finished || document.hidden) return;
                if (now - previousFrame >= frameInterval) {
                    previousFrame = now;
                    const progress = Math.min((now - started) / 2100, 1);
                    const eased = progress * progress * (3 - 2 * progress);
                    const beforeRender = performance.now();
                    render(eased * .19);
                    frameInterval = constrained ? 95 : Math.max(33, Math.min(70, (performance.now() - beforeRender) * 1.8));
                }
                if (now - started < 2100) frameId = requestAnimationFrame(step);
            };
            frameId = requestAnimationFrame(step);
        };
        earthImage.src = '/images/earth-surface.webp';
        const close = event => {
            if (finished) return;
            finished = true;
            clearTimeout(exitTimer);
            clearTimeout(timer);
            cancelAnimationFrame(frameId);
            shell.inert = false;
            overlay.remove();
            document.body.classList.remove('entry-active');
            document.removeEventListener('keydown', keyboard);
            reducedMotion.removeEventListener('change', close);
            try { sessionStorage.setItem('cargotrace-entry-v2', 'seen'); } catch (_) { /* Continue without storage. */ }
            if (previousFocus instanceof HTMLElement && previousFocus !== document.body) previousFocus.focus();
            else document.getElementById('content')?.focus({ preventScroll: true });
            document.dispatchEvent(new Event('cargotrace:entered'));
            unlockAudio(event);
        };
        const keyboard = event => {
            if (event.key === 'Escape') close();
            if (event.key === 'Tab') { event.preventDefault(); overlay.querySelector('button').focus(); }
        };
        document.addEventListener('keydown', keyboard);
        reducedMotion.addEventListener('change', close);
        overlay.querySelector('button').onclick = close;
        overlay.querySelector('button').focus({ preventScroll: true });
        const duration = constrained ? 1200 : 2400;
        exitTimer = setTimeout(() => overlay.classList.add('is-exiting'), duration - 350);
        timer = setTimeout(close, duration);
    }

    const initialized = new WeakSet();
    const activeVideos = new Set();
    const playbackAttempts = new WeakMap();
    function pauseVideo(video) {
        playbackAttempts.set(video, (playbackAttempts.get(video) || 0) + 1);
        video.pause();
    }
    function playWithSound(video) {
        const attempt = (playbackAttempts.get(video) || 0) + 1;
        playbackAttempts.set(video, attempt);
        video.muted = false;
        video.volume = 1;
        video.play().then(() => {
            if (playbackAttempts.get(video) === attempt) delete video.dataset.waitingForAudio;
        }).catch(error => {
            if (playbackAttempts.get(video) !== attempt || !video.isConnected || document.hidden) return;
            if (error.name !== 'NotAllowedError') {
                return;
            }
            video.muted = true;
            video.dataset.waitingForAudio = 'true';
            video.play().catch(() => {});
        });
    }
    function fitIntro() {
        const intro = document.querySelector('.dashboard-intro');
        if (!intro) return;
        const mobile = window.matchMedia('(max-width: 760px)').matches;
        const banner = intro.querySelector('.staff-visual-banner, .customer-portal-header');
        const panel = intro.querySelector('.customer-journey-panel');
        if (!banner || !panel) return;
        const top = intro.getBoundingClientRect().top + window.scrollY;
        const available = Math.max(260, window.innerHeight - top - 20);
        const customer = banner.classList.contains('customer-portal-header');
        const bannerHeight = customer ? (mobile ? 200 : Math.min(230, Math.max(170, available * .32))) : Math.min(180, Math.max(84, available * .24));
        intro.style.setProperty('--intro-banner-height', bannerHeight + 'px');
        const headingHeight = intro.querySelector('.dashboard-header')?.offsetHeight || 0;
        const copyHeight = mobile ? (intro.querySelector('.customer-journey-copy')?.offsetHeight || 0) + 10 : 0;
        const chrome = mobile ? 26 : 32;
        const gaps = headingHeight ? 24 : 12;
        const measuredBannerHeight = banner.offsetHeight || bannerHeight;
        const remaining = available - measuredBannerHeight - headingHeight - copyHeight - chrome - gaps;
        const innerWidth = panel.clientWidth - (mobile ? 26 : 62);
        const naturalHeight = innerWidth * (mobile ? 1 : .65) * 9 / 16;
        const videoHeight = Math.min(420, naturalHeight, Math.max(mobile ? 112 : 150, remaining));
        intro.style.setProperty('--intro-media-height', videoHeight + 'px');
    }
    window.addEventListener('resize', fitIntro);
    const navigation = document.getElementById('sidebar');
    if (navigation && typeof ResizeObserver !== 'undefined') new ResizeObserver(fitIntro).observe(navigation);
    document.fonts?.ready.then(fitIntro);
    function syncPlayback(video, ratio) {
        if (ratio < .3 || document.hidden || reducedMotion.matches || constrained || document.body.classList.contains('entry-active')) {
            if (!video.paused) pauseVideo(video);
            return;
        }
        if (video.paused) playWithSound(video);
    }
    function visibleRatio(video) {
        const bounds = video.getBoundingClientRect();
        if (!bounds.width || !bounds.height) return 0;
        const visibleWidth = Math.max(0, Math.min(bounds.right, innerWidth) - Math.max(bounds.left, 0));
        const visibleHeight = Math.max(0, Math.min(bounds.bottom, innerHeight) - Math.max(bounds.top, 0));
        return visibleWidth * visibleHeight / (bounds.width * bounds.height);
    }
    const visibility = new IntersectionObserver(entries => entries.forEach(entry => syncPlayback(entry.target, visibleRatio(entry.target))), { threshold: [0, .3] });
    function checkVisibleVideos() {
        activeVideos.forEach(video => { if (video.isConnected) syncPlayback(video, visibleRatio(video)); });
    }
    function enhance() {
        requestAnimationFrame(fitIntro);
        activeVideos.forEach(video => { if (!video.isConnected) { pauseVideo(video); visibility.unobserve(video); activeVideos.delete(video); } });
        document.querySelectorAll('video[data-journey]').forEach(video => {
            if (initialized.has(video)) return;
            initialized.add(video);
            activeVideos.add(video);
            visibility.observe(video);
        });
    }
    function unlockAudio(event) {
        if (!event?.isTrusted || (event.type === 'keydown' && !['Enter', ' '].includes(event.key))) return;
        if (reducedMotion.matches || constrained) return;
        activeVideos.forEach(video => {
            if (!video.isConnected || !video.dataset.waitingForAudio || document.hidden || document.body.classList.contains('entry-active')) return;
            const bounds = video.getBoundingClientRect();
            if (bounds.bottom <= 0 || bounds.top >= innerHeight) return;
            delete video.dataset.waitingForAudio;
            playWithSound(video);
        });
    }
    document.addEventListener('click', unlockAudio);
    document.addEventListener('pointerup', unlockAudio);
    document.addEventListener('touchend', unlockAudio, { passive: true });
    document.addEventListener('keydown', unlockAudio);
    document.addEventListener('visibilitychange', () => { if (document.hidden) activeVideos.forEach(pauseVideo); else checkVisibleVideos(); });
    window.addEventListener('pagehide', () => activeVideos.forEach(pauseVideo));
    window.addEventListener('pageshow', checkVisibleVideos);
    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) activeVideos.forEach(pauseVideo); else checkVisibleVideos(); });
    document.addEventListener('cargotrace:entered', checkVisibleVideos);
    new MutationObserver(enhance).observe(document.getElementById('content') || document.body, { childList: true, subtree: true });
    opening();
    enhance();
})();
