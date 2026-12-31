import Alpine from 'alpinejs';
import renderMathInElement from 'katex/contrib/auto-render';

const KATEX_OPTIONS = {
    delimiters: [
        { left: '$$', right: '$$', display: true },
        { left: '$', right: '$', display: false },
        { left: '\\(', right: '\\)', display: false },
        { left: '\\[', right: '\\]', display: true },
    ],
    throwOnError: false,
    strict: false,
};

function renderMathIn(el) {
    if (!el) return;
    try {
        renderMathInElement(el, KATEX_OPTIONS);
    } catch {
        // Biarkan teks asli tampil jika ada rumus tidak valid
    }
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function attachBackdropLightDismiss(dialog) {
    if (!dialog || 'closedBy' in HTMLDialogElement.prototype) return;
    const isOutside = (e) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    let pressedOutside = false;
    dialog.addEventListener('pointerdown', (e) => {
        pressedOutside = isOutside(e);
    });
    dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e) && dialog.open) {
            dialog.close();
        }
    });
}

Alpine.data('examEngine', () => ({
    attemptId: 0,
    packageName: '',
    attemptNumber: 1,
    questions: [],
    answers: {},
    currentIndex: 0,

    // Timer berbasis monotonic clock (anti manipulasi jam perangkat)
    remainingSeconds: 0,
    endPerfMs: 0,
    tickTimer: null,
    heartbeatTimer: null,
    heartbeatIntervalMs: 15000,

    // Auto-save & offline queue
    saveUrl: null,
    activityUrl: null,
    finishUrl: null,
    resultUrl: null,
    loginUrl: '/login',
    queue: [],
    seq: 0,
    isFlushing: false,
    retryTimer: null,
    retryDelayMs: 2000,
    saveState: 'saved', // 'saved' | 'saving' | 'offline' | 'error'
    saveMessage: 'Tersimpan',
    isOnline: typeof navigator !== 'undefined' ? navigator.onLine : true,

    // Status sesi / submit
    isSubmitting: false,
    isEnded: false,
    sessionExpired: false,
    sessionMessage: '',

    get queueStorageKey() {
        return `progressio_exam_queue_${this.attemptId}`;
    },

    get seqStorageKey() {
        return `progressio_exam_seq_${this.attemptId}`;
    },

    get currentQuestion() {
        return this.questions[this.currentIndex] || null;
    },

    get currentAnswer() {
        const q = this.currentQuestion;
        if (!q) return { option: null, is_doubt: false, client_seq: 0 };
        return this.answers[q.question_id] || { option: null, is_doubt: false, client_seq: 0 };
    },

    get subtestGroups() {
        const groups = [
            { key: 'twk', label: 'TWK', range: '1-30', items: [] },
            { key: 'tiu', label: 'TIU', range: '31-65', items: [] },
            { key: 'tkp', label: 'TKP', range: '66-110', items: [] },
        ];
        const map = { twk: groups[0], tiu: groups[1], tkp: groups[2] };
        this.questions.forEach((q, idx) => {
            const g = map[q.subtest];
            if (g) g.items.push({ ...q, index: idx });
        });
        return groups.filter((g) => g.items.length > 0);
    },

    get stats() {
        let answered = 0;
        let doubt = 0;
        let empty = 0;
        for (const q of this.questions) {
            const ans = this.answers[q.question_id];
            if (ans?.is_doubt) {
                doubt++;
            } else if (ans?.option) {
                answered++;
            } else {
                empty++;
            }
        }
        return {
            total: this.questions.length,
            answered,
            doubt,
            empty,
            answeredAll: this.questions.filter((q) => Boolean(this.answers[q.question_id]?.option)).length,
        };
    },

    get formattedTime() {
        const total = Math.max(0, Math.floor(this.remainingSeconds));
        const h = Math.floor(total / 3600);
        const m = Math.floor((total % 3600) / 60);
        const s = total % 60;
        return [h, m, s].map((v) => String(v).padStart(2, '0')).join(':');
    },

    get isTimeLow() {
        return this.remainingSeconds > 0 && this.remainingSeconds <= 300;
    },

    init() {
        const el = document.getElementById('exam-initial-state');
        if (!el) return;

        let payload = {};
        try {
            payload = JSON.parse(el.textContent || '{}');
        } catch {
            return;
        }

        this.attemptId = Number(payload.attemptId || 0);
        this.packageName = String(payload.packageName || '');
        this.attemptNumber = Number(payload.attemptNumber || 1);
        this.questions = Array.isArray(payload.questions) ? payload.questions : [];
        this.answers = payload.answers && typeof payload.answers === 'object' ? { ...payload.answers } : {};
        this.currentIndex = Math.max(0, Math.min(Number(payload.initialIndex || 0), Math.max(0, this.questions.length - 1)));
        this.saveUrl = payload.saveUrl || null;
        this.activityUrl = payload.activityUrl || null;
        this.finishUrl = payload.finishUrl || null;
        this.resultUrl = payload.resultUrl || null;
        this.loginUrl = payload.loginUrl || '/login';
        this.heartbeatIntervalMs = Math.max(5000, Number(payload.heartbeatIntervalSeconds || 15) * 1000);

        const serverMaxSeq = Number(payload.maxSeq || 0);
        this.restoreLocalQueue(serverMaxSeq);

        this.syncTimerFromServer(Number(payload.remainingSeconds || 0));
        this.startTimerLoop();
        this.startHeartbeatLoop();

        this.$nextTick(() => {
            this.renderCurrentMath();
            attachBackdropLightDismiss(this.$refs.finishDialog);
            attachBackdropLightDismiss(this.$refs.drawerDialog);
        });

        window.addEventListener('online', () => {
            this.isOnline = true;
            this.retryDelayMs = 2000;
            this.flushQueue();
            this.sendActivity(this.currentQuestion?.question_id);
        });

        window.addEventListener('offline', () => {
            this.isOnline = false;
            if (this.queue.length > 0) {
                this.saveState = 'offline';
                this.saveMessage = `Offline (${this.queue.length} antre di perangkat)`;
            } else {
                this.saveState = 'offline';
                this.saveMessage = 'Offline (menunggu koneksi)';
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && !this.isEnded && !this.sessionExpired) {
                this.sendActivity(this.currentQuestion?.question_id);
                this.flushQueue();
            }
        });

        if (this.queue.length > 0) {
            this.flushQueue();
        }
    },

    restoreLocalQueue(serverMaxSeq) {
        let localSeq = 0;
        let savedQueue = [];
        try {
            localSeq = Number(window.localStorage.getItem(this.seqStorageKey) || 0);
            const raw = window.localStorage.getItem(this.queueStorageKey);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) savedQueue = parsed;
            }
        } catch {
            savedQueue = [];
        }

        this.seq = Math.max(serverMaxSeq, localSeq);
        this.queue = [];

        for (const item of savedQueue) {
            const qId = Number(item?.question_id || 0);
            const itemSeq = Number(item?.client_seq || 0);
            if (!qId || !itemSeq) continue;

            const existing = this.answers[qId] || { option: null, is_doubt: false, client_seq: 0 };
            if (itemSeq > Number(existing.client_seq || 0)) {
                this.answers[qId] = {
                    option: item.option ?? null,
                    is_doubt: Boolean(item.is_doubt),
                    client_seq: itemSeq,
                };
                this.queue.push({
                    question_id: qId,
                    option: item.option ?? null,
                    is_doubt: Boolean(item.is_doubt),
                    client_seq: itemSeq,
                });
            }
        }

        this.persistLocalQueue();
    },

    persistLocalQueue() {
        try {
            window.localStorage.setItem(this.seqStorageKey, String(this.seq));
            if (this.queue.length > 0) {
                window.localStorage.setItem(this.queueStorageKey, JSON.stringify(this.queue));
            } else {
                window.localStorage.removeItem(this.queueStorageKey);
            }
        } catch {
            // Abaikan jika storage penuh / mode privat terbatas
        }
    },

    clearLocalQueue() {
        this.queue = [];
        try {
            window.localStorage.removeItem(this.queueStorageKey);
            window.localStorage.removeItem(this.seqStorageKey);
        } catch {}
    },

    syncTimerFromServer(seconds) {
        const safe = Math.max(0, Number(seconds || 0));
        this.remainingSeconds = safe;
        this.endPerfMs = performance.now() + safe * 1000;
    },

    startTimerLoop() {
        if (this.tickTimer) window.clearInterval(this.tickTimer);
        this.tickTimer = window.setInterval(() => {
            if (this.isEnded || this.sessionExpired) return;
            const left = Math.max(0, Math.ceil((this.endPerfMs - performance.now()) / 1000));
            this.remainingSeconds = left;
            if (left <= 0) {
                this.handleTimeExpired();
            }
        }, 250);
    },

    startHeartbeatLoop() {
        if (this.heartbeatTimer) window.clearInterval(this.heartbeatTimer);
        if (!this.activityUrl) return;
        this.heartbeatTimer = window.setInterval(() => {
            if (this.isEnded || this.sessionExpired || document.visibilityState !== 'visible' || !this.isOnline) {
                return;
            }
            this.sendActivity(this.currentQuestion?.question_id);
        }, this.heartbeatIntervalMs);
    },

    stopLoops() {
        if (this.tickTimer) {
            window.clearInterval(this.tickTimer);
            this.tickTimer = null;
        }
        if (this.heartbeatTimer) {
            window.clearInterval(this.heartbeatTimer);
            this.heartbeatTimer = null;
        }
        if (this.retryTimer) {
            window.clearTimeout(this.retryTimer);
            this.retryTimer = null;
        }
    },

    questionState(questionId) {
        const ans = this.answers[questionId];
        if (ans?.is_doubt) return 'doubt';
        if (ans?.option) return 'answered';
        return 'empty';
    },

    questionAriaLabel(q) {
        const state = this.questionState(q.question_id);
        const stateLabel = state === 'doubt' ? 'ragu-ragu' : (state === 'answered' ? 'sudah dijawab' : 'belum dijawab');
        const currentLabel = this.currentQuestion?.question_id === q.question_id ? ', sedang dibuka' : '';
        return `Soal ${q.position} (${q.subtest.toUpperCase()}), ${stateLabel}${currentLabel}`;
    },

    selectOption(label) {
        if (this.isEnded || this.sessionExpired || !this.currentQuestion) return;
        const qId = this.currentQuestion.question_id;
        const current = this.answers[qId] || { option: null, is_doubt: false, client_seq: 0 };

        this.seq += 1;
        const nextAnswer = {
            option: label,
            is_doubt: Boolean(current.is_doubt),
            client_seq: this.seq,
        };
        this.answers[qId] = nextAnswer;
        this.enqueueSave(qId, nextAnswer);
    },

    toggleDoubt() {
        if (this.isEnded || this.sessionExpired || !this.currentQuestion) return;
        const qId = this.currentQuestion.question_id;
        const current = this.answers[qId] || { option: null, is_doubt: false, client_seq: 0 };

        this.seq += 1;
        const nextAnswer = {
            option: current.option ?? null,
            is_doubt: !Boolean(current.is_doubt),
            client_seq: this.seq,
        };
        this.answers[qId] = nextAnswer;
        this.enqueueSave(qId, nextAnswer);
    },

    enqueueSave(questionId, answer) {
        const idx = this.queue.findIndex((item) => item.question_id === questionId);
        const payload = {
            question_id: questionId,
            option: answer.option,
            is_doubt: answer.is_doubt,
            client_seq: answer.client_seq,
        };

        if (idx >= 0) {
            this.queue[idx] = payload;
        } else {
            this.queue.push(payload);
        }

        this.persistLocalQueue();

        if (!this.saveUrl) {
            this.saveState = 'saved';
            this.saveMessage = 'Tersimpan lokal';
            return;
        }

        if (!this.isOnline) {
            this.saveState = 'offline';
            this.saveMessage = `Offline (${this.queue.length} antre di perangkat)`;
            return;
        }

        this.flushQueue();
    },

    async flushQueue() {
        if (this.isFlushing || this.isEnded || this.sessionExpired || !this.saveUrl) return;
        if (this.queue.length === 0) {
            if (this.isOnline) {
                this.saveState = 'saved';
                this.saveMessage = 'Tersimpan';
            }
            return;
        }

        if (!this.isOnline) {
            this.saveState = 'offline';
            this.saveMessage = `Offline (${this.queue.length} antre di perangkat)`;
            return;
        }

        this.isFlushing = true;
        this.saveState = 'saving';
        this.saveMessage = 'Menyimpan...';

        try {
            while (this.queue.length > 0 && !this.isEnded && !this.sessionExpired) {
                const head = this.queue[0];
                const response = await fetch(this.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        ...head,
                        active_question_id: this.currentQuestion?.question_id || head.question_id,
                    }),
                });

                if (response.status === 401) {
                    const data = await response.json().catch(() => ({}));
                    this.handleSessionExpired(data.message || 'Akunmu dipakai di perangkat lain.');
                    return;
                }

                if (response.status === 409) {
                    const data = await response.json().catch(() => ({}));
                    this.handleServerFinished(data.redirect_url || this.resultUrl);
                    return;
                }

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();
                if (typeof data.remaining_seconds === 'number') {
                    this.syncTimerFromServer(data.remaining_seconds);
                }

                // Hapus hanya jika item paling depan masih seq yang baru saja dikirim
                if (this.queue[0] && this.queue[0].question_id === head.question_id && this.queue[0].client_seq === head.client_seq) {
                    this.queue.shift();
                }

                this.persistLocalQueue();
                this.retryDelayMs = 2000;
            }

            if (!this.isEnded && !this.sessionExpired && this.queue.length === 0) {
                this.saveState = 'saved';
                this.saveMessage = 'Tersimpan';
            }
        } catch {
            if (!this.isOnline) {
                this.saveState = 'offline';
                this.saveMessage = `Offline (${this.queue.length} antre di perangkat)`;
            } else {
                this.saveState = 'error';
                this.saveMessage = `Gagal menyimpan (${this.queue.length} antre)`;
            }
            this.scheduleRetry();
        } finally {
            this.isFlushing = false;
        }
    },

    scheduleRetry() {
        if (this.retryTimer || this.isEnded || this.sessionExpired) return;
        const delay = this.retryDelayMs;
        this.retryDelayMs = Math.min(this.retryDelayMs * 2, 15000);
        this.retryTimer = window.setTimeout(() => {
            this.retryTimer = null;
            if (this.isOnline && this.queue.length > 0) {
                this.flushQueue();
            }
        }, delay);
    },

    async sendActivity(questionId) {
        if (!this.activityUrl || !questionId || this.isEnded || this.sessionExpired || !this.isOnline) return;
        try {
            const response = await fetch(this.activityUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ question_id: questionId }),
            });

            if (response.status === 401) {
                const data = await response.json().catch(() => ({}));
                this.handleSessionExpired(data.message || 'Akunmu dipakai di perangkat lain.');
                return;
            }

            if (response.status === 409) {
                const data = await response.json().catch(() => ({}));
                this.handleServerFinished(data.redirect_url || this.resultUrl);
                return;
            }

            if (response.ok) {
                const data = await response.json();
                if (typeof data.remaining_seconds === 'number') {
                    this.syncTimerFromServer(data.remaining_seconds);
                }
            }
        } catch {
            // Heartbeat gagal saat koneksi tidak stabil tidak mengganggu peserta
        }
    },

    goTo(index) {
        const clamped = Math.max(0, Math.min(index, this.questions.length - 1));
        if (clamped === this.currentIndex) {
            this.closeDrawer();
            return;
        }
        this.currentIndex = clamped;
        this.closeDrawer();
        this.$nextTick(() => {
            this.renderCurrentMath();
            this.$refs.questionStage?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        this.sendActivity(this.currentQuestion?.question_id);
    },

    prevQuestion() {
        if (this.currentIndex > 0) {
            this.goTo(this.currentIndex - 1);
        }
    },

    nextQuestion() {
        if (this.currentIndex < this.questions.length - 1) {
            this.goTo(this.currentIndex + 1);
        }
    },

    renderCurrentMath() {
        renderMathIn(this.$refs.questionStage);
    },

    openDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && !dialog.open) {
            dialog.showModal();
        }
    },

    closeDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && dialog.open) {
            dialog.close();
        }
    },

    openFinishDialog() {
        const dialog = this.$refs.finishDialog;
        if (dialog && !dialog.open) {
            dialog.showModal();
        }
    },

    closeFinishDialog() {
        const dialog = this.$refs.finishDialog;
        if (dialog && dialog.open) {
            dialog.close();
        }
    },

    async submitFinish(auto = false) {
        if (this.isSubmitting || this.isEnded || this.sessionExpired) return;
        this.isSubmitting = true;

        if (this.isOnline && this.queue.length > 0 && this.saveUrl) {
            await this.flushQueue();
        }

        if (!this.finishUrl) {
            this.isSubmitting = false;
            return;
        }

        try {
            const response = await fetch(this.finishUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ auto }),
            });

            if (response.status === 401) {
                const data = await response.json().catch(() => ({}));
                this.handleSessionExpired(data.message || 'Akunmu dipakai di perangkat lain.');
                return;
            }

            const data = await response.json().catch(() => ({}));
            this.handleServerFinished(data.redirect_url || this.resultUrl);
        } catch {
            this.isSubmitting = false;
            if (!auto) {
                this.saveState = 'error';
                this.saveMessage = 'Gagal mengakhiri ujian. Periksa internet lalu coba lagi.';
            }
        }
    },

    handleTimeExpired() {
        if (this.isSubmitting || this.isEnded) return;
        this.submitFinish(true);
    },

    handleServerFinished(redirectUrl) {
        this.isEnded = true;
        this.stopLoops();
        this.clearLocalQueue();
        this.closeFinishDialog();
        this.closeDrawer();
        if (redirectUrl) {
            window.location.href = redirectUrl;
        }
    },

    handleSessionExpired(message) {
        this.sessionExpired = true;
        this.sessionMessage = message;
        this.stopLoops();
        this.closeFinishDialog();
        this.closeDrawer();
        this.saveState = 'error';
        this.saveMessage = message;
    },
}));

