/* United Zone Games — catalog filtering + game player */
(() => {
    'use strict';

    const LOAD_TIMEOUT_MS = 20000; // show fallback if the game hasn't loaded by then

    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => Array.from(document.querySelectorAll(sel));

    /* ---------- Catalog: search + category filter ---------- */
    const cards = $$('.card');
    const searchInput = $('#search');
    const chips = $$('.chip');
    const countEl = $('#count');
    const emptyEl = $('#empty');

    let activeCategory = 'All';
    let query = '';

    function applyFilters() {
        let shown = 0;
        for (const card of cards) {
            const matchCat = activeCategory === 'All' || card.dataset.category === activeCategory;
            const matchQ = card.dataset.title.includes(query);
            const visible = matchCat && matchQ;
            card.hidden = !visible;
            if (visible) shown++;
        }
        countEl.textContent = `${shown} game${shown === 1 ? '' : 's'}`;
        emptyEl.hidden = shown !== 0;
    }

    function setCategory(cat) {
        activeCategory = cat;
        for (const chip of chips) {
            const on = chip.dataset.cat === cat;
            chip.classList.toggle('is-active', on);
            chip.setAttribute('aria-pressed', String(on));
        }
        applyFilters();
    }

    searchInput.addEventListener('input', (e) => {
        query = e.target.value.trim().toLowerCase();
        applyFilters();
    });

    chips.forEach((chip) => chip.addEventListener('click', () => setCategory(chip.dataset.cat)));

    $('#reset').addEventListener('click', () => {
        searchInput.value = '';
        query = '';
        setCategory('All');
    });

    /* ---------- Game player ---------- */
    const player = $('#player');
    const frame = $('#game-frame');
    const loader = $('#loader');
    const fallback = $('#fallback');
    const playerTitle = $('#player-title');
    const openTab = $('#open-tab');
    const fsBtn = $('#btn-fs');

    let currentUrl = '';
    let loadTimer = null;
    let lastTrigger = null;

    function showLoader() {
        loader.hidden = false;
        fallback.hidden = true;
        frame.hidden = false;
    }

    function showFallback() {
        clearTimeout(loadTimer);
        loader.hidden = true;
        frame.hidden = true;
        fallback.hidden = false;
    }

    function startLoad() {
        if (!currentUrl) return;
        clearTimeout(loadTimer);
        showLoader();
        loadTimer = setTimeout(showFallback, LOAD_TIMEOUT_MS);
        frame.src = currentUrl; // re-assigning the same src also reloads the iframe
    }

    // Fires when the iframe document finishes loading (including browser error pages).
    frame.addEventListener('load', () => {
        if (!currentUrl) return; // ignore the about:blank reset on close
        clearTimeout(loadTimer);
        loader.hidden = true;
    });

    function openGame(button) {
        lastTrigger = button;
        currentUrl = button.dataset.gameUrl;
        playerTitle.textContent = button.dataset.title;
        openTab.href = currentUrl;
        player.hidden = false;
        document.body.classList.add('no-scroll');
        startLoad();
        $('#btn-back').focus();
    }

    function closeGame() {
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
        clearTimeout(loadTimer);
        frame.src = 'about:blank';
        currentUrl = '';
        player.hidden = true;
        document.body.classList.remove('no-scroll');
        if (lastTrigger) lastTrigger.focus();
    }

    // Delegated: any Play button (or other element with data-game-url) opens the player.
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-game-url]');
        if (btn && !btn.disabled) openGame(btn);
    });

    $('#btn-back').addEventListener('click', closeGame);
    $('#btn-reload').addEventListener('click', startLoad);
    $('#retry').addEventListener('click', startLoad);

    /* Fullscreen / expand toggle */
    if (!document.fullscreenEnabled) {
        fsBtn.disabled = true;
        fsBtn.title = 'Fullscreen is not supported in this browser';
    }
    fsBtn.addEventListener('click', () => {
        if (document.fullscreenElement) {
            document.exitFullscreen().catch(() => {});
        } else {
            player.requestFullscreen().catch(() => {});
        }
    });
    document.addEventListener('fullscreenchange', () => {
        const on = Boolean(document.fullscreenElement);
        fsBtn.setAttribute('aria-pressed', String(on));
        fsBtn.innerHTML = on
            ? '<span aria-hidden="true">⤡</span> <span class="txt-lg">Exit Fullscreen</span>'
            : '<span aria-hidden="true">⛶</span> <span class="txt-lg">Fullscreen</span>';
    });

    // Escape closes the player (when not in fullscreen; the browser handles Esc in fullscreen).
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !player.hidden && !document.fullscreenElement) closeGame();
    });

    applyFilters();
})();
