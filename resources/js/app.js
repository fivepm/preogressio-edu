import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

function initThemeToggle() {
    const toggles = Array.from(document.querySelectorAll('[data-theme-toggle]'));
    if (toggles.length === 0) return;

    const metaTheme = document.getElementById('meta-theme-color');
    const STORAGE_KEY = 'progressio_theme';

    const syncButtons = (isDark) => {
        toggles.forEach((btn) => {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute(
                'aria-label',
                isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'
            );
            btn.querySelector('[data-theme-icon="moon"]')?.classList.toggle('hidden', isDark);
            btn.querySelector('[data-theme-icon="sun"]')?.classList.toggle('hidden', !isDark);
        });
        if (metaTheme) {
            metaTheme.setAttribute('content', isDark ? '#071525' : '#003461');
        }
    };

    const applyTheme = (isDark, persist = false) => {
        document.documentElement.classList.toggle('dark', isDark);
        syncButtons(isDark);
        if (persist) {
            try {
                window.localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light');
            } catch {}
        }
    };

    syncButtons(document.documentElement.classList.contains('dark'));

    toggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextIsDark = !document.documentElement.classList.contains('dark');
            applyTheme(nextIsDark, true);
        });
    });
}

function initStickyHeader() {
    const header = document.getElementById('site-header');
    const mobileToggle = document.getElementById('mobile-menu-toggle');
    if (!header) return;

    const syncHeaderState = () => {
        const isMenuOpen = mobileToggle?.getAttribute('aria-expanded') === 'true';
        const isScrolled = window.scrollY > 24 || isMenuOpen;
        header.dataset.scrolled = String(isScrolled);
    };

    syncHeaderState();
    window.addEventListener('scroll', syncHeaderState, { passive: true });
    window.addEventListener('header:sync', syncHeaderState);
}

function initMobileNav() {
    const toggle = document.getElementById('mobile-menu-toggle');
    const drawer = document.getElementById('mobile-nav');
    if (!toggle || !drawer) return;

    const openIcon = toggle.querySelector('[data-menu-icon="open"]');
    const closeIcon = toggle.querySelector('[data-menu-icon="close"]');

    const setOpen = (isOpen) => {
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
        drawer.classList.toggle('hidden', !isOpen);
        openIcon?.classList.toggle('hidden', isOpen);
        closeIcon?.classList.toggle('hidden', !isOpen);
        window.dispatchEvent(new CustomEvent('header:sync'));
    };

    toggle.addEventListener('click', () => {
        const currentlyOpen = toggle.getAttribute('aria-expanded') === 'true';
        setOpen(!currentlyOpen);
    });

    drawer.querySelectorAll('[data-mobile-nav-link]').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
}

function initCatDemo() {
    const widget = document.getElementById('cat-demo-widget');
    if (!widget) return;

    let questions = [];
    try {
        questions = JSON.parse(widget.dataset.catQuestions || '[]');
    } catch {
        questions = [];
    }

    const badgeEl = document.getElementById('cat-question-badge');
    const subtopicEl = document.getElementById('cat-subtopic');
    const questionTextEl = document.getElementById('cat-question-text');
    const optionsContainer = document.getElementById('cat-options-container');
    const feedback = document.getElementById('cat-feedback');
    const feedbackStatus = document.getElementById('cat-feedback-status');
    const feedbackExplanation = document.getElementById('cat-feedback-explanation');
    const resetBtn = document.getElementById('cat-reset-btn');
    const nextQuestionBtn = document.getElementById('cat-next-question-btn');

    const STORAGE_KEY = 'progressio_last_tiu_index';
    let currentIndex = 0;

    const pickNextRandomIndex = (excludeIndex) => {
        if (questions.length <= 1) return 0;
        const candidates = [];
        for (let i = 0; i < questions.length; i++) {
            if (i !== excludeIndex) candidates.push(i);
        }
        return candidates[Math.floor(Math.random() * candidates.length)];
    };

    const getOptions = () => Array.from(widget.querySelectorAll('[data-cat-option]'));

    const resetFeedback = () => {
        getOptions().forEach((btn) => {
            btn.setAttribute('aria-pressed', 'false');
            btn.classList.remove('is-correct', 'is-wrong');
        });
        if (feedback) {
            feedback.classList.add('hidden');
            feedback.classList.remove(
                'border-green-700/30',
                'bg-green-50',
                'dark:border-green-500/40',
                'dark:bg-[#063B27]',
                'border-red-700/30',
                'bg-red-50',
                'dark:border-red-400/40',
                'dark:bg-[#451219]'
            );
        }
    };

    const renderQuestion = (index) => {
        if (!questions[index]) return;
        currentIndex = index;
        const q = questions[index];
        widget.dataset.correctKey = q.correct_key;

        if (badgeEl) badgeEl.textContent = `Soal ${index + 1} dari ${questions.length} TIU`;
        if (subtopicEl) subtopicEl.textContent = q.subtopic;
        if (questionTextEl) questionTextEl.textContent = q.question;
        if (feedbackExplanation) feedbackExplanation.textContent = q.explanation;

        if (optionsContainer) {
            const buttons = getOptions();
            q.options.forEach((opt, i) => {
                const btn = buttons[i];
                if (!btn) return;
                btn.dataset.catOption = opt.key;
                const keyBadge = btn.querySelector('span:first-child');
                const textEl = btn.querySelector('[data-cat-option-text]');
                if (keyBadge) keyBadge.textContent = opt.key;
                if (textEl) textEl.textContent = opt.text;
            });
        }

        resetFeedback();

        try {
            window.localStorage.setItem(STORAGE_KEY, String(index));
        } catch { }
    };

    // Pick a fresh random TIU question different from the last visit/refresh
    if (questions.length > 0) {
        let lastIndex = -1;
        try {
            const saved = window.localStorage.getItem(STORAGE_KEY);
            if (saved !== null) lastIndex = Number.parseInt(saved, 10);
        } catch { }
        renderQuestion(pickNextRandomIndex(lastIndex));
    }

    getOptions().forEach((btn) => {
        btn.addEventListener('click', () => {
            const correctKey = widget.dataset.correctKey;
            const chosenKey = btn.dataset.catOption;
            const isCorrect = chosenKey === correctKey;

            window.dispatchEvent(new CustomEvent('cat:interacted'));

            getOptions().forEach((item) => {
                const key = item.dataset.catOption;
                item.setAttribute('aria-pressed', String(key === chosenKey));
                item.classList.remove('is-correct', 'is-wrong');

                if (key === correctKey) {
                    item.classList.add('is-correct');
                } else if (key === chosenKey && !isCorrect) {
                    item.classList.add('is-wrong');
                }
            });

            if (feedback && feedbackStatus) {
                feedback.classList.remove(
                    'hidden',
                    'border-green-700/30',
                    'bg-green-50',
                    'dark:border-green-500/40',
                    'dark:bg-[#063B27]',
                    'border-red-700/30',
                    'bg-red-50',
                    'dark:border-red-400/40',
                    'dark:bg-[#451219]'
                );

                if (isCorrect) {
                    feedback.classList.add(
                        'border-green-700/30',
                        'bg-green-50',
                        'dark:border-green-500/40',
                        'dark:bg-[#063B27]'
                    );
                    feedbackStatus.textContent = `Jawaban tepat. Pilihan ${correctKey} benar.`;
                    feedbackStatus.className = 'font-bold text-green-800 dark:text-green-300';
                } else {
                    feedback.classList.add(
                        'border-red-700/30',
                        'bg-red-50',
                        'dark:border-red-400/40',
                        'dark:bg-[#451219]'
                    );
                    feedbackStatus.textContent = `Belum tepat. Kamu memilih ${chosenKey}, jawaban yang benar adalah ${correctKey}.`;
                    feedbackStatus.className = 'font-bold text-red-800 dark:text-red-300';
                }
            }
        });
    });

    resetBtn?.addEventListener('click', () => {
        resetFeedback();
        getOptions()[0]?.focus();
    });

    nextQuestionBtn?.addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('cat:interacted'));
        renderQuestion(pickNextRandomIndex(currentIndex));
        getOptions()[0]?.focus();
    });
}

