(function() {
    'use strict';

    const state = {
        status: 'all',
        category: 'all',
        query: '',
        view: localStorage.getItem('ebook_view') || 'grid'
    };

    const grid      = document.getElementById('books-grid');
    const tableWrap = document.getElementById('books-table-wrap');
    const emptyEl   = document.getElementById('empty-state');
    const gridBtn   = document.getElementById('view-grid-btn');
    const listBtn   = document.getElementById('view-list-btn');
    const searchIn  = document.getElementById('search-input');
    const resetBtn  = document.getElementById('reset-filters-btn');
    const tabBtns   = document.querySelectorAll('#status-tabs .tab-btn');
    const catChips  = document.querySelectorAll('#category-row .cat-chip');
    const progress  = document.getElementById('reading-progress');
    const readerEl  = document.getElementById('view-reader');
    const themeBtn  = document.getElementById('theme-toggle');
    const iconMoon  = document.getElementById('icon-moon');
    const iconSun   = document.getElementById('icon-sun');
    const fontBtn   = document.getElementById('font-toggle');

    function syncThemeIcons(theme) {
        if (iconMoon) iconMoon.hidden = theme === 'dark';
        if (iconSun)  iconSun.hidden  = theme !== 'dark';
        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.setAttribute('content', theme === 'dark' ? '#191919' : '#F5F1E8');
        }
    }

    function applyShelfFilter() {
        if (!grid || !tableWrap) return;

        const isGrid = state.view === 'grid';
        gridBtn?.classList.toggle('active', isGrid);
        listBtn?.classList.toggle('active', !isGrid);

        const q = state.query.trim().toLowerCase();
        const cards = grid.querySelectorAll('[data-book-item]');
        const rows  = tableWrap.querySelectorAll('[data-book-row]');
        let visibleCount = 0;

        cards.forEach(card => {
            const okSt  = state.status === 'all' || card.dataset.status === state.status;
            const okCat = state.category === 'all' || card.dataset.category === state.category;
            const okQ   = !q || (card.dataset.search || '').includes(q);
            const show  = okSt && okCat && okQ;
            card.hidden = !show;
            if (show) visibleCount++;
        });

        rows.forEach(row => {
            const okSt  = state.status === 'all' || row.dataset.status === state.status;
            const okCat = state.category === 'all' || row.dataset.category === state.category;
            const okQ   = !q || (row.dataset.search || '').includes(q);
            row.hidden  = !(okSt && okCat && okQ);
        });

        if (visibleCount === 0) {
            grid.hidden = true;
            tableWrap.hidden = true;
            if (emptyEl) emptyEl.hidden = false;
        } else {
            if (emptyEl) emptyEl.hidden = true;
            grid.hidden = !isGrid;
            tableWrap.hidden = isGrid;
        }
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            state.status = btn.dataset.status;
            tabBtns.forEach(b => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            applyShelfFilter();
        });
    });

    catChips.forEach(chip => {
        chip.addEventListener('click', () => {
            state.category = chip.dataset.cat;
            catChips.forEach(c => c.classList.toggle('active', c === chip));
            applyShelfFilter();
        });
    });

    searchIn?.addEventListener('input', e => {
        state.query = e.target.value || '';
        applyShelfFilter();
    });

    gridBtn?.addEventListener('click', () => {
        state.view = 'grid';
        localStorage.setItem('ebook_view', 'grid');
        applyShelfFilter();
    });

    listBtn?.addEventListener('click', () => {
        state.view = 'list';
        localStorage.setItem('ebook_view', 'list');
        applyShelfFilter();
    });

    resetBtn?.addEventListener('click', () => {
        state.status = 'all';
        state.category = 'all';
        state.query = '';
        if (searchIn) searchIn.value = '';
        tabBtns.forEach(b => {
            const isAll = b.dataset.status === 'all';
            b.classList.toggle('active', isAll);
            b.setAttribute('aria-selected', isAll ? 'true' : 'false');
        });
        catChips.forEach(c => c.classList.toggle('active', c.dataset.cat === 'all'));
        applyShelfFilter();
    });

    tableWrap?.querySelectorAll('[data-book-row]').forEach(row => {
        row.addEventListener('click', e => {
            if (e.target.closest('a')) return;
            const href = row.dataset.href;
            if (href) window.location.href = href;
        });
    });

    themeBtn?.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme') || 'dark';
        const next = cur === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        localStorage.removeItem('ebook_theme');
        syncThemeIcons(next);
    });

    window.addEventListener('storage', e => {
        if (e.key === 'theme' && (e.newValue === 'light' || e.newValue === 'dark')) {
            document.documentElement.setAttribute('data-theme', e.newValue);
            syncThemeIcons(e.newValue);
        }
    });

    fontBtn?.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-font') || 'sans';
        const next = cur === 'sans' ? 'serif' : 'sans';
        document.documentElement.setAttribute('data-font', next);
        localStorage.setItem('ebook_font', next);
    });

    function updateProgress() {
        if (!progress || !readerEl) return;
        const scrollTop = window.scrollY;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const pct = docHeight > 0 ? Math.min(100, Math.max(0, (scrollTop / docHeight) * 100)) : 0;
        progress.style.width = pct + '%';
    }

    if (readerEl) {
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    }

    syncThemeIcons(document.documentElement.getAttribute('data-theme') || 'dark');
    applyShelfFilter();
})();
