(() => {
    'use strict';
    document.querySelectorAll('.password-toggle').forEach(button => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) return;
        button.addEventListener('click', () => {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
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
        overlay.setAttribute('aria-label', 'Memasuki CargoTrace');
        overlay.innerHTML = '<canvas aria-hidden="true"></canvas><div class="globe-entry-copy"><span>CargoTrace</span><p>Setiap kiriman, terhubung.</p></div><button type="button" class="entry-skip">Lewati animasi</button>';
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
        timer = setTimeout(close, 9000);
        import('/js/globe-scene.js?v=20261104-2').then(({ mountGlobe }) => {
            if (finished) return;
            globe = mountGlobe(canvas, { onComplete: close });
            exitTimer = setTimeout(() => overlay.classList.add('is-exiting'), 4900);
        }).catch(close);
    }

    const initialized = new WeakSet();
    const activeVideos = new Set();
    const playbackAttempts = new WeakMap();
    function playWithSound(video) {
        const attempt = (playbackAttempts.get(video) || 0) + 1;
        playbackAttempts.set(video, attempt);
        video.dataset.autoplayAttempted = 'true';
        video.muted = false;
        video.volume = 1;
        video.play().then(() => {
            if (playbackAttempts.get(video) === attempt) delete video.dataset.waitingForAudio;
        }).catch(error => {
            if (playbackAttempts.get(video) !== attempt || !video.isConnected || document.hidden) return;
            if (error.name !== 'NotAllowedError') {
                delete video.dataset.autoplayAttempted;
                return;
            }
            video.muted = true;
            video.dataset.waitingForAudio = 'true';
            video.play().catch(() => { /* Native controls remain available if all autoplay is blocked. */ });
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
    const visibility = new IntersectionObserver(entries => entries.forEach(entry => {
        const video = entry.target;
        if (!entry.isIntersecting || document.hidden || reducedMotion.matches || constrained || document.body.classList.contains('entry-active')) { video.pause(); return; }
        if (video.dataset.autoplayAttempted) return;
        playWithSound(video);
    }), { threshold: .3 });
    function enhance() {
        requestAnimationFrame(fitIntro);
        activeVideos.forEach(video => { if (!video.isConnected) { video.pause(); visibility.unobserve(video); activeVideos.delete(video); } });
        document.querySelectorAll('video[data-journey]').forEach(video => {
            if (initialized.has(video)) return;
            initialized.add(video);
            activeVideos.add(video);
            video.muted = false;
            video.defaultMuted = false;
            video.volume = 1;
            visibility.observe(video);
        });
    }
    function unlockAudio(event) {
        if (!event?.isTrusted || (event.type === 'keydown' && !['Enter', ' '].includes(event.key))) return;
        if (reducedMotion.matches || constrained) return;
        activeVideos.forEach(video => {
            if (!video.isConnected || (!video.dataset.waitingForAudio && video.dataset.autoplayAttempted) || document.hidden || document.body.classList.contains('entry-active')) return;
            const bounds = video.getBoundingClientRect();
            if (bounds.bottom <= 0 || bounds.top >= innerHeight || video.ended) return;
            delete video.dataset.waitingForAudio;
            playWithSound(video);
        });
    }
    document.addEventListener('click', unlockAudio);
    document.addEventListener('pointerup', unlockAudio);
    document.addEventListener('touchend', unlockAudio, { passive: true });
    document.addEventListener('keydown', unlockAudio);
    document.addEventListener('visibilitychange', () => { if (document.hidden) document.querySelectorAll('video[data-journey]').forEach(video => video.pause()); });
    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) document.querySelectorAll('video[data-journey]').forEach(video => video.pause()); });
    document.addEventListener('cargotrace:entered', () => document.querySelectorAll('video[data-journey]').forEach(video => { visibility.unobserve(video); visibility.observe(video); }));
    new MutationObserver(enhance).observe(document.getElementById('content') || document.body, { childList: true, subtree: true });
    opening();
    enhance();
})();