function initHeroCarousel() {
    const root = document.getElementById('hero-carousel');
    if (!root) return;

    const slides = Array.from(root.querySelectorAll('[data-carousel-slide]'));
    const dots = Array.from(root.querySelectorAll('[data-carousel-dot]'));
    const prevBtn = document.getElementById('carousel-prev');
    const nextBtn = document.getElementById('carousel-next');

    if (slides.length <= 1) return;

    const intervalMs = Number.parseInt(root.dataset.interval || '5000', 10);
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let activeIndex = 0;
    let isHovering = false;
    let isCatLocked = false;
    let timerId = null;

    const stopTimer = () => {
        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    const startTimer = () => {
        stopTimer();
        if (prefersReducedMotion || isHovering || isCatLocked) return;
        timerId = window.setInterval(() => {
            goToSlide((activeIndex + 1) % slides.length, 1);
        }, intervalMs);
    };

    const goToSlide = (index, direction = 1) => {
        const nextIndex = (index + slides.length) % slides.length;
        if (nextIndex === activeIndex) return;

        activeIndex = nextIndex;
        const activeSlide = slides[activeIndex];

        slides.forEach((slide, i) => {
            slide.classList.toggle('hidden', i !== activeIndex);
        });

        dots.forEach((dot, i) => {
            const isActive = i === activeIndex;
            dot.setAttribute('aria-selected', String(isActive));
            const visual = dot.querySelector('[data-dot-visual]');
            if (visual) {
                visual.classList.toggle('w-6', isActive);
                visual.classList.toggle('bg-yellow', isActive);
                visual.classList.toggle('w-2.5', !isActive);
                visual.classList.toggle('bg-white/40', !isActive);
            }
        });

        if (!prefersReducedMotion && activeSlide) {
            gsap.killTweensOf(activeSlide);
            gsap.fromTo(
                activeSlide,
                { x: direction > 0 ? 56 : -56, opacity: 0 },
                { x: 0, opacity: 1, duration: 0.42, ease: 'power3.out', clearProps: 'transform,opacity' }
            );
        }
    };

    prevBtn?.addEventListener('click', () => {
        isCatLocked = false;
        goToSlide(activeIndex - 1, -1);
        startTimer();
    });

    nextBtn?.addEventListener('click', () => {
        isCatLocked = false;
        goToSlide(activeIndex + 1, 1);
        startTimer();
    });

    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            const idx = Number.parseInt(dot.dataset.carouselDot || '0', 10);
            const direction = idx > activeIndex ? 1 : -1;
            isCatLocked = false;
            goToSlide(idx, direction);
            startTimer();
        });
    });

    root.addEventListener('mouseenter', () => {
        isHovering = true;
        stopTimer();
    });

    root.addEventListener('mouseleave', () => {
        isHovering = false;
        startTimer();
    });

    window.addEventListener('cat:interacted', () => {
        isCatLocked = true;
        stopTimer();
    });

    // Touch swipe support on mobile
    let touchStartX = 0;
    root.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0]?.clientX ?? 0;
    }, { passive: true });

    root.addEventListener('touchend', (e) => {
        const touchEndX = e.changedTouches[0]?.clientX ?? 0;
        const delta = touchEndX - touchStartX;
        if (Math.abs(delta) > 45) {
            const dir = delta < 0 ? 1 : -1;
            isCatLocked = false;
            goToSlide(activeIndex + dir, dir);
            startTimer();
        }
    }, { passive: true });

    startTimer();
}

