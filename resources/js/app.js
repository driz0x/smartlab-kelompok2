import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Optimasi navigasi SmartLab:
 * 1. Progress bar tipis di tepi atas saat pengguna berpindah halaman internal.
 * 2. Fallback prefetch ringan (pointerenter/touchstart) untuk browser yang
 *    belum mendukung Spekulation Rules. Browser Chromium memakai
 *    <script type="speculationrules"> dari layout sehingga fallback ini tidak
 *    dijalankan agar tidak menggandakan request.
 */
(function initSmartlabNavigation() {
    const MAX_PREFETCH = 6;
    const EXCLUDED_PATHS = [
        /^\/logout(?:\/|$)/,
        /^\/scan(?:\/|$)/,
        /^\/admin\/laporans\/[^/]+\/(?:proses|selesai)(?:\/|$)/,
        /^\/admin\/peminjamans\/[^/]+\/(?:setujui|tolak|selesai)(?:\/|$)/,
        /^\/peminjamans\/[^/]+\/(?:batalkan|selesai)(?:\/|$)/,
        /^\/admin\/pcs\/[^/]+\/status(?:\/|$)/,
        /^\/profil\/password(?:\/|$)/,
        /^\/admin\/notifications\/[^/]+\/read(?:\/|$)/,
        /^\/notifikasi\/[^/]+\/read(?:\/|$)/,
    ];
    const QUERY_ACTION_KEYS = ['action', 'aksi', '_method'];

    function isExcludedPath(pathname) {
        return EXCLUDED_PATHS.some((pattern) => pattern.test(pathname));
    }

    function hasActionQuery(url) {
        return QUERY_ACTION_KEYS.some((key) => url.searchParams.has(key));
    }

    function hematData() {
        return Boolean(
            navigator.connection
            && (navigator.connection.saveData || navigator.connection.effectiveType === 'slow-2g' || navigator.connection.effectiveType === '2g')
        );
    }

    function tautanInternalValid(anchor, untukPrefetch) {
        if (! anchor || ! anchor.href) {
            return null;
        }

        if (anchor.closest('[data-no-prefetch]')) {
            return null;
        }

        const href = anchor.getAttribute('href');

        if (! href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return null;
        }

        const target = (anchor.getAttribute('target') || '').toLowerCase();

        if (target && target !== '_self') {
            return null;
        }

        if (anchor.hasAttribute('download') || anchor.rel.split(/\s+/).includes('external')) {
            return null;
        }

        let url;

        try {
            url = new URL(anchor.href, window.location.href);
        } catch (error) {
            return null;
        }

        if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.origin !== window.location.origin) {
            return null;
        }

        if (untukPrefetch && (isExcludedPath(url.pathname) || hasActionQuery(url))) {
            return null;
        }

        if (url.pathname === window.location.pathname && url.search === window.location.search) {
            return null;
        }

        return url;
    }

    // ---------------------------------------------------------------------
    // Progress bar navigasi
    // ---------------------------------------------------------------------
    const progressBar = () => document.getElementById('smartlab-route-progress');
    let progressTimer = null;

    function tampilkanProgress() {
        const bar = progressBar();

        if (! bar) {
            return;
        }

        if (progressTimer) {
            clearTimeout(progressTimer);
            progressTimer = null;
        }

        bar.style.transition = 'none';
        bar.style.opacity = '1';
        bar.style.width = '15%';
        void bar.offsetWidth;
        bar.style.transition = 'width 6s cubic-bezier(0.1, 0.7, 0.2, 1), opacity 0.25s ease';
        bar.style.width = '85%';
    }

    function sembunyikanProgress() {
        const bar = progressBar();

        if (! bar) {
            return;
        }

        if (progressTimer) {
            clearTimeout(progressTimer);
        }

        bar.style.opacity = '0';
        bar.style.width = '100%';
        progressTimer = window.setTimeout(() => {
            bar.style.transition = 'none';
            bar.style.width = '0';
            bar.style.opacity = '0';
        }, 320);
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;

        if (! anchor) {
            return;
        }

        if ((anchor.getAttribute('target') || '').toLowerCase() === '_blank') {
            return;
        }

        if (anchor.hasAttribute('download') || anchor.closest('[data-no-progress]')) {
            return;
        }

        const href = anchor.getAttribute('href');

        if (! href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        let url;

        try {
            url = new URL(anchor.href, window.location.href);
        } catch (error) {
            return;
        }

        if ((url.protocol !== 'http:' && url.protocol !== 'https:') || url.origin !== window.location.origin) {
            return;
        }

        // Link ke anchor pada halaman yang sama tidak memicu perpindahan halaman.
        if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) {
            return;
        }

        if (url.href === window.location.href) {
            return;
        }

        tampilkanProgress();
    });

    window.addEventListener('pageshow', sembunyikanProgress);

    // ---------------------------------------------------------------------
    // Fallback prefetch untuk browser non-Chromium
    // ---------------------------------------------------------------------
    const dukungSpeculationRules = Boolean(
        window.HTMLScriptElement
        && typeof window.HTMLScriptElement.supports === 'function'
        && window.HTMLScriptElement.supports('speculationrules')
    );

    if (dukungSpeculationRules) {
        return;
    }

    const sudahDiprefetch = new Set();
    let jumlahPrefetch = 0;

    function prefetchAnchor(anchor) {
        if (hematData() || jumlahPrefetch >= MAX_PREFETCH) {
            return;
        }

        const url = tautanInternalValid(anchor, true);

        if (! url || sudahDiprefetch.has(url.href)) {
            return;
        }

        // Jangan prefetch halaman yang sudah ditandai rel=prefetch di DOM.
        const sudahAdaDiDom = Array.from(document.head.querySelectorAll('link[rel="prefetch"]'))
            .some((link) => link.href === url.href);

        if (sudahAdaDiDom) {
            sudahDiprefetch.add(url.href);
            return;
        }

        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = url.href;
        link.as = 'document';
        link.setAttribute('fetchpriority', 'low');

        document.head.appendChild(link);
        sudahDiprefetch.add(url.href);
        jumlahPrefetch += 1;
    }

    function anchorDariEvent(event) {
        return event.target instanceof Element ? event.target.closest('a[href]') : null;
    }

    document.addEventListener('pointerenter', (event) => {
        prefetchAnchor(anchorDariEvent(event));
    }, true);

    document.addEventListener('touchstart', (event) => {
        prefetchAnchor(anchorDariEvent(event));
    }, { capture: true, passive: true });
})();
