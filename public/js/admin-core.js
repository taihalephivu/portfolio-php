(function() {
    'use strict';

    const loadedScripts = new Set();
    const loadedStyles  = new Set();
    document.querySelectorAll('script[src]').forEach(s => loadedScripts.add(s.src));
    document.querySelectorAll('link[rel="stylesheet"][href]').forEach(l => loadedStyles.add(l.href));

    const queue = new Map(); // key: String(bookId)
    let workerRunning = false;
    let navSeq = 0;

    function basePath() {
        return (window.ADMIN_BASE || '').replace(/\/+$/, '');
    }

    function csrfToken() {
        return window.ADMIN_CSRF || '';
    }

    function booksPath() {
        return basePath() + '/admin/books';
    }

    function isBooksListPage() {
        const cur = location.pathname.replace(/\/+$/, '');
        return cur === booksPath();
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function fileFingerprint(file) {
        return 'tg_up_' + [file.name, file.size, file.lastModified].join('_');
    }

    function hasActiveOrQueued() {
        for (const job of queue.values()) {
            if (job.status === 'queued' || job.status === 'uploading') return true;
        }
        return false;
    }

    // ── Toast notifications ───────────────────────────────────────────────────
    function ensureToastWrap() {
        let wrap = document.getElementById('adm-toast-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'adm-toast-wrap';
            wrap.className = 'adm-toast-wrap';
            document.body.appendChild(wrap);
        }
        return wrap;
    }

    function toast(msg, type = 'ok', duration = 3200) {
        const wrap = ensureToastWrap();
        const el = document.createElement('div');
        el.className = 'adm-toast ' + type;
        el.textContent = msg;
        wrap.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 220);
        }, duration);
    }

    // ── Network helpers ───────────────────────────────────────────────────────
    async function postJson(path, payload, tokenOverride) {
        const csrf = tokenOverride || csrfToken();
        const res = await fetch(basePath() + path, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify(Object.assign({ csrf_token: csrf }, payload))
        });
        let json = null;
        try { json = await res.json(); } catch (_) {}
        if (!res.ok || !json || !json.ok) {
            throw new Error((json && json.error) || ('HTTP ' + res.status));
        }
        return json;
    }

    function xhrPostFormData(path, formData, job, onBytesProgress) {
        return new Promise((resolve, reject) => {
            if (job && job.abortRequested) {
                reject(new Error('Đã hủy tải lên.'));
                return;
            }
            const xhr = new XMLHttpRequest();
            if (job) job.activeXhr = xhr;
            xhr.open('POST', basePath() + path, true);
            xhr.withCredentials = true;
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-Token', (job && job.csrf) || csrfToken());

            if (xhr.upload && typeof onBytesProgress === 'function') {
                xhr.upload.onprogress = evt => {
                    if (evt.lengthComputable) onBytesProgress(evt.loaded, evt.total);
                };
            }

            xhr.onload = () => {
                if (job) job.activeXhr = null;
                let json = null;
                try { json = JSON.parse(xhr.responseText); } catch (_) {}
                if (xhr.status >= 200 && xhr.status < 300 && json && json.ok) {
                    resolve(json);
                } else {
                    reject(new Error((json && json.error) || ('Lỗi máy chủ (HTTP ' + xhr.status + ')')));
                }
            };
            xhr.onerror = () => {
                if (job) job.activeXhr = null;
                reject(new Error('Mất kết nối mạng.'));
            };
            xhr.onabort = () => {
                if (job) job.activeXhr = null;
                reject(new Error('Đã hủy tải lên.'));
            };
            xhr.send(formData);
        });
    }

    async function uploadChunkWithRetry(job, idx, blob, onChunkLoaded) {
        let lastErr = null;
        for (let attempt = 1; attempt <= 3; attempt++) {
            if (job.abortRequested) throw new Error('Đã hủy tải lên.');
            try {
                const fd = new FormData();
                fd.append('csrf_token', job.csrf || csrfToken());
                fd.append('token', job.activeToken);
                fd.append('queue', '1');
                fd.append('chunk_index', String(idx));
                fd.append('chunk', blob, 'chunk_' + idx + '.bin');
                const res = await xhrPostFormData('/admin/telegram/upload-chunk', fd, job, loaded => {
                    onChunkLoaded(Math.min(blob.size, loaded));
                });
                return res.data;
            } catch (err) {
                lastErr = err;
                if (job.abortRequested) throw err;
                onChunkLoaded(0);
                await new Promise(r => setTimeout(r, 1200 * attempt));
            }
        }
        throw lastErr;
    }

    // ── Background Queue Worker ───────────────────────────────────────────────
    function enqueueBookUpload(opts) {
        const key = String(opts.bookId);
        const existing = queue.get(key);
        if (existing) {
            if (existing.doneTimer) clearTimeout(existing.doneTimer);
            existing.abortRequested = true;
            if (existing.activeXhr) {
                try { existing.activeXhr.abort(); } catch (_) {}
            }
        }

        const job = {
            id: Number(opts.bookId),
            title: opts.title || '',
            slug: opts.slug || '',
            coverFile: opts.coverFile || null,
            bookFile: opts.bookFile || null,
            coverMediaId: 0,
            bookFileId: 0,
            csrf: opts.csrfToken || csrfToken(),
            status: 'queued',
            pct: 0,
            stepText: 'Đang chờ...',
            error: '',
            abortRequested: false,
            activeXhr: null,
            activeToken: '',
            doneTimer: null
        };

        queue.set(key, job);
        renderAllProgressUI();
        processQueue();
    }

    function cancelJob(bookId) {
        const key = String(bookId);
        const job = queue.get(key);
        if (!job) return;
        job.abortRequested = true;
        if (job.doneTimer) clearTimeout(job.doneTimer);

        if (job.activeXhr) {
            try { job.activeXhr.abort(); } catch (_) {}
        }
        if (job.activeToken) {
            const tok = job.activeToken;
            job.activeToken = '';
            postJson('/admin/telegram/upload-abort', { token: tok }, job.csrf).catch(() => {});
        }
        queue.delete(key);
        renderAllProgressUI();
    }

    function dismissJob(bookId) {
        const key = String(bookId);
        const job = queue.get(key);
        if (job && job.doneTimer) clearTimeout(job.doneTimer);
        queue.delete(key);
        renderAllProgressUI();
    }

    function retryJob(bookId) {
        const job = queue.get(String(bookId));
        if (!job) return;
        job.status = 'queued';
        job.error = '';
        job.abortRequested = false;
        job.stepText = 'Đang chờ...';
        renderAllProgressUI();
        processQueue();
    }

    async function processQueue() {
        if (workerRunning) return;
        workerRunning = true;

        try {
            while (true) {
                let nextJob = null;
                for (const j of queue.values()) {
                    if (j.status === 'queued') {
                        nextJob = j;
                        break;
                    }
                }
                if (!nextJob) break;
                await runSingleJob(nextJob);
            }
        } finally {
            workerRunning = false;
            renderAllProgressUI();
        }
    }

    async function runSingleJob(job) {
        job.status = 'uploading';
        job.error  = '';
        job.abortRequested = false;

        const needCover = Boolean(job.coverFile && job.coverMediaId <= 0);
        const needBook  = Boolean(job.bookFile  && job.bookFileId <= 0);
        const coverBytes = needCover ? job.coverFile.size : 0;
        const ebookBytes = needBook  ? job.bookFile.size  : 0;
        const totalBytes = Math.max(1, coverBytes + ebookBytes);
        let completedBytes = 0;

        const updatePct = (inFlight, text) => {
            const ratio = Math.min(1, (completedBytes + inFlight) / totalBytes);
            job.pct = Math.max(job.pct, Math.min(96, Math.round(ratio * 94)));
            if (text) job.stepText = text;
            renderAllProgressUI();
        };

        try {
            // 1. Cover upload
            if (needCover) {
                const fd = new FormData();
                fd.append('csrf_token', job.csrf || csrfToken());
                fd.append('cover', job.coverFile);
                updatePct(0, 'Đang tải ảnh bìa...');
                const covRes = await xhrPostFormData('/admin/telegram/upload-cover', fd, job, loaded => {
                    updatePct(Math.min(coverBytes, loaded) * 0.45, 'Đang tải ảnh bìa...');
                });
                job.coverMediaId = Number(covRes.data.id || 0);
                completedBytes += coverBytes;
                updatePct(0, 'Đang tải ảnh bìa...');
            }

            // 2. Book file chunked upload
            if (needBook) {
                const file  = job.bookFile;
                const fpKey = fileFingerprint(file);
                const savedToken = localStorage.getItem(fpKey) || '';

                updatePct(0, 'Đang tải file sách...');
                const initRes = await postJson('/admin/telegram/upload-init', {
                    filename: file.name,
                    mime: file.type || 'application/octet-stream',
                    size: file.size,
                    resume_token: savedToken
                }, job.csrf);

                const init = initRes.data;
                job.activeToken = init.token;
                localStorage.setItem(fpKey, job.activeToken);

                const chunkSize   = init.chunk_size;
                const totalChunks = init.total_chunks;
                const accepted = new Set((init.uploaded_chunks || []).map(Number));
                let received = 0;
                const sizeOf = i => Math.min(chunkSize, file.size - i * chunkSize);
                for (const i of accepted) received += sizeOf(i);
                let confirmed = received;
                let paused = false;
                let lastChange = Date.now();
                const checkCancel = () => {
                    if (job.abortRequested) throw new Error('Đã hủy tải lên.');
                };
                const progress = (extra, label) => {
                    // Distinguish browser delivery from Telegram acknowledgements.
                    updatePct((received + extra) * 0.25 + confirmed * 0.75, label);
                };
                const refresh = async () => {
                    checkCancel();
                    const { data } = await postJson('/admin/telegram/upload-status', { token: job.activeToken }, job.csrf);
                    checkCancel();
                    for (const i of data.pending) {
                        if (!accepted.has(i)) { accepted.add(i); received += sizeOf(i); }
                    }
                    if (data.bytes !== confirmed) lastChange = Date.now();
                    confirmed = data.bytes;
                    paused = data.paused;
                    if (data.count + data.pending.length < accepted.size) {
                        throw new Error('Có mảnh chưa gửi được. Nhấn Thử lại để gửi tiếp.');
                    }
                    if (Date.now() - lastChange > 600000) throw new Error('Telegram chưa phản hồi. Hãy thử lại.');
                    progress(0, `Telegram: ${data.count}/${totalChunks}${paused ? ' · Đang chờ' : ''}`);
                };
                const waitForWorker = async () => {
                    await new Promise(resolve => setTimeout(resolve, 1500));
                    await refresh();
                };
                if (init.resumed) await refresh();
                for (let i = 0; i < totalChunks;) {
                    checkCancel();
                    if (accepted.has(i)) { i++; continue; }
                    while (paused) await waitForWorker();
                    const start = i * chunkSize;
                    const size = sizeOf(i);
                    const label = `Đang tải sách (${i + 1}/${totalChunks})`;
                    const result = await uploadChunkWithRetry(job, i, file.slice(start, start + size), loaded => {
                        progress(Math.min(size, loaded), label);
                    });
                    paused = result.paused;
                    if (result.accepted === false) continue;
                    received += size;
                    accepted.add(i++);
                    progress(0, label);
                    if (i % 6 === 0) await refresh();
                }
                await refresh();
                while (confirmed < file.size) await waitForWorker();
                checkCancel();

                job.pct = 95;
                job.stepText = 'Đang hoàn tất...';
                renderAllProgressUI();

                const doneRes = await postJson('/admin/telegram/upload-complete', {
                    token: job.activeToken
                }, job.csrf);
                localStorage.removeItem(fpKey);
                job.activeToken = '';
                job.bookFileId = Number(doneRes.data.id || 0);
            }

            if (job.abortRequested) throw new Error('Đã hủy tải lên.');

            // 3. Attach uploaded media IDs back to book record
            job.pct = 98;
            job.stepText = 'Đang lưu...';
            renderAllProgressUI();

            const attachPayload = {};
            if (job.coverMediaId > 0) attachPayload.cover_media_id = job.coverMediaId;
            if (job.bookFileId > 0)   attachPayload.book_file_id   = job.bookFileId;

            const attached = await postJson(`/admin/books/${job.id}/attach-media`, attachPayload, job.csrf);

            // Live-update book row on /admin/books if currently visible
            updateBookRowDOM(job.id, attached);

            job.status   = 'done';
            job.pct      = 100;
            job.stepText = 'Hoàn tất';
            job.coverFile = null;
            job.bookFile  = null;
            renderAllProgressUI();
            toast(`Đã tải xong: ${job.title}`, 'ok');

            job.doneTimer = setTimeout(() => {
                queue.delete(String(job.id));
                renderAllProgressUI();
            }, 3500);
        } catch (err) {
            if (job.abortRequested || !queue.has(String(job.id))) {
                return;
            }
            job.status   = 'error';
            job.error    = err.message || 'Tải lên thất bại.';
            job.stepText = job.error;
            renderAllProgressUI();
            toast(`Lỗi tải sách: ${job.title}`, 'err', 4500);
        }
    }

    function updateBookRowDOM(bookId, attached) {
        const row = document.querySelector(`#books-table tr[data-book-id="${bookId}"]`);
        if (!row) return;

        if (attached.cover_url) {
            const thumbSlot = row.querySelector('[data-bk-thumb]');
            if (thumbSlot) {
                const img = document.createElement('img');
                img.src = attached.cover_url;
                img.alt = '';
                img.className = 'admin-thumb';
                img.loading = 'lazy';
                thumbSlot.replaceWith(img);
                img.setAttribute('data-bk-thumb', '');
            }
        }

        if (attached.file_label) {
            const fileCell = row.querySelector('[data-bk-file]');
            if (fileCell) {
                fileCell.innerHTML = '';
                const badge = document.createElement('span');
                badge.className = 'admin-badge tag';
                badge.title = attached.file_name || '';
                badge.textContent = attached.file_label;
                fileCell.appendChild(badge);
            }
        }
    }

    // ── Render Progress Bars (Row inline + Sidebar count + Corner pill) ───────
    function renderAllProgressUI() {
        renderSidebarBadge();
        renderFloatingPill();
        renderBooksListSlots();
    }

    function renderSidebarBadge() {
        const navLink = document.querySelector(`.admin-nav a[href="${booksPath()}"]`);
        if (!navLink) return;
        let badge = navLink.querySelector('.adm-nav-upload-badge');
        let activeCount = 0;
        for (const j of queue.values()) {
            if (j.status === 'queued' || j.status === 'uploading') activeCount++;
        }
        if (activeCount > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'adm-nav-upload-badge';
                navLink.appendChild(badge);
            }
            badge.textContent = String(activeCount);
        } else if (badge) {
            badge.remove();
        }
    }

    function renderFloatingPill() {
        let pill = document.getElementById('adm-upload-pill');
        let activeCount = 0;
        let uploadingJob = null;
        for (const j of queue.values()) {
            if (j.status === 'queued' || j.status === 'uploading') {
                activeCount++;
                if (j.status === 'uploading' && !uploadingJob) uploadingJob = j;
            }
        }

        if (activeCount === 0 || isBooksListPage()) {
            if (pill) pill.remove();
            return;
        }

        if (!pill) {
            pill = document.createElement('button');
            pill.type = 'button';
            pill.id = 'adm-upload-pill';
            pill.className = 'adm-upload-pill';
            pill.addEventListener('click', () => navigate(booksPath()));
            document.body.appendChild(pill);
        }

        const pct = uploadingJob ? uploadingJob.pct : 0;
        const txt = activeCount === 1
            ? `Đang tải sách · ${pct}%`
            : `Đang tải ${activeCount} sách · ${pct}%`;
        pill.innerHTML = `<span class="adm-upload-pill-text">${esc(txt)}</span><span class="adm-upload-pill-bar"><span style="width:${pct}%"></span></span>`;
    }

    function renderBooksListSlots() {
        if (!isBooksListPage()) return;

        // Clean stale slots whose jobs are gone
        document.querySelectorAll('.bk-progress-slot[data-bk-progress]').forEach(slot => {
            const bid = slot.dataset.bkProgress;
            if (!queue.has(bid)) {
                slot.hidden = true;
                slot.innerHTML = '';
            }
        });

        // Paint active / queued / error / done jobs inside their own book row
        for (const job of queue.values()) {
            const slot = document.querySelector(`.bk-progress-slot[data-bk-progress="${job.id}"]`);
            if (!slot) continue;
            slot.hidden = false;

            const isErr  = job.status === 'error';
            const isDone = job.status === 'done';
            const fillCls = isErr ? 'err' : (isDone ? 'done' : '');

            let actionsHtml = '';
            if (job.status === 'queued' || job.status === 'uploading') {
                actionsHtml = `<button type="button" class="bk-prog-action" data-bk-cancel="${job.id}">Hủy</button>`;
            } else if (isErr) {
                actionsHtml = `
                    <button type="button" class="bk-prog-action" data-bk-retry="${job.id}">Thử lại</button>
                    <button type="button" class="bk-prog-action" data-bk-dismiss="${job.id}">Đóng</button>
                `;
            }

            slot.className = 'bk-progress-slot ' + job.status;
            slot.innerHTML = `
                <div class="bk-prog-top">
                    <span class="bk-prog-label">${esc(job.stepText)}</span>
                    <span class="bk-prog-right">
                        <span class="bk-prog-pct">${isErr ? '!' : (job.pct + '%')}</span>
                        ${actionsHtml}
                    </span>
                </div>
                <div class="bk-prog-track"><div class="bk-prog-fill ${fillCls}" style="width:${isErr ? 100 : job.pct}%"></div></div>
            `;

            slot.querySelector('[data-bk-cancel]')?.addEventListener('click', e => {
                e.stopPropagation();
                cancelJob(job.id);
            });
            slot.querySelector('[data-bk-retry]')?.addEventListener('click', e => {
                e.stopPropagation();
                retryJob(job.id);
            });
            slot.querySelector('[data-bk-dismiss]')?.addEventListener('click', e => {
                e.stopPropagation();
                dismissJob(job.id);
            });
        }
    }

    // ── Lightweight Admin PJAX Router (keeps upload queue alive across tabs) ──
    function syncActiveSidebar(urlStr) {
        const pathname = new URL(urlStr, location.origin).pathname.replace(/\/+$/, '');
        const b = basePath();
        document.querySelectorAll('.admin-nav a').forEach(a => {
            const href = new URL(a.href, location.origin).pathname.replace(/\/+$/, '');
            let active = false;
            if (href === b + '/admin') {
                active = pathname === b + '/admin';
            } else {
                active = pathname === href || pathname.startsWith(href + '/');
            }
            a.classList.toggle('active', active);
        });
    }

    function loadExternalStyle(href) {
        const abs = new URL(href, location.origin).href;
        if (loadedStyles.has(abs)) return Promise.resolve();
        return new Promise(resolve => {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = abs;
            const done = (ok) => {
                if (ok) loadedStyles.add(abs);
                resolve();
            };
            const timer = setTimeout(() => done(false), 8000);
            link.onload = () => { clearTimeout(timer); done(true); };
            link.onerror = () => { clearTimeout(timer); done(false); };
            document.head.appendChild(link);
        });
    }

    function loadExternalScript(src) {
        const abs = new URL(src, location.origin).href;
        if (loadedScripts.has(abs)) return Promise.resolve();
        return new Promise(resolve => {
            const s = document.createElement('script');
            s.src = abs;
            s.onload = () => {
                loadedScripts.add(abs);
                resolve();
            };
            s.onerror = () => resolve();
            document.head.appendChild(s);
        });
    }

    async function swapMainFromHtml(htmlText, finalUrl, opts = {}) {
        const doc = new DOMParser().parseFromString(htmlText, 'text/html');
        const newMain = doc.querySelector('.admin-main');
        const curMain = document.querySelector('.admin-main');

        if (!newMain || !curMain) {
            location.href = finalUrl;
            return;
        }

        // Move any external stylesheets found inside newMain into <head> and wait for them
        // so editors (e.g. ToastUI) measure styled layout accurately.
        const stylePromises = [];
        newMain.querySelectorAll('link[rel="stylesheet"][href]').forEach(l => {
            stylePromises.push(loadExternalStyle(l.getAttribute('href')));
            l.remove();
        });

        // Separate scripts from HTML before swapping
        const scripts = Array.from(newMain.querySelectorAll('script'));
        scripts.forEach(s => s.remove());

        curMain.innerHTML = newMain.innerHTML;
        if (doc.title) document.title = doc.title;

        // Update history URL
        if (opts.replace) {
            history.replaceState(null, '', finalUrl);
        } else if (!opts.fromPopstate) {
            history.pushState(null, '', finalUrl);
        }

        syncActiveSidebar(finalUrl);
        if (typeof toggleAdminSidebar === 'function') {
            toggleAdminSidebar(false);
        }
        window.scrollTo({ top: 0, behavior: 'auto' });

        if (stylePromises.length > 0) {
            await Promise.all(stylePromises);
        }

        // Load external scripts first, sequentially, then run inline scripts
        for (const s of scripts) {
            const type = (s.getAttribute('type') || '').trim();
            if (type && type !== 'text/javascript' && type !== 'module') continue;

            if (s.hasAttribute('src')) {
                await loadExternalScript(s.getAttribute('src'));
            } else {
                const exec = document.createElement('script');
                if (type) exec.type = type;
                exec.textContent = s.textContent;
                curMain.appendChild(exec);
            }
        }

        renderAllProgressUI();
        document.dispatchEvent(new CustomEvent('admin:navigated', { detail: { url: finalUrl } }));
    }

    async function navigate(urlStr, opts = {}) {
        const mySeq = ++navSeq;
        try {
            const res = await fetch(urlStr, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Admin-PJAX': '1' }
            });
            if (mySeq !== navSeq) return;
            const html = await res.text();
            await swapMainFromHtml(html, res.url || urlStr, opts);
        } catch (_) {
            location.href = urlStr;
        }
    }

    // Intercept internal /admin link clicks
    document.addEventListener('click', e => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-pjax')) return;

        let targetUrl;
        try {
            targetUrl = new URL(a.href, location.origin);
        } catch (_) {
            return;
        }
        if (targetUrl.origin !== location.origin) return;
        if (targetUrl.searchParams.has('lang')) return;

        const adminPrefix = basePath() + '/admin';
        const p = targetUrl.pathname;
        if (p !== adminPrefix && !p.startsWith(adminPrefix + '/')) return;
        if (p === adminPrefix + '/logout' || p === adminPrefix + '/login') return;

        e.preventDefault();
        navigate(targetUrl.href);
    });

    // When uploads are active, intercept non-login/logout POST forms (e.g. delete book/post)
    // so submitting them never reloads the page and kills running uploads.
    document.addEventListener('submit', async e => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!hasActiveOrQueued()) return;
        if (form.defaultPrevented || form.id === 'book-editor-form' || form.hasAttribute('data-no-pjax')) return;
        if ((form.method || '').toUpperCase() !== 'POST') return;
        if (form.target && form.target !== '_self') return;

        const rawAction = form.getAttribute('action') || location.href;
        let actionUrl;
        try { actionUrl = new URL(rawAction, location.origin); } catch (_) { return; }
        if (actionUrl.origin !== location.origin) return;
        if (!actionUrl.pathname.startsWith(basePath() + '/admin')) return;
        if (actionUrl.pathname.endsWith('/logout')) return;

        // If deleting a book that's currently uploading, cancel its upload job cleanly
        const delBookMatch = actionUrl.pathname.match(/\/admin\/books\/(\d+)\/delete$/);
        if (delBookMatch) {
            cancelJob(delBookMatch[1]);
        }

        e.preventDefault();
        const mySeq = ++navSeq;
        try {
            const res = await fetch(actionUrl.href, {
                method: 'POST',
                credentials: 'same-origin',
                body: new FormData(form)
            });
            if (mySeq !== navSeq) return;
            const html = await res.text();
            await swapMainFromHtml(html, res.url || actionUrl.href, { replace: false });
        } catch (_) {
            form.submit();
        }
    });

    window.addEventListener('popstate', () => {
        navigate(location.href, { fromPopstate: true });
    });

    window.addEventListener('beforeunload', e => {
        if (hasActiveOrQueued()) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    window.AdminCore = {
        navigate,
        enqueueBookUpload,
        cancelJob,
        retryJob,
        dismissJob,
        toast,
        renderAllProgressUI
    };

    renderAllProgressUI();
})();
