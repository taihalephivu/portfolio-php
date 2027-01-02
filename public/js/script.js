/**
 * hungtech Portfolio – Main JavaScript
 * Features: Theme toggle, Scroll reveal, Skill progress, Project search, Chat widget, Hamburger menu
 */
// Detect base URL from script path before DOMContentLoaded
const _scriptSrc = document.currentScript?.src || '';
const _baseUrl   = _scriptSrc.split('/public')[0] || '';

document.addEventListener('DOMContentLoaded', () => {

    // ─────────────────────────────────────────────────────────────────────────
    // 1. DARK / LIGHT THEME TOGGLE
    // ─────────────────────────────────────────────────────────────────────────
    const themeBtn = document.getElementById('theme-toggle');
    const moonIcon = document.getElementById('icon-moon');
    const sunIcon  = document.getElementById('icon-sun');
    const html     = document.documentElement;

    const savedTheme = localStorage.getItem('theme') || 'dark';
    applyTheme(savedTheme);

    themeBtn?.addEventListener('click', () => {
        const current = html.getAttribute('data-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });

    window.addEventListener('storage', (e) => {
        if (e.key === 'theme' && (e.newValue === 'light' || e.newValue === 'dark')) {
            applyTheme(e.newValue);
        }
    });

    function applyTheme(theme) {
        html.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        if (moonIcon && sunIcon) {
            moonIcon.style.display = theme === 'dark' ? 'block' : 'none';
            sunIcon.style.display  = theme === 'light' ? 'block' : 'none';
        }
        const metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.setAttribute('content', theme === 'dark' ? '#191919' : '#F5F1E8');
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. HAMBURGER MOBILE MENU
    // ─────────────────────────────────────────────────────────────────────────
    const hamburger   = document.getElementById('hamburger');
    const navLinks    = document.getElementById('nav-links');
    const navBackdrop = document.getElementById('nav-backdrop');

    function setMobileMenu(open) {
        if (!navLinks) return;
        navLinks.classList.toggle('mobile-open', open);
        hamburger?.classList.toggle('is-open', open);
        hamburger?.setAttribute('aria-expanded', open ? 'true' : 'false');
        navBackdrop?.classList.toggle('open', open);
        document.body.classList.toggle('menu-open', open);
    }

    hamburger?.addEventListener('click', () => {
        const willOpen = !navLinks?.classList.contains('mobile-open');
        setMobileMenu(willOpen);
    });

    navBackdrop?.addEventListener('click', () => setMobileMenu(false));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && navLinks?.classList.contains('mobile-open')) {
            setMobileMenu(false);
        }
    });

    // Close menu when a link is clicked
    navLinks?.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => setMobileMenu(false));
    });

    // ─────────────────────────────────────────────────────────────────────────
    // 3. NAVBAR: scroll shadow + active link highlight + Back to Top
    // ─────────────────────────────────────────────────────────────────────────
    const navbar = document.getElementById('navbar');
    const backToTop = document.getElementById('back-to-top');
    const chatWidget = document.getElementById('chat-widget');

    window.addEventListener('scroll', () => {
        if (navbar) {
            navbar.style.boxShadow = window.scrollY > 16
                ? '0 2px 12px rgba(0, 0, 0, 0.06)'
                : 'none';
        }
        // Show/hide back-to-top button and shift chat widget
        if (backToTop) {
            const isScrolled = window.scrollY > 300;
            backToTop.classList.toggle('visible', isScrolled);
            if (chatWidget) {
                chatWidget.classList.toggle('shifted-up', isScrolled);
            }
        }
        highlightNavLink();
    }, { passive: true });

    // Back to top – smooth scroll
    backToTop?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    function highlightNavLink() {
        const isHome = document.getElementById('hero') !== null;
        const path = window.location.pathname;
        
        if (!isHome) {
            // Subpage logic (Blog, CV)
            document.querySelectorAll('.nav-links a').forEach(a => {
                const href = a.getAttribute('href') || '';
                // Check if the link points to the current path (e.g., /blog)
                const isActive = href.includes(path);
                a.classList.toggle('active', isActive);
            });
            return;
        }

        // Homepage scroll spy
        const sections = document.querySelectorAll('section[id], header[id], footer[id]');
        let current = '';
        sections.forEach(sec => {
            if (window.scrollY >= sec.offsetTop - 120) current = sec.id;
        });
        
        document.querySelectorAll('.nav-links a').forEach(a => {
            if (current) {
                a.classList.toggle('active', a.getAttribute('href')?.includes('#' + current));
            } else {
                a.classList.remove('active');
            }
        });
        // If at very top, highlight first item
        if (!current && window.scrollY < 100) {
            const firstNav = document.querySelector('.nav-links a');
            if (firstNav) firstNav.classList.add('active');
        }
    }
    
    // Call once on load
    highlightNavLink();

    // ─────────────────────────────────────────────────────────────────────────
    // 4. SCROLL REVEAL
    // ─────────────────────────────────────────────────────────────────────────
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

    // ─────────────────────────────────────────────────────────────────────────
    // 5. SKILL PROGRESS BARS – animate on scroll
    // ─────────────────────────────────────────────────────────────────────────
    const progressObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const fill = entry.target;
                fill.style.width = (fill.dataset.level || 0) + '%';
            } else {
                entry.target.style.width = '0%';
            }
        });
    }, { threshold: 0.15 });

    document.querySelectorAll('.progress-fill').forEach(bar => progressObserver.observe(bar));


    // ─────────────────────────────────────────────────────────────────────────
    // 7. CHAT WIDGET
    // ─────────────────────────────────────────────────────────────────────────
    const chatToggle   = document.getElementById('chat-toggle');
    const chatBox      = document.getElementById('chat-box');
    const chatClose    = document.getElementById('chat-close');
    const chatMessages = document.getElementById('chat-messages');
    const chatName     = document.getElementById('chat-name');
    const chatMsg      = document.getElementById('chat-msg');
    const chatSend     = document.getElementById('chat-send');

    // Use global base URL detected outside DOMContentLoaded
    const baseUrl = _baseUrl;

    let clientId = localStorage.getItem('chat_client_id');
    if (!clientId) {
        clientId = 'client_' + Math.random().toString(36).substring(2, 15);
        localStorage.setItem('chat_client_id', clientId);
    }

    chatToggle?.addEventListener('click', () => {
        chatBox?.classList.toggle('open');
        if (chatBox?.classList.contains('open')) {
            loadChatMessages();
        }
    });

    chatClose?.addEventListener('click', () => chatBox?.classList.remove('open'));

    chatSend?.addEventListener('click', sendMessage);
    chatMsg?.addEventListener('keydown', e => { if (e.key === 'Enter') sendMessage(); });

    function loadChatMessages() {
        fetch(baseUrl + '/api/chat/messages?client_id=' + encodeURIComponent(clientId))
            .then(r => r.json())
            .then(msgs => renderMessages(msgs))
            .catch(() => {});
    }

    function renderMessages(msgs) {
        if (!chatMessages) return;
        chatMessages.innerHTML = '';
        
        // Default welcome message
        const welcomeDiv = document.createElement('div');
        welcomeDiv.className = 'chat-msg admin';
        welcomeDiv.innerHTML = `
            <span class="chat-msg-name">Admin · Tự động</span>
            <div class="chat-bubble">Tôi có thể giúp gì cho bạn, hãy liên hệ với tôi!!!</div>
        `;
        chatMessages.appendChild(welcomeDiv);

        if (!msgs || !msgs.length) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
            return;
        }
        msgs.forEach(msg => {
            const isAdmin = msg.is_admin;
            const div = document.createElement('div');
            div.className = 'chat-msg ' + (isAdmin ? 'admin' : 'visitor');
            div.innerHTML = `
                <span class="chat-msg-name">${escHtml(msg.name)} · ${escHtml(msg.time)}</span>
                <div class="chat-bubble">${escHtml(msg.message)}</div>
            `;
            chatMessages.appendChild(div);
        });
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function sendMessage() {
        const name = chatName?.value.trim() || 'Visitor';
        const message = chatMsg?.value.trim();
        if (!message) return;

        fetch(baseUrl + '/api/chat/send', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, message, client_id: clientId }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (chatMsg) chatMsg.value = '';
                loadChatMessages();
            }
        })
        .catch(() => {});
    }

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 8. COUNTER ANIMATION (Stats)
    // ─────────────────────────────────────────────────────────────────────────
    const statNums = document.querySelectorAll('.stat-num');
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.animated) {
                entry.target.dataset.animated = 'true';
                // Simple pop-in effect
                entry.target.style.transform = 'scale(0.8)';
                entry.target.style.transition = 'transform 0.4s cubic-bezier(0.34,1.56,0.64,1)';
                requestAnimationFrame(() => {
                    entry.target.style.transform = 'scale(1)';
                });
            }
        });
    }, { threshold: 0.5 });
    statNums.forEach(el => counterObserver.observe(el));

    // ─────────────────────────────────────────────────────────────────────────
    // 9. SMOOTH SCROLL for anchor links
    // ─────────────────────────────────────────────────────────────────────────
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
    // ─────────────────────────────────────────────────────────────────────────
    // 10. TYPEWRITER EFFECT FOR HERO NAME
    // ─────────────────────────────────────────────────────────────────────────
    const heroName = document.querySelector('.hero-name');
    if (heroName) {
        const text = heroName.textContent.trim();
        heroName.textContent = '';
        let i = 0;
        function typeWriter() {
            if (i < text.length) {
                heroName.textContent += text.charAt(i);
                i++;
                setTimeout(typeWriter, Math.random() * 50 + 80); // random delay between 80-130ms for natural feel
            }
        }
        setTimeout(typeWriter, 500); // Start after fadeUp animation
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 11. NAV GLOBAL SEARCH (Desktop + Mobile Drawer)
    // ─────────────────────────────────────────────────────────────────────────
    function setupGlobalSearch(inputEl, resultsEl, closeMenuOnClick = false) {
        if (!inputEl || !resultsEl) return;
        let debounceTimer;

        inputEl.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim();

            if (query.length === 0) {
                resultsEl.classList.remove('active');
                resultsEl.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`${_baseUrl}/api/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        resultsEl.innerHTML = '';
                        resultsEl.classList.add('active');

                        let total = (data.projects?.length || 0) + (data.posts?.length || 0) + (data.others?.length || 0);

                        if (total === 0) {
                            const noRes = document.documentElement.lang === 'en' ? 'No results found.' : 'Không tìm thấy kết quả.';
                            resultsEl.innerHTML = `<div class="search-no-results">${noRes}</div>`;
                            return;
                        }

                        const isEn = document.documentElement.lang === 'en';
                        const renderItem = (item) => {
                            let typeLabel = '';
                            if (item.type === 'project') typeLabel = isEn ? 'Project' : 'Dự án';
                            else if (item.type === 'post') typeLabel = isEn ? 'Post' : 'Bài viết';
                            else if (item.type === 'section') typeLabel = isEn ? 'Section' : 'Mục trang';
                            else if (item.type === 'skill') typeLabel = isEn ? 'Skill' : 'Kỹ năng';
                            else if (item.type === 'experience') typeLabel = isEn ? 'Experience' : 'Kinh nghiệm';

                            let rawUrl = String(item.url || '#');
                            let url = /^(https?:\/\/|\/|#)/i.test(rawUrl) ? escHtml(rawUrl) : '#';

                            return `
                            <a href="${url}" class="search-result-item">
                                <span class="search-result-title">${escHtml(item.title)}</span>
                                <span class="search-result-type">${typeLabel}</span>
                            </a>
                            `;
                        };

                        let html = '';
                        if (data.others?.length) {
                            data.others.forEach(p => { html += renderItem(p); });
                        }
                        if (data.projects?.length) {
                            data.projects.forEach(p => { html += renderItem(p); });
                        }
                        if (data.posts?.length) {
                            data.posts.forEach(p => { html += renderItem(p); });
                        }

                        resultsEl.innerHTML = html;
                    })
                    .catch(err => console.error('Search error:', err));
            }, 300);
        });

        document.addEventListener('click', (e) => {
            if (!inputEl.contains(e.target) && !resultsEl.contains(e.target)) {
                resultsEl.classList.remove('active');
            } else if (e.target.closest('.search-result-item')) {
                resultsEl.classList.remove('active');
                if (closeMenuOnClick) setMobileMenu(false);
            }
        });

        inputEl.addEventListener('focus', () => {
            if (inputEl.value.trim().length > 0 && resultsEl.innerHTML !== '') {
                resultsEl.classList.add('active');
            }
        });
    }

    setupGlobalSearch(
        document.getElementById('nav-search-input'),
        document.getElementById('nav-search-results'),
        false
    );
    setupGlobalSearch(
        document.getElementById('mobile-search-input'),
        document.getElementById('mobile-search-results'),
        true
    );

    // ─────────────────────────────────────────────────────────────────────────
    // 8. BLOG POST TABLE OF CONTENTS (scroll-spy + mobile auto-close)
    // ─────────────────────────────────────────────────────────────────────────
    const blogContent = document.getElementById('blog-content');
    const tocLinks = document.querySelectorAll('.post-toc-link[data-toc-id]');
    if (blogContent && tocLinks.length > 0) {
        const headings = Array.from(blogContent.querySelectorAll('h1[id], h2[id], h3[id]'));
        const mobileToc = document.getElementById('post-toc-mobile');

        const setActiveToc = (id) => {
            tocLinks.forEach(link => {
                const isActive = link.dataset.tocId === id;
                link.classList.toggle('active', isActive);
            });
        };

        const syncTocOnScroll = () => {
            if (headings.length === 0) return;
            const offset = 110;
            let activeId = headings[0].id;
            for (const h of headings) {
                if (h.getBoundingClientRect().top <= offset) {
                    activeId = h.id;
                } else {
                    break;
                }
            }
            setActiveToc(activeId);
        };

        window.addEventListener('scroll', syncTocOnScroll, { passive: true });
        syncTocOnScroll();

        tocLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (link.dataset.tocId) setActiveToc(link.dataset.tocId);
                if (mobileToc && mobileToc.open && mobileToc.contains(link)) {
                    mobileToc.open = false;
                }
            });
        });
    }

});