function initFaqAccordion() {
    const triggers = document.querySelectorAll('[data-faq-trigger]');
    triggers.forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const panelId = trigger.getAttribute('aria-controls');
            const panel = panelId ? document.getElementById(panelId) : null;
            const icon = trigger.querySelector('[data-faq-icon]');
            if (!panel) return;

            const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
            const nextState = !isExpanded;

            trigger.setAttribute('aria-expanded', String(nextState));
            panel.dataset.open = String(nextState);
            icon?.classList.toggle('rotate-45', nextState);
        });
    });
}

function initScrollAnimations() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const skdSection = document.querySelector('[data-skd-section]');
    if (skdSection) {
        const bars = skdSection.querySelectorAll('[data-skd-bar]');
        gsap.from(bars, {
            scaleX: 0,
            transformOrigin: 'left center',
            duration: 0.75,
            stagger: 0.12,
            ease: 'power2.out',
            scrollTrigger: {
                trigger: skdSection,
                start: 'top 82%',
                once: true,
            },
        });
    }

    const flowSection = document.querySelector('[data-learning-flow]');
    if (flowSection) {
        const mm = gsap.matchMedia();

        mm.add('(min-width: 1024px)', () => {
            const path = flowSection.querySelector('[data-flow-path-desktop]');
            const arrowhead = flowSection.querySelector('[data-flow-arrowhead-desktop]');
            if (!path) return;

            const length = path.getTotalLength();
            gsap.set(path, { strokeDasharray: length, strokeDashoffset: length });

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: flowSection,
                    start: 'top 76%',
                    end: 'center 52%',
                    scrub: 0.5,
                },
            });

            tl.to(path, { strokeDashoffset: 0, ease: 'none', duration: 0.9 });
            if (arrowhead) {
                gsap.set(arrowhead, { opacity: 0 });
                tl.to(arrowhead, { opacity: 1, duration: 0.1 }, 0.88);
            }
        });

        mm.add('(max-width: 1023px)', () => {
            const path = flowSection.querySelector('[data-flow-path-mobile]');
            const arrowhead = flowSection.querySelector('[data-flow-arrowhead-mobile]');
            if (!path) return;

            const length = path.getTotalLength();
            gsap.set(path, { strokeDasharray: length, strokeDashoffset: length });

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: flowSection,
                    start: 'top 78%',
                    end: 'bottom 78%',
                    scrub: 0.5,
                },
            });

            tl.to(path, { strokeDashoffset: 0, ease: 'none', duration: 0.92 });
            if (arrowhead) {
                gsap.set(arrowhead, { opacity: 0 });
                tl.to(arrowhead, { opacity: 1, duration: 0.08 }, 0.9);
            }
        });
    }

    document.querySelectorAll('[data-reveal-group]').forEach((group) => {
        gsap.from(group, {
            y: 16,
            opacity: 0,
            duration: 0.55,
            ease: 'power2.out',
            clearProps: 'transform,opacity',
            scrollTrigger: {
                trigger: group,
                start: 'top 86%',
                once: true,
            },
        });
    });
}

function initPortalModal() {
    const dialog = document.getElementById('portal-modal');
    if (!dialog) return;

    const openers = document.querySelectorAll('[data-open-portal-modal]');
    const closers = dialog.querySelectorAll('[data-close-portal-modal]');

    openers.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!dialog.open) dialog.showModal();
        });
    });

    closers.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (dialog.open) dialog.close();
        });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
}

function initFormLoadingStates() {
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-submit-button]');
            if (!button || button.disabled) return;

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            const spinner = button.querySelector('[data-button-spinner]');
            const label = button.querySelector('[data-button-label]');
            const loadingText = button.dataset.loadingText;

            spinner?.classList.remove('hidden');
            if (label && loadingText) {
                label.textContent = loadingText;
            }
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.passwordToggle;
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(isHidden));
            btn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            btn.querySelector('[data-eye-icon="show"]')?.classList.toggle('hidden', isHidden);
            btn.querySelector('[data-eye-icon="hide"]')?.classList.toggle('hidden', !isHidden);
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copyText || '';
            if (!text) return;

            const originalLabel = btn.textContent;
            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = 'Tersalin';
                window.setTimeout(() => {
                    btn.textContent = originalLabel;
                }, 1800);
            } catch {
                btn.textContent = 'Gagal menyalin';
                window.setTimeout(() => {
                    btn.textContent = originalLabel;
                }, 1800);
            }
        });
    });
}

