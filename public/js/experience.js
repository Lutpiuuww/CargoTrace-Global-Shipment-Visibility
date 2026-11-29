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

    function opening() {
        if (document.body.classList.contains('login-body')) {
            try { sessionStorage.removeItem('cargotrace-entry-v2'); } catch (_) { /* Storage may be disabled. */ }
        }
        if (!document.getElementById('shell') || reducedMotion.matches || constrained) return;
        let seen = false;
        try { seen = sessionStorage.getItem('cargotrace-entry-v2') === 'seen'; } catch (_) { /* Storage may be disabled. */ }
        if (seen) return;
        const overlay = document.createElement('div');
        overlay.className = 'globe-entry';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Entering CargoTrace');
        overlay.innerHTML = '<canvas aria-hidden="true"></canvas><div class="globe-entry-copy"><span>CargoTrace</span><p>Every shipment, connected.</p></div><button type="button" class="entry-skip">Skip introduction</button>';
        document.body.append(overlay);
        const shell = document.getElementById('shell');
        const previousFocus = document.activeElement;
        shell.inert = true;
        document.body.classList.add('entry-active');
        const canvas = overlay.querySelector('canvas');
        let globe = null;
        let exitTimer;
        let timer;
        let finished = false;
        const close = event => {
            if (finished) return;
            finished = true;
            globe?.dispose();
            clearTimeout(exitTimer);
            clearTimeout(timer);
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
        timer = setTimeout(close, 3500);
        import('/js/globe-scene.js?v=20261117-1').then(({ mountGlobe }) => {
            if (finished) return;
            globe = mountGlobe(canvas, { onComplete: close });
            exitTimer = setTimeout(() => overlay.classList.add('is-exiting'), 2600);
        }).catch(close);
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
    let scrollCheckTimer;
    window.addEventListener('scroll', () => {
        clearTimeout(scrollCheckTimer);
        scrollCheckTimer = setTimeout(checkVisibleVideos, 60);
    }, { passive: true });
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