Alpine.data('examReview', () => ({
    items: [],
    tabCounts: {
        twk: { all: 0, wrong: 0, doubt: 0, empty: 0 },
        tiu: { all: 0, wrong: 0, doubt: 0, empty: 0 },
        tkp: { all: 0, wrong: 0, doubt: 0, empty: 0 },
    },
    activeSubtest: 'twk',
    activeFilter: 'all',
    currentIndex: 0,

    get currentItem() {
        return this.items[this.currentIndex] || null;
    },

    get subtestItems() {
        return this.items.filter((item) => item.subtest === this.activeSubtest);
    },

    get filteredSubtestItems() {
        return this.subtestItems.filter((item) => this.matchesFilter(item));
    },

    get navigableItems() {
        if (this.activeFilter === 'all') {
            return this.items;
        }
        return this.filteredSubtestItems;
    },

    get currentNavPosition() {
        const current = this.currentItem;
        if (!current) return -1;
        return this.navigableItems.findIndex((item) => item.index === current.index);
    },

    get hasPrev() {
        return this.currentNavPosition > 0;
    },

    get hasNext() {
        return this.currentNavPosition >= 0 && this.currentNavPosition < this.navigableItems.length - 1;
    },

    init() {
        const el = document.getElementById('exam-review-state');
        if (!el) return;

        let payload = {};
        try {
            payload = JSON.parse(el.textContent || '{}');
        } catch {
            return;
        }

        const rawItems = Array.isArray(payload.items) ? payload.items : [];
        this.items = rawItems.map((item, index) => ({
            ...item,
            index,
        }));

        if (payload.tabCounts && typeof payload.tabCounts === 'object') {
            this.tabCounts = {
                twk: { all: 0, wrong: 0, doubt: 0, empty: 0, ...(payload.tabCounts.twk || {}) },
                tiu: { all: 0, wrong: 0, doubt: 0, empty: 0, ...(payload.tabCounts.tiu || {}) },
                tkp: { all: 0, wrong: 0, doubt: 0, empty: 0, ...(payload.tabCounts.tkp || {}) },
            };
        }

        this.activeSubtest = this.items[0]?.subtest || 'twk';
        this.currentIndex = 0;

        try {
            const params = new URLSearchParams(window.location.search);
            const rawNomor = Number.parseInt(params.get('nomor') || '', 10);
            if (Number.isInteger(rawNomor) && rawNomor >= 1) {
                const matched = this.items.find((item) => Number(item.position) === rawNomor);
                if (matched) {
                    this.currentIndex = matched.index;
                    this.activeSubtest = matched.subtest || this.activeSubtest;
                }
            }
        } catch {
            // Abaikan bila URLSearchParams tidak tersedia
        }

        this.$nextTick(() => {
            this.renderCurrentMath();
            attachBackdropLightDismiss(this.$refs.drawerDialog);
        });
    },

    matchesFilter(item) {
        if (!item) return false;
        if (this.activeFilter === 'wrong') return Boolean(item.is_wrong);
        if (this.activeFilter === 'doubt') return Boolean(item.is_doubt);
        if (this.activeFilter === 'empty') return Boolean(item.is_empty);
        return true;
    },

    filterCount(filterKey) {
        return Number(this.tabCounts[this.activeSubtest]?.[filterKey] ?? 0);
    },

    onSubtestChange(subtest) {
        if (!subtest) return;
        this.activeSubtest = subtest;
        const target = this.filteredSubtestItems[0] || this.subtestItems[0] || null;
        if (target) {
            this.currentIndex = target.index;
        }
        this.$nextTick(() => {
            this.renderCurrentMath();
        });
    },

    setFilter(filter) {
        this.activeFilter = filter;
        const current = this.currentItem;
        const matchesCurrent = current && current.subtest === this.activeSubtest && this.matchesFilter(current);
        if (!matchesCurrent && this.filteredSubtestItems.length > 0) {
            this.currentIndex = this.filteredSubtestItems[0].index;
        }
        this.$nextTick(() => {
            this.renderCurrentMath();
        });
    },

    goTo(index) {
        if (this.items.length === 0) return;
        const clamped = Math.max(0, Math.min(index, this.items.length - 1));
        this.currentIndex = clamped;
        const target = this.items[clamped];
        if (target?.subtest) {
            this.activeSubtest = target.subtest;
        }
        this.closeDrawer();
        this.$nextTick(() => {
            this.renderCurrentMath();
            this.$refs.reviewStage?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    },

    prevQuestion() {
        if (!this.hasPrev) return;
        const target = this.navigableItems[this.currentNavPosition - 1];
        if (target) {
            this.goTo(target.index);
        }
    },

    nextQuestion() {
        if (!this.hasNext) return;
        const target = this.navigableItems[this.currentNavPosition + 1];
        if (target) {
            this.goTo(target.index);
        }
    },

    itemState(item) {
        if (!item || item.is_empty) return 'empty';
        if (item.is_correct) return 'answered';
        return 'wrong';
    },

    itemMarker(item) {
        if (!item || item.is_empty || !item.selected_option) return '';
        return String(item.selected_option);
    },

    itemAriaLabel(item) {
        if (!item) return '';
        let statusLabel = 'kosong';
        if (!item.is_empty) {
            if (item.is_tkp) {
                statusLabel = `poin ${item.earned_point} dari 5`;
            } else {
                statusLabel = item.is_correct ? 'benar' : 'salah';
            }
        }
        const doubtLabel = item.is_doubt ? ', ditandai ragu-ragu' : '';
        const currentLabel = this.currentIndex === item.index ? ', sedang dibuka' : '';
        return `Soal ${item.position} (${item.subtest_label}), ${statusLabel}${doubtLabel}${currentLabel}`;
    },

    correctOptionSummary(item) {
        if (!item) return '';
        if (item.is_tkp) {
            const best = (item.options || []).find((opt) => opt.tkp_point === 5);
            return best ? `Opsi terbaik (Poin 5): ${best.label}` : '';
        }
        return item.correct_option ? `Kunci jawaban: ${item.correct_option}` : '';
    },

    renderCurrentMath() {
        renderMathIn(this.$refs.reviewStage);
    },

    openDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && !dialog.open) {
            dialog.showModal();
        }
    },

    closeDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && dialog.open) {
            dialog.close();
        }
    },
}));