function initPaymentStatusPolling() {
    const container = document.querySelector('[data-payment-poll-url]');
    if (!container) return;

    const url = container.dataset.paymentPollUrl;
    const intervalMs = Number(container.dataset.paymentPollInterval || 5000);
    const refreshBtn = container.querySelector('[data-payment-poll-refresh]');
    const badge = container.querySelector('[data-payment-status-badge]');
    const note = container.querySelector('[data-payment-poll-note]');
    if (!url) return;

    let timerId = null;
    let isChecking = false;

    const pollOnce = async (manual = false) => {
        if (isChecking) return;
        isChecking = true;

        const originalBtnText = refreshBtn ? refreshBtn.textContent : '';
        if (manual && refreshBtn) {
            refreshBtn.disabled = true;
            refreshBtn.textContent = 'Memeriksa...';
        }

        try {
            const targetUrl = manual
                ? `${url}${url.includes('?') ? '&' : '?'}sync=1`
                : url;

            const response = await fetch(targetUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;

            const data = await response.json();
            if (badge && data.status_label) {
                badge.textContent = data.status_label;
            }

            if (!data.is_pending) {
                if (timerId) window.clearInterval(timerId);
                if (note) {
                    note.textContent = data.is_paid
                        ? 'Pembayaran terkonfirmasi! Memuat halaman...'
                        : `Status diperbarui: ${data.status_label}. Memuat halaman...`;
                }
                window.location.reload();
                return;
            }

            if (note) {
                const timeSuffix = data.checked_at ? ` (terakhir diperiksa ${data.checked_at})` : '';
                note.textContent = `Status: ${data.status_label || 'Menunggu Pembayaran'}${timeSuffix}.`;
            }
        } catch {
            if (manual && note) {
                note.textContent = 'Gagal memeriksa status saat ini. Silakan coba lagi.';
            }
        } finally {
            isChecking = false;
            if (manual && refreshBtn) {
                refreshBtn.disabled = false;
                refreshBtn.textContent = originalBtnText;
            }
        }
    };

    timerId = window.setInterval(() => pollOnce(false), Math.max(intervalMs, 3000));
    refreshBtn?.addEventListener('click', () => {
        pollOnce(true);
    });
}

function initQrisDownload() {
    const button = document.querySelector('[data-download-qris]');
    if (!button) return;

    const loadQrImage = () => new Promise((resolve, reject) => {
        const svgEl = document.querySelector('[data-qris-svg] svg');
        if (svgEl) {
            const serializer = new XMLSerializer();
            const svgMarkup = serializer.serializeToString(svgEl);
            const blob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                resolve(img);
            };
            img.onerror = (err) => {
                URL.revokeObjectURL(url);
                reject(err);
            };
            img.src = url;
            return;
        }

        const existingImg = document.querySelector('img[alt^="Kode QRIS"]');
        if (existingImg) {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = existingImg.src;
            return;
        }

        reject(new Error('QRIS tidak ditemukan.'));
    });

    const wrapText = (ctx, text, maxWidth) => {
        const words = String(text || '').split(/\s+/);
        const lines = [];
        let current = '';
        for (const word of words) {
            const candidate = current ? `${current} ${word}` : word;
            if (ctx.measureText(candidate).width <= maxWidth) {
                current = candidate;
            } else {
                if (current) lines.push(current);
                current = word;
            }
        }
        if (current) lines.push(current);
        return lines.slice(0, 2);
    };

    button.addEventListener('click', async () => {
        const labelSpan = button.querySelector('span');
        const originalText = labelSpan ? labelSpan.textContent : button.textContent;
        button.disabled = true;
        if (labelSpan) labelSpan.textContent = 'Menyiapkan gambar...';

        try {
            const qrImage = await loadQrImage();
            const width = 900;
            const height = 1280;
            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            if (!ctx) throw new Error('Canvas tidak tersedia.');

            // Latar kartu putih
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, width, height);

            // Header navy + aksen emas sesuai DESIGN.md
            ctx.fillStyle = '#003461';
            ctx.fillRect(0, 0, width, 168);
            ctx.fillStyle = '#F4A93C';
            ctx.fillRect(0, 168, width, 10);

            const brand = button.dataset.qrisBrand || 'Progressio Edu Solutions';
            const pkgName = button.dataset.qrisPackage || 'Paket Try Out';
            const total = button.dataset.qrisTotal || '-';
            const ref = button.dataset.qrisRef || '-';
            const expires = button.dataset.qrisExpires || '-';
            const filename = button.dataset.qrisFilename || 'qris-progressio.png';

            ctx.textAlign = 'center';
            ctx.fillStyle = '#FFFFFF';
            ctx.font = '700 38px Poppins, "Plus Jakarta Sans", sans-serif';
            ctx.fillText(brand, width / 2, 82);

            ctx.fillStyle = '#FBBC30';
            ctx.font = '600 24px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Pembayaran QRIS', width / 2, 128);

            // Nama paket
            ctx.fillStyle = '#003461';
            ctx.font = '700 30px Poppins, "Plus Jakarta Sans", sans-serif';
            const pkgLines = wrapText(ctx, pkgName, width - 120);
            pkgLines.forEach((line, idx) => {
                ctx.fillText(line, width / 2, 232 + (idx * 38));
            });

            // Bingkai QR putih bersih dengan border halus
            const qrBoxSize = 540;
            const qrBoxX = (width - qrBoxSize) / 2;
            const qrBoxY = pkgLines.length > 1 ? 300 : 272;
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize);
            ctx.strokeStyle = '#D4E0EE';
            ctx.lineWidth = 3;
            ctx.strokeRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize);

            const qrPadding = 24;
            ctx.imageSmoothingEnabled = false;
            ctx.drawImage(
                qrImage,
                qrBoxX + qrPadding,
                qrBoxY + qrPadding,
                qrBoxSize - (qrPadding * 2),
                qrBoxSize - (qrPadding * 2),
            );
            ctx.imageSmoothingEnabled = true;

            // Panel keterangan detail pembayaran di bawah QR
            const infoY = qrBoxY + qrBoxSize + 36;
            const infoX = 64;
            const infoW = width - 128;
            const infoH = 264;

            ctx.fillStyle = '#F3F6FA';
            ctx.fillRect(infoX, infoY, infoW, infoH);
            ctx.strokeStyle = '#D4E0EE';
            ctx.lineWidth = 2;
            ctx.strokeRect(infoX, infoY, infoW, infoH);

            // Total pembayaran
            ctx.textAlign = 'center';
            ctx.fillStyle = '#52637A';
            ctx.font = '600 22px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Total Pembayaran', width / 2, infoY + 46);

            ctx.fillStyle = '#003461';
            ctx.font = '700 44px Poppins, "Plus Jakarta Sans", sans-serif';
            ctx.fillText(total, width / 2, infoY + 100);

            // Garis pemisah
            ctx.strokeStyle = '#D4E0EE';
            ctx.beginPath();
            ctx.moveTo(infoX + 32, infoY + 128);
            ctx.lineTo(infoX + infoW - 32, infoY + 128);
            ctx.stroke();

            // Kode order & batas bayar
            ctx.textAlign = 'left';
            ctx.fillStyle = '#52637A';
            ctx.font = '600 22px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Kode Order', infoX + 32, infoY + 174);
            ctx.fillText('Batas Pembayaran', infoX + 32, infoY + 224);

            ctx.textAlign = 'right';
            ctx.fillStyle = '#0F2438';
            ctx.font = '700 22px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(ref, infoX + infoW - 32, infoY + 174);
            ctx.fillText(expires, infoX + infoW - 32, infoY + 224);

            // Catatan footer
            ctx.textAlign = 'center';
            ctx.fillStyle = '#52637A';
            ctx.font = '400 20px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(
                'Scan atau unggah gambar ini di aplikasi mobile banking / e-wallet Anda.',
                width / 2,
                height - 46,
            );

            const link = document.createElement('a');
            link.download = filename;
            link.href = canvas.toDataURL('image/png');
            document.body.appendChild(link);
            link.click();
            link.remove();
        } catch {
            if (labelSpan) labelSpan.textContent = 'Gagal mengunduh';
            window.setTimeout(() => {
                if (labelSpan) labelSpan.textContent = originalText;
            }, 2000);
            button.disabled = false;
            return;
        }

        if (labelSpan) labelSpan.textContent = originalText;
        button.disabled = false;
    });
}

