/**
 * hungtech Portfolio – Main JavaScript
 * Features: Theme toggle, Mobile drawer, Scroll spy, Scroll reveal,
 *           Skill progress (once), Global search (desktop + mobile), Chat widget
 */
const _scriptSrc = document.currentScript?.src || '';
const _baseUrl   = _scriptSrc.split('/public')[0] || '';

document.addEventListener('DOMContentLoaded', () => {
    const html = document.documentElement;
    const isEN = (html.getAttribute('lang') || 'vi').toLowerCase().startsWith('en');

    const i18n = isEN
        ? {
            chatWelcomeTitle: 'Admin · Auto',
            chatWelcomeBody:  'How can I help you? Leave a message and I will reply soon.',
            chatSendError:    'Could not send message. Please try again.',
            searchEmpty:      'No results found.',
            types: {
                project:    'Project',
                post:       'Article',
                section:    'Section',
                skill:      'Skill',
                experience: 'Experience',
            },
        }
        : {
            chatWelcomeTitle: 'Admin · Tự động',
            chatWelcomeBody:  'Tôi có thể giúp gì cho bạn? Hãy để lại tin nhắn nhé.',
            chatSendError:    'Không thể gửi tin nhắn. Vui lòng thử lại.',
            searchEmpty:      'Không tìm thấy kết quả.',
            types: {
                project:    'Dự án',
                post:       'Bài viết',
                section:    'Mục trang',
                skill:      'Kỹ năng',
                experience: 'Kinh nghiệm',
            },
        };

    // ─── 1. DARK / LIGHT THEME TOGGLE ────────────────────────────────────────
    const themeBtn = document.getElementById('theme-toggle');
    const moonIcon = document.getElementById('icon-moon');
    const sunIcon  = document.getElementById('icon-sun');

    function applyTheme(theme) {
        html.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        if (moonIcon && sunIcon) {
            moonIcon.style.display = theme === 'dark' ? 'block' : 'none';
            sunIcon.style.display  = theme === 'light' ? 'block' : 'none';
        }
        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) metaTheme.setAttribute('content', theme === 'dark' ? '#121212' : '#FFFFFF');
    }

    applyTheme(localStorage.getItem('theme') || 'dark');

    themeBtn?.addEventListener('click', () => {
        const current = html.getAttribute('data-theme') || 'dark';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });

    // ─── 2. MOBILE MENU DRAWER ───────────────────────────────────────────────
    const hamburger = document.getElementById('hamburger');
    const navLinks  = document.getElementById('nav-links');
    const backdrop  = document.getElementById('nav-backdrop');

    function setMobileMenu(open) {
        if (!navLinks) return;
        navLinks.classList.toggle('mobile-open', open);
        backdrop?.classList.toggle('open', open);
        document.body.classList.toggle('nav-open', open);
        hamburger?.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    hamburger?.addEventListener('click', () => {
        setMobileMenu(!navLinks?.classList.contains('mobile-open'));
    });

    backdrop?.addEventListener('click', () => setMobileMenu(false));

    navLinks?.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => setMobileMenu(false));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navLinks?.classList.contains('mobile-open')) {
            setMobileMenu(false);
        }
    });

    // ─── 3. NAVBAR ACTIVE LINK / SCROLL SPY ──────────────────────────────────
    function normalizePath(p) {
        return (p || '/').replace(/\/+$/, '') || '/';
    }

    function highlightNavLink() {
        const isHome = document.getElementById('hero') !== null;
        const currentPath = normalizePath(window.location.pathname);

        if (!isHome) {
            document.querySelectorAll('.nav-links a').forEach(a => {
                const rawHref = a.getAttribute('href') || '';
                if (!rawHref || rawHref.startsWith('#') || rawHref.includes('/#')) {
                    a.classList.remove('active');
                    return;
                }
                try {
                    const linkPath = normalizePath(new URL(rawHref, window.location.origin).pathname);
                    const isActive = linkPath !== '/' && (currentPath === linkPath || currentPath.startsWith(linkPath + '/'));
                    a.classList.toggle('active', isActive);
                } catch {
                    a.classList.remove('active');
                }
            });
            return;
        }

        const sections = document.querySelectorAll('section[id], footer[id]');
        let current = '';
        const atBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 40);

        if (atBottom && document.getElementById('contact')) {
            current = 'contact';
        } else {
            sections.forEach(sec => {
                if (window.scrollY >= sec.offsetTop - 130) current = sec.id;
            });
        }

        if (!current) current = 'hero';

        document.querySelectorAll('.nav-links a').forEach(a => {
            const href = a.getAttribute('href') || '';
            const match = href.endsWith('#' + current) || (current === 'projects' && href.endsWith('/projects')) || (current === 'blog' && href.endsWith('/blog'));
            a.classList.toggle('active', match);
        });
    }

    window.addEventListener('scroll', highlightNavLink, { passive: true });
    highlightNavLink();

    // ─── 4. SCROLL REVEAL (animate once) ─────────────────────────────────────
    const revealEls = document.querySelectorAll('.reveal');
    if (revealEls.length && 'IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.05 });

        revealEls.forEach(el => revealObserver.observe(el));
    } else {
        revealEls.forEach(el => el.classList.add('visible'));
    }

    // ─── 5. SKILL PROGRESS BARS (animate once) ───────────────────────────────
    const progressBars = document.querySelectorAll('.progress-fill');
    if (progressBars.length && 'IntersectionObserver' in window) {
        const progressObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const fill = entry.target;
                    fill.style.width = (fill.dataset.level || 0) + '%';
                    observer.unobserve(fill);
                }
            });
        }, { threshold: 0.1 });

        progressBars.forEach(bar => progressObserver.observe(bar));
    } else {
        progressBars.forEach(bar => { bar.style.width = (bar.dataset.level || 0) + '%'; });
    }

    // ─── 6. SMOOTH SCROLL FOR ANCHOR LINKS ───────────────────────────────────
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // ─── 7. HTML ESCAPE HELPER ───────────────────────────────────────────────
    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // ─── 8. GLOBAL SEARCH (Desktop + Mobile) ─────────────────────────────────
    function bindGlobalSearch(input, resultsBox) {
        if (!input || !resultsBox) return;
        let debounceTimer;

        input.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim();

            if (!query) {
                resultsBox.classList.remove('active');
                resultsBox.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`${_baseUrl}/api/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        resultsBox.innerHTML = '';
                        resultsBox.classList.add('active');

                        const items = [
                            ...(data.others || []),
                            ...(data.projects || []),
                            ...(data.posts || []),
                        ];

                        if (!items.length) {
                            resultsBox.innerHTML = `<div class="search-no-results">${escHtml(i18n.searchEmpty)}</div>`;
                            return;
                        }

                        resultsBox.innerHTML = items.map(item => {
                            const rawUrl = String(item.url || '#');
                            const url = /^(https?:\/\/|\/|#)/i.test(rawUrl) ? escHtml(rawUrl) : '#';
                            const typeLabel = i18n.types[item.type] || '';
                            return `
                                <a href="${url}" class="search-result-item">
                                    <span class="search-result-title">${escHtml(item.title)}</span>
                                    <span class="search-result-type">${escHtml(typeLabel)}</span>
                                </a>
                            `;
                        }).join('');
                    })
                    .catch(() => {});
            }, 250);
        });

        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !resultsBox.contains(e.target)) {
                resultsBox.classList.remove('active');
            } else if (e.target.closest('.search-result-item')) {
                resultsBox.classList.remove('active');
                setMobileMenu(false);
            }
        });

        input.addEventListener('focus', () => {
            if (input.value.trim().length > 0 && resultsBox.innerHTML !== '') {
                resultsBox.classList.add('active');
            }
        });
    }

    bindGlobalSearch(
        document.getElementById('nav-search-input'),
        document.getElementById('nav-search-results')
    );
    bindGlobalSearch(
        document.getElementById('mobile-search-input'),
        document.getElementById('mobile-search-results')
    );

    // ─── 9. CHAT WIDGET ──────────────────────────────────────────────────────
    const chatToggle   = document.getElementById('chat-toggle');
    const chatBox      = document.getElementById('chat-box');
    const chatClose    = document.getElementById('chat-close');
    const chatMessages = document.getElementById('chat-messages');
    const chatName     = document.getElementById('chat-name');
    const chatMsg      = document.getElementById('chat-msg');
    const chatSend     = document.getElementById('chat-send');
    const chatError    = document.getElementById('chat-error');

    let clientId = localStorage.getItem('chat_client_id');
    if (!clientId) {
        clientId = 'client_' + Math.random().toString(36).substring(2, 15);
        localStorage.setItem('chat_client_id', clientId);
    }

    function showChatError(msg) {
        if (!chatError) return;
        chatError.textContent = msg || '';
        chatError.style.display = msg ? 'block' : 'none';
    }

    chatToggle?.addEventListener('click', () => {
        chatBox?.classList.toggle('open');
        if (chatBox?.classList.contains('open')) {
            loadChatMessages();
            chatMsg?.focus();
        }
    });

    chatClose?.addEventListener('click', () => chatBox?.classList.remove('open'));
    chatSend?.addEventListener('click', sendMessage);
    chatMsg?.addEventListener('keydown', (e) => { if (e.key === 'Enter') sendMessage(); });

    function loadChatMessages() {
        fetch(`${_baseUrl}/api/chat/messages?client_id=${encodeURIComponent(clientId)}`)
            .then(r => r.json())
            .then(renderMessages)
            .catch(() => {});
    }

    function renderMessages(msgs) {
        if (!chatMessages) return;
        chatMessages.innerHTML = '';

        const welcomeDiv = document.createElement('div');
        welcomeDiv.className = 'chat-msg admin';
        welcomeDiv.innerHTML = `
            <span class="chat-msg-name">${escHtml(i18n.chatWelcomeTitle)}</span>
            <div class="chat-bubble">${escHtml(i18n.chatWelcomeBody)}</div>
        `;
        chatMessages.appendChild(welcomeDiv);

        if (Array.isArray(msgs)) {
            msgs.forEach(msg => {
                const div = document.createElement('div');
                div.className = 'chat-msg ' + (msg.is_admin ? 'admin' : 'visitor');
                div.innerHTML = `
                    <span class="chat-msg-name">${escHtml(msg.name)} · ${escHtml(msg.time)}</span>
                    <div class="chat-bubble">${escHtml(msg.message)}</div>
                `;
                chatMessages.appendChild(div);
            });
        }
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function sendMessage() {
        const name = chatName?.value.trim() || 'Visitor';
        const message = chatMsg?.value.trim();
        if (!message) return;

        showChatError('');
        fetch(`${_baseUrl}/api/chat/send`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, message, client_id: clientId }),
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                if (chatMsg) chatMsg.value = '';
                loadChatMessages();
            } else {
                showChatError(data.error || i18n.chatSendError);
            }
        })
        .catch(() => showChatError(i18n.chatSendError));
    }
});