Alpine.data('masterReview', () => ({
    items: [],
    activeSubtest: 'twk',
    currentIndex: 0,

    init() {
        const stateEl = document.getElementById('master-review-state');
        if (!stateEl) return;

        let payload = {};
        try {
            payload = JSON.parse(stateEl.textContent || '{}');
        } catch {
            payload = {};
        }

        this.items = Array.isArray(payload.items) ? payload.items : [];

        const params = new URLSearchParams(window.location.search);
        const requestedNomor = parseInt(params.get('nomor') || '', 10);
        if (Number.isFinite(requestedNomor) && requestedNomor > 0) {
            const found = this.items.find((item) => Number(item.position) === requestedNomor);
            if (found) {
                this.currentIndex = found.index;
                this.activeSubtest = found.subtest || 'twk';
            }
        } else if (this.items.length > 0) {
            this.activeSubtest = this.items[0].subtest || 'twk';
        }

        this.$nextTick(() => {
            this.renderCurrentMath();
        });
    },

    get currentItem() {
        return this.items[this.currentIndex] || null;
    },

    get subtestItems() {
        return this.items.filter((item) => item.subtest === this.activeSubtest);
    },

    get hasPrev() {
        return this.currentIndex > 0;
    },

    get hasNext() {
        return this.currentIndex < this.items.length - 1;
    },

    onSubtestChange(subtest) {
        if (!subtest) return;
        this.activeSubtest = subtest;
        const target = this.subtestItems[0] || null;
        if (target) {
            this.currentIndex = target.index;
        }
        this.$nextTick(() => {
            this.renderCurrentMath();
        });
    },

    goTo(index) {
        if (this.items.length === 0) return;
        const clamped = Math.max(0, Math.min(index, this.items.length - 1));
        this.currentIndex = clamped;
        const target = this.items[clamped];
        if (target?.subtest) {
            this.activeSubtest = target.subtest;
        }
        this.closeDrawer();
        this.$nextTick(() => {
            this.renderCurrentMath();
            this.$refs.reviewStage?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    },

    prevQuestion() {
        if (this.hasPrev) {
            this.goTo(this.currentIndex - 1);
        }
    },

    nextQuestion() {
        if (this.hasNext) {
            this.goTo(this.currentIndex + 1);
        }
    },

    correctOptionSummary(item) {
        if (!item) return '';
        if (item.is_tkp) {
            const best = (item.options || []).find((opt) => opt.tkp_point === 5);
            return best ? `Opsi terbaik (Poin 5): ${best.label}` : '';
        }
        return item.correct_option ? `Kunci jawaban: ${item.correct_option}` : '';
    },

    renderCurrentMath() {
        renderMathIn(this.$refs.reviewStage);
    },

    openDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && !dialog.open) {
            dialog.showModal();
        }
    },

    closeDrawer() {
        const dialog = this.$refs.drawerDialog;
        if (dialog && dialog.open) {
            dialog.close();
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