function initAdminUi() {
    // Mobile sidebar drawers (admin & operator)
    const wireDrawer = (drawer, openBtn, closeBtn) => {
        if (!drawer || !openBtn) return;

        const openDrawer = () => {
            if (!drawer.open) {
                drawer.showModal();
                openBtn.setAttribute('aria-expanded', 'true');
            }
        };

        const closeDrawer = () => {
            if (drawer.open) {
                drawer.close();
            }
        };

        openBtn.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', closeDrawer);
        drawer.addEventListener('close', () => {
            openBtn.setAttribute('aria-expanded', 'false');
        });
        drawer.addEventListener('click', (event) => {
            const rect = drawer.getBoundingClientRect();
            const isOutside =
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom;
            if (isOutside) {
                closeDrawer();
            }
        });
    };

    wireDrawer(
        document.getElementById('admin-mobile-drawer'),
        document.querySelector('[data-admin-drawer-open]'),
        document.querySelector('[data-admin-drawer-close]'),
    );

    document.querySelectorAll('[data-drawer-open]').forEach((openBtn) => {
        const id = openBtn.dataset.drawerOpen;
        const drawer = id ? document.getElementById(id) : null;
        const closeBtn = id ? document.querySelector(`[data-drawer-close="${id}"]`) : null;
        wireDrawer(drawer, openBtn, closeBtn);
    });

    // Generic modal dialogs with light-dismiss fallback
    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.modalOpen;
            const dialog = targetId ? document.getElementById(targetId) : null;
            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('dialog.progressio-modal').forEach((dialog) => {
        dialog.querySelectorAll('[data-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => {
                if (dialog.open) dialog.close();
            });
        });

        if (!('closedBy' in HTMLDialogElement.prototype) && dialog.getAttribute('closedby') === 'any') {
            let pressedOutside = false;
            const isOutside = (e) => {
                const r = dialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = isOutside(e);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e) && dialog.open) {
                    dialog.close();
                }
            });
        }

        if (dialog.dataset.autoOpen === 'true' && !dialog.open) {
            dialog.showModal();
        }
    });

    // Dynamic Reset Password Operator modal
    const resetModal = document.getElementById('modal-reset-operator-password');
    if (resetModal) {
        const form = resetModal.querySelector('form');
        const labelEl = resetModal.querySelector('[data-reset-operator-label]');
        document.querySelectorAll('[data-reset-operator-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (form && btn.dataset.action) {
                    form.action = btn.dataset.action;
                }
                if (labelEl) {
                    labelEl.textContent = btn.dataset.operatorLabel || '';
                }
                if (!resetModal.open) resetModal.showModal();
            });
        });
    }

    // Dynamic Reset Password Master modal
    const resetMasterModal = document.getElementById('modal-reset-master-password');
    if (resetMasterModal) {
        const form = resetMasterModal.querySelector('form');
        const labelEl = resetMasterModal.querySelector('[data-reset-master-label]');
        document.querySelectorAll('[data-reset-master-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (form && btn.dataset.action) {
                    form.action = btn.dataset.action;
                }
                if (labelEl) {
                    labelEl.textContent = btn.dataset.masterLabel || '';
                }
                if (!resetMasterModal.open) resetMasterModal.showModal();
            });
        });
    }

    // Dynamic Edit Sub Material modal
    const editSubModal = document.getElementById('modal-edit-sub-material');
    if (editSubModal) {
        const form = editSubModal.querySelector('form');
        const nameInput = editSubModal.querySelector('[name="name"]');
        const subtestSelect = editSubModal.querySelector('[name="subtest"]');
        const lockNote = editSubModal.querySelector('[data-subtest-lock-note]');
        const hiddenSubtest = editSubModal.querySelector('[data-subtest-hidden]');

        document.querySelectorAll('[data-edit-submaterial-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (form && btn.dataset.action) {
                    form.action = btn.dataset.action;
                }
                if (nameInput) {
                    nameInput.value = btn.dataset.name || '';
                }
                const subtestVal = btn.dataset.subtest || 'twk';
                const questionCount = Number(btn.dataset.questionsCount || '0');
                if (subtestSelect) {
                    subtestSelect.value = subtestVal;
                    subtestSelect.disabled = questionCount > 0;
                }
                if (hiddenSubtest) {
                    hiddenSubtest.value = subtestVal;
                    hiddenSubtest.disabled = questionCount === 0;
                }
                if (lockNote) {
                    lockNote.classList.toggle('hidden', questionCount === 0);
                }
                if (!editSubModal.open) editSubModal.showModal();
            });
        });
    }

    // Random Question Picker live sum calculator
    document.querySelectorAll('[data-random-question-form]').forEach((form) => {
        const inputs = Array.from(form.querySelectorAll('[data-random-count-input]'));
        const totalEl = form.querySelector('[data-random-total]');
        const warningEl = form.querySelector('[data-random-warning]');
        const submitBtn = form.querySelector('[data-random-submit]');
        const remainingQuota = Number(form.dataset.remainingQuota || '0');

        const updateTotal = () => {
            let sum = 0;
            inputs.forEach((input) => {
                const val = Number.parseInt(input.value || '0', 10);
                if (!Number.isNaN(val) && val > 0) sum += val;
            });

            if (totalEl) totalEl.textContent = String(sum);
            const exceeds = sum > remainingQuota;
            if (warningEl) {
                warningEl.classList.toggle('hidden', !exceeds);
            }
            if (submitBtn) {
                submitBtn.disabled = sum <= 0 || exceeds;
            }
        };

        inputs.forEach((input) => input.addEventListener('input', updateTotal));
        updateTotal();
    });

    // Operator bulk select checkboxes for mark-ready
    const bulkBar = document.querySelector('[data-bulk-select-bar]');
    if (bulkBar) {
        const selectAll = bulkBar.querySelector('[data-bulk-select-all]');
        const countEl = bulkBar.querySelector('[data-bulk-count]');
        const submitBtn = bulkBar.querySelector('[data-bulk-submit]');
        const checkboxes = Array.from(document.querySelectorAll('[data-bulk-question-checkbox]'));

        const syncBulkState = () => {
            const checkedCount = checkboxes.filter((cb) => cb.checked).length;
            if (countEl) countEl.textContent = String(checkedCount);
            if (submitBtn) submitBtn.disabled = checkedCount === 0;
            if (selectAll) {
                selectAll.checked = checkboxes.length > 0 && checkedCount === checkboxes.length;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
            }
        };

        selectAll?.addEventListener('change', () => {
            checkboxes.forEach((cb) => {
                cb.checked = Boolean(selectAll.checked);
            });
            syncBulkState();
        });

        checkboxes.forEach((cb) => cb.addEventListener('change', syncBulkState));
        syncBulkState();
    }

    // User portal header mobile menu toggle
    const userNavBtn = document.querySelector('[data-user-nav-toggle]');
    const userMobileNav = document.getElementById('user-mobile-nav');
    if (userNavBtn && userMobileNav) {
        const openIcon = userNavBtn.querySelector('[data-user-nav-icon="open"]');
        const closeIcon = userNavBtn.querySelector('[data-user-nav-icon="close"]');
        userNavBtn.addEventListener('click', () => {
            const nextOpen = userMobileNav.classList.toggle('hidden') === false;
            userNavBtn.setAttribute('aria-expanded', String(nextOpen));
            userNavBtn.setAttribute('aria-label', nextOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            openIcon?.classList.toggle('hidden', nextOpen);
            closeIcon?.classList.toggle('hidden', !nextOpen);
        });
    }

    // User profile avatar dropdown menu
    const profileRoot = document.querySelector('[data-profile-menu-root]');
    const profileToggle = profileRoot?.querySelector('[data-profile-menu-toggle]');
    const profileMenu = document.getElementById('user-profile-dropdown');
    if (profileRoot && profileToggle && profileMenu) {
        const setProfileOpen = (isOpen) => {
            profileMenu.classList.toggle('hidden', !isOpen);
            profileToggle.setAttribute('aria-expanded', String(isOpen));
        };

        profileToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isCurrentlyOpen = !profileMenu.classList.contains('hidden');
            setProfileOpen(!isCurrentlyOpen);
        });

        document.addEventListener('click', (event) => {
            if (!profileRoot.contains(event.target) && !profileMenu.classList.contains('hidden')) {
                setProfileOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !profileMenu.classList.contains('hidden')) {
                setProfileOpen(false);
                profileToggle.focus();
            }
        });
    }

    // Profile photo circular cropper inside modal
    const cropForm = document.querySelector('[data-profile-crop-form]');
    if (cropForm) {
        const fileInput = cropForm.querySelector('[data-crop-file-input]');
        const stageWrap = cropForm.querySelector('[data-crop-stage-wrap]');
        const canvas = cropForm.querySelector('[data-crop-canvas]');
        const zoomInput = cropForm.querySelector('[data-crop-zoom]');
        const resetBtn = cropForm.querySelector('[data-crop-reset]');
        const submitBtn = cropForm.querySelector('[data-crop-submit]');
        const errorEl = cropForm.querySelector('[data-crop-error]');
        const ctx = canvas?.getContext('2d');

        let loadedImage = null;
        let baseScale = 1;
        let zoom = 1;
        let offsetX = 0;
        let offsetY = 0;
        let dragging = false;
        let lastX = 0;
        let lastY = 0;
        let isSubmittingCropped = false;

        const STAGE_SIZE = 288;
        const OUTPUT_SIZE = 512;

        const showError = (msg) => {
            if (!errorEl) return;
            errorEl.textContent = msg || '';
            errorEl.classList.toggle('hidden', !msg);
        };

        const clampOffsets = () => {
            if (!loadedImage) return;
            const scale = baseScale * zoom;
            const drawW = loadedImage.naturalWidth * scale;
            const drawH = loadedImage.naturalHeight * scale;
            const maxX = Math.max(0, (drawW - STAGE_SIZE) / 2);
            const maxY = Math.max(0, (drawH - STAGE_SIZE) / 2);
            offsetX = Math.min(maxX, Math.max(-maxX, offsetX));
            offsetY = Math.min(maxY, Math.max(-maxY, offsetY));
        };

        const renderCropPreview = () => {
            if (!ctx || !canvas || !loadedImage) return;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = STAGE_SIZE * dpr;
            canvas.height = STAGE_SIZE * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            ctx.clearRect(0, 0, STAGE_SIZE, STAGE_SIZE);
            ctx.fillStyle = '#071525';
            ctx.fillRect(0, 0, STAGE_SIZE, STAGE_SIZE);

            const scale = baseScale * zoom;
            const drawW = loadedImage.naturalWidth * scale;
            const drawH = loadedImage.naturalHeight * scale;
            const x = (STAGE_SIZE - drawW) / 2 + offsetX;
            const y = (STAGE_SIZE - drawH) / 2 + offsetY;

            ctx.drawImage(loadedImage, x, y, drawW, drawH);

            // Dim area outside circular avatar mask
            ctx.save();
            ctx.fillStyle = 'rgba(7, 21, 37, 0.58)';
            ctx.beginPath();
            ctx.rect(0, 0, STAGE_SIZE, STAGE_SIZE);
            ctx.arc(STAGE_SIZE / 2, STAGE_SIZE / 2, STAGE_SIZE * 0.46, 0, Math.PI * 2, true);
            ctx.fill('evenodd');

            ctx.strokeStyle = '#FBBC30';
            ctx.lineWidth = 2.5;
            ctx.beginPath();
            ctx.arc(STAGE_SIZE / 2, STAGE_SIZE / 2, STAGE_SIZE * 0.46, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        };

        const resetCropState = () => {
            if (!loadedImage) return;
            const minSide = Math.min(loadedImage.naturalWidth, loadedImage.naturalHeight);
            baseScale = STAGE_SIZE / minSide;
            zoom = 1;
            offsetX = 0;
            offsetY = 0;
            if (zoomInput) zoomInput.value = '1';
            clampOffsets();
            renderCropPreview();
        };

        fileInput?.addEventListener('change', () => {
            const file = fileInput.files?.[0];
            showError('');
            if (!file) {
                loadedImage = null;
                stageWrap?.classList.add('hidden');
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            if (!file.type.startsWith('image/')) {
                showError('File yang dipilih harus berupa gambar (JPG, PNG, atau WebP).');
                loadedImage = null;
                stageWrap?.classList.add('hidden');
                if (submitBtn) submitBtn.disabled = true;
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    loadedImage = img;
                    stageWrap?.classList.remove('hidden');
                    if (submitBtn) submitBtn.disabled = false;
                    resetCropState();
                };
                img.onerror = () => {
                    showError('Gambar tidak dapat dibaca. Coba pilih file lain.');
                    loadedImage = null;
                    stageWrap?.classList.add('hidden');
                    if (submitBtn) submitBtn.disabled = true;
                };
                img.src = String(reader.result || '');
            };
            reader.readAsDataURL(file);
        });

        zoomInput?.addEventListener('input', () => {
            zoom = Number.parseFloat(zoomInput.value || '1');
            clampOffsets();
            renderCropPreview();
        });

        resetBtn?.addEventListener('click', () => {
            resetCropState();
        });

        canvas?.addEventListener('pointerdown', (e) => {
            if (!loadedImage) return;
            dragging = true;
            lastX = e.clientX;
            lastY = e.clientY;
            canvas.setPointerCapture?.(e.pointerId);
        });

        canvas?.addEventListener('pointermove', (e) => {
            if (!dragging || !loadedImage) return;
            const rect = canvas.getBoundingClientRect();
            const ratio = rect.width > 0 ? STAGE_SIZE / rect.width : 1;
            offsetX += (e.clientX - lastX) * ratio;
            offsetY += (e.clientY - lastY) * ratio;
            lastX = e.clientX;
            lastY = e.clientY;
            clampOffsets();
            renderCropPreview();
        });

        const endDrag = () => {
            dragging = false;
        };
        canvas?.addEventListener('pointerup', endDrag);
        canvas?.addEventListener('pointercancel', endDrag);

        cropForm.addEventListener('submit', (event) => {
            if (isSubmittingCropped || !loadedImage || !fileInput) return;

            event.preventDefault();
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan foto...';
            }

            const outCanvas = document.createElement('canvas');
            outCanvas.width = OUTPUT_SIZE;
            outCanvas.height = OUTPUT_SIZE;
            const outCtx = outCanvas.getContext('2d');

            if (!outCtx) {
                isSubmittingCropped = true;
                cropForm.submit();
                return;
            }

            const scale = baseScale * zoom;
            const drawW = loadedImage.naturalWidth * scale;
            const drawH = loadedImage.naturalHeight * scale;
            const x = (STAGE_SIZE - drawW) / 2 + offsetX;
            const y = (STAGE_SIZE - drawH) / 2 + offsetY;

            // Crop exactly the visible circle's inscribed square (radius = 0.46 * STAGE_SIZE)
            const cropDiameter = STAGE_SIZE * 0.92;
            const cropStart = (STAGE_SIZE - cropDiameter) / 2;
            const ratio = OUTPUT_SIZE / cropDiameter;

            outCtx.fillStyle = '#FFFFFF';
            outCtx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);
            outCtx.drawImage(
                loadedImage,
                (x - cropStart) * ratio,
                (y - cropStart) * ratio,
                drawW * ratio,
                drawH * ratio,
            );

            outCanvas.toBlob(
                (blob) => {
                    if (blob && typeof DataTransfer !== 'undefined') {
                        const croppedFile = new File([blob], 'profile-photo.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        });
                        const dt = new DataTransfer();
                        dt.items.add(croppedFile);
                        fileInput.files = dt.files;
                    }
                    isSubmittingCropped = true;
                    cropForm.submit();
                },
                'image/jpeg',
                0.9,
            );
        });
    }

    // Live promo code checker in checkout payment modal
    const promoBox = document.querySelector('[data-promo-box]');
    if (promoBox) {
        const checkUrl = promoBox.dataset.promoCheckUrl;
        const basePriceLabel = promoBox.dataset.basePriceLabel || '';
        const input = promoBox.querySelector('[data-promo-input]');
        const applyBtn = promoBox.querySelector('[data-promo-apply-btn]');
        const feedback = promoBox.querySelector('[data-promo-feedback]');
        const discountRow = promoBox.querySelector('[data-promo-discount-row]');
        const appliedCodeEl = promoBox.querySelector('[data-promo-applied-code]');
        const discountAmountEl = promoBox.querySelector('[data-promo-discount-amount]');
        const finalAmountEl = promoBox.querySelector('[data-promo-final-amount]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const resetPreview = () => {
            discountRow?.classList.add('hidden');
            discountRow?.classList.remove('flex');
            if (finalAmountEl) finalAmountEl.textContent = basePriceLabel;
        };

        const showFeedback = (text, isError) => {
            if (!feedback) return;
            feedback.textContent = text;
            feedback.classList.remove('hidden', 'text-status-error-fg', 'text-status-success-fg');
            feedback.classList.add(isError ? 'text-status-error-fg' : 'text-status-success-fg');
        };

        const checkPromo = async () => {
            const code = (input?.value || '').trim().toUpperCase();
            if (input) input.value = code;

            if (!code) {
                resetPreview();
                feedback?.classList.add('hidden');
                return;
            }

            if (applyBtn) {
                applyBtn.disabled = true;
                applyBtn.textContent = 'Memeriksa...';
            }

            try {
                const res = await fetch(checkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ promo_code: code }),
                });

                const data = await res.json();
                if (!res.ok || !data.valid) {
                    resetPreview();
                    showFeedback(data.message || 'Kode promo tidak valid.', true);
                    return;
                }

                if (appliedCodeEl) appliedCodeEl.textContent = data.code || code;
                if (discountAmountEl) discountAmountEl.textContent = data.formatted_discount || '-Rp 0';
                if (finalAmountEl) finalAmountEl.textContent = data.formatted_final_amount || basePriceLabel;
                discountRow?.classList.remove('hidden');
                discountRow?.classList.add('flex');
                showFeedback(data.message || 'Kode promo diterapkan.', false);
            } catch {
                resetPreview();
                showFeedback('Gagal memeriksa kode promo. Coba lagi.', true);
            } finally {
                if (applyBtn) {
                    applyBtn.disabled = false;
                    applyBtn.textContent = 'Terapkan';
                }
            }
        };

        applyBtn?.addEventListener('click', checkPromo);
        input?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                checkPromo();
            }
        });
    }
}

function initDashboardBannerCarousel() {
    const carousels = Array.from(document.querySelectorAll('[data-dashboard-banner-carousel]'));
    if (carousels.length === 0) return;

    const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

    carousels.forEach((carousel) => {
        const track = carousel.querySelector('[data-banner-track]');
        const slides = Array.from(carousel.querySelectorAll('[data-banner-slide]'));
        const prevBtn = carousel.querySelector('[data-banner-prev]');
        const nextBtn = carousel.querySelector('[data-banner-next]');
        const dots = Array.from(carousel.querySelectorAll('[data-banner-dot]'));

        if (!track || slides.length <= 1) return;

        const intervalMs = Math.max(2500, parseInt(carousel.dataset.bannerInterval || '5000', 10) || 5000);
        let currentIndex = 0;
        let timerId = null;

        const render = (index) => {
            currentIndex = (index + slides.length) % slides.length;
            track.style.transform = `translate3d(-${currentIndex * 100}%, 0, 0)`;

            slides.forEach((slide, idx) => {
                slide.setAttribute('aria-hidden', String(idx !== currentIndex));
            });

            dots.forEach((dot, idx) => {
                const active = idx === currentIndex;
                dot.setAttribute('aria-current', String(active));
                dot.classList.toggle('w-6', active);
                dot.classList.toggle('bg-yellow', active);
                dot.classList.toggle('w-2', !active);
                dot.classList.toggle('bg-white/70', !active);
            });
        };

        const stopAuto = () => {
            if (timerId !== null) {
                window.clearInterval(timerId);
                timerId = null;
            }
        };

        const startAuto = () => {
            if (prefersReducedMotion) return;
            stopAuto();
            timerId = window.setInterval(() => {
                render(currentIndex + 1);
            }, intervalMs);
        };

        prevBtn?.addEventListener('click', () => {
            render(currentIndex - 1);
            startAuto();
        });

        nextBtn?.addEventListener('click', () => {
            render(currentIndex + 1);
            startAuto();
        });

        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                render(idx);
                startAuto();
            });
        });

        carousel.addEventListener('mouseenter', stopAuto);
        carousel.addEventListener('mouseleave', startAuto);
        carousel.addEventListener('focusin', stopAuto);
        carousel.addEventListener('focusout', startAuto);

        // Dukungan swipe layar sentuh di perangkat mobile
        let touchStartX = null;
        carousel.addEventListener('touchstart', (event) => {
            touchStartX = event.touches[0]?.clientX ?? null;
            stopAuto();
        }, { passive: true });

        carousel.addEventListener('touchend', (event) => {
            if (touchStartX === null) return;
            const endX = event.changedTouches[0]?.clientX ?? touchStartX;
            const deltaX = endX - touchStartX;
            touchStartX = null;

            if (Math.abs(deltaX) > 40) {
                render(deltaX < 0 ? currentIndex + 1 : currentIndex - 1);
            }
            startAuto();
        }, { passive: true });

        render(0);
        startAuto();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initStickyHeader();
    initMobileNav();
    initPortalModal();
    initCatDemo();
    initHeroCarousel();
    initDashboardBannerCarousel();
    initFaqAccordion();
    initScrollAnimations();
    initFormLoadingStates();
    initPasswordToggles();
    initCopyButtons();
    initPaymentStatusPolling();
    initQrisDownload();
    initAdminUi();
});
