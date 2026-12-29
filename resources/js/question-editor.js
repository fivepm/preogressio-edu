import Quill from 'quill';
import renderMathInElement from 'katex/contrib/auto-render';
import { MathfieldElement } from 'mathlive';

MathfieldElement.fontsDirectory = null;
MathfieldElement.soundsDirectory = null;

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

function renderMath(target) {
    if (!target) return;
    try {
        renderMathInElement(target, KATEX_OPTIONS);
    } catch {
        // Biarkan teks asli tampil jika rumus belum selesai diketik
    }
}

function initStaticMath() {
    document.querySelectorAll('[data-katex-render]').forEach((el) => {
        renderMath(el);
    });
}

function initPreviewThemeToggle() {
    document.querySelectorAll('[data-preview-theme-root]').forEach((root) => {
        const surface = root.querySelector('[data-preview-surface]');
        const buttons = Array.from(root.querySelectorAll('[data-preview-theme-btn]'));
        if (!surface || buttons.length === 0) return;

        const apply = (theme) => {
            surface.dataset.previewTheme = theme;
            buttons.forEach((btn) => {
                const active = btn.dataset.previewThemeBtn === theme;
                btn.setAttribute('aria-pressed', String(active));
                btn.classList.toggle('bg-navy', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('dark:bg-yellow', active);
                btn.classList.toggle('dark:text-navy', active);
                btn.classList.toggle('text-heading', !active);
            });
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                apply(btn.dataset.previewThemeBtn || 'light');
            });
        });

        apply(surface.dataset.previewTheme || (document.documentElement.classList.contains('dark') ? 'dark' : 'light'));
    });
}

function initQuestionForm() {
    const form = document.querySelector('[data-question-form]');
    if (!form) return;

    const isLocked = form.dataset.locked === 'true';
    const subMaterialSelect = form.querySelector('[data-sub-material-select]');
    const twkTiuBlocks = Array.from(form.querySelectorAll('[data-mode-twk-tiu]'));
    const tkpBlocks = Array.from(form.querySelectorAll('[data-mode-tkp]'));
    const subtestBadge = form.querySelector('[data-active-subtest-badge]');

    const editors = new Map();

    // Modal Editor Rumus Visual (MathLive) seperti Equation Editor di MS Word
    const mathModal = document.getElementById('math-formula-modal');
    const mathField = document.getElementById('math-formula-field');
    const mathModeSelect = document.getElementById('math-formula-mode');
    const mathInsertBtn = document.getElementById('math-formula-insert-btn');
    const mathClearBtn = document.getElementById('math-formula-clear-btn');
    let activeMathTarget = null;

    const openMathModal = (target) => {
        if (!mathModal || !mathField) return;
        activeMathTarget = target;
        mathField.setValue('');
        if (mathModeSelect) {
            mathModeSelect.value = 'inline';
        }
        if (!mathModal.open) {
            mathModal.showModal();
        }
        window.setTimeout(() => {
            mathField.focus();
        }, 30);
    };

    if (mathModal && mathField) {
        mathModal.querySelectorAll('[data-math-snippet]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const snippet = btn.dataset.mathSnippet || '';
                if (!snippet) return;
                mathField.executeCommand(['insert', snippet, { insertionMode: 'replaceSelection', selectionMode: 'placeholder' }]);
                mathField.focus();
            });
        });

        mathClearBtn?.addEventListener('click', () => {
            mathField.setValue('');
            mathField.focus();
        });

        mathModal.querySelectorAll('[data-close-math-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (mathModal.open) mathModal.close();
            });
        });

        mathModal.addEventListener('click', (event) => {
            if (event.target === mathModal && mathModal.open) {
                mathModal.close();
            }
        });

        mathInsertBtn?.addEventListener('click', () => {
            if (!activeMathTarget) return;
            const latex = String(mathField.getValue('latex') || '').trim();
            if (!latex) {
                mathField.focus();
                return;
            }

            const isBlock = mathModeSelect?.value === 'block';
            const wrapped = isBlock ? ` $$${latex}$$ ` : ` $${latex}$ `;
            const { quill, index, syncToInput } = activeMathTarget;
            const insertAt = typeof index === 'number' ? index : Math.max(0, quill.getLength() - 1);

            quill.insertText(insertAt, wrapped, 'user');
            quill.setSelection(insertAt + wrapped.length, 0, 'user');
            syncToInput();

            if (mathModal.open) mathModal.close();
        });
    }

    form.querySelectorAll('[data-quill-wrapper]').forEach((wrapper) => {
        const inputId = wrapper.dataset.quillInput;
        const hiddenInput = inputId ? document.getElementById(inputId) : null;
        const editorHost = wrapper.querySelector('[data-quill-editor]');
        if (!hiddenInput || !editorHost) return;

        const compact = wrapper.dataset.quillCompact === 'true';
        const toolbar = compact
            ? [['bold', 'italic', 'underline'], [{ script: 'sub' }, { script: 'super' }], ['clean']]
            : [
                ['bold', 'italic', 'underline', 'strike'],
                [{ script: 'sub' }, { script: 'super' }],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['blockquote'],
                ['clean'],
            ];

        const quill = new Quill(editorHost, {
            theme: 'snow',
            readOnly: isLocked,
            placeholder: wrapper.dataset.quillPlaceholder || 'Tulis teks di sini... Klik Sisip Rumus untuk menulis pecahan, akar, atau pangkat.',
            modules: {
                toolbar: isLocked ? false : toolbar,
            },
        });

        if (hiddenInput.value) {
            quill.clipboard.dangerouslyPasteHTML(hiddenInput.value);
        }

        let lastSelectionIndex = Math.max(0, quill.getLength() - 1);
        quill.on('selection-change', (range) => {
            if (range) {
                lastSelectionIndex = range.index;
            }
        });

        const syncToInput = () => {
            const html = quill.root.innerHTML;
            const plain = quill.getText().trim();
            hiddenInput.value = plain === '' ? '' : html;
            updateLivePreview();
        };

        quill.on('text-change', syncToInput);
        editors.set(inputId, { quill, hiddenInput });

        const insertFormulaBtn = wrapper.querySelector('[data-insert-formula]');
        insertFormulaBtn?.addEventListener('click', () => {
            if (isLocked) return;
            const range = quill.getSelection();
            const index = range ? range.index : lastSelectionIndex;
            openMathModal({ quill, index, syncToInput });
        });
    });

    const getActiveSubtest = () => {
        if (!subMaterialSelect) return 'twk';
        const selected = subMaterialSelect.options[subMaterialSelect.selectedIndex];
        return selected?.dataset?.subtest || 'twk';
    };

    const syncSubtestMode = () => {
        const subtest = getActiveSubtest();
        const isTkp = subtest === 'tkp';

        twkTiuBlocks.forEach((el) => {
            el.hidden = isTkp;
            el.classList.toggle('hidden', isTkp);
            el.classList.toggle('inline-flex', !isTkp);
            const radio = el.querySelector('input[type="radio"]');
            if (radio) {
                radio.disabled = isLocked || isTkp;
                if (isTkp) radio.checked = false;
            }
        });

        tkpBlocks.forEach((el) => {
            el.hidden = !isTkp;
            el.classList.toggle('hidden', !isTkp);
            el.classList.toggle('flex', isTkp);
            const select = el.querySelector('select');
            if (select) {
                select.disabled = isLocked || !isTkp;
            }
        });

        if (subtestBadge) {
            subtestBadge.textContent = subtest.toUpperCase();
        }
        updateLivePreview();
    };

    // Pratinjau gambar lokal sebelum upload
    const imagePreviews = new Map();
    form.querySelectorAll('[data-image-input]').forEach((input) => {
        const slot = input.dataset.imageInput;
        if (!slot) return;
        const existingUrl = input.dataset.existingUrl || '';
        if (existingUrl) {
            imagePreviews.set(slot, existingUrl);
        }

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    imagePreviews.set(slot, String(e.target?.result || ''));
                    updateLivePreview();
                };
                reader.readAsDataURL(file);
            } else {
                if (existingUrl) {
                    imagePreviews.set(slot, existingUrl);
                } else {
                    imagePreviews.delete(slot);
                }
                updateLivePreview();
            }
        });
    });

    form.querySelectorAll('[data-remove-image-checkbox]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => updateLivePreview());
    });

    const previewRoot = document.querySelector('[data-live-preview]');

    function updateLivePreview() {
        if (!previewRoot) return;

        const subtest = getActiveSubtest();
        const selectedOpt = subMaterialSelect?.options[subMaterialSelect.selectedIndex];
        const subMaterialLabel = selectedOpt ? selectedOpt.textContent.trim() : '-';

        const badgeEl = previewRoot.querySelector('[data-preview-subtest]');
        const subMatEl = previewRoot.querySelector('[data-preview-submaterial]');
        if (badgeEl) badgeEl.textContent = subtest.toUpperCase();
        if (subMatEl) subMatEl.textContent = subMaterialLabel;

        const bodyHtml = document.getElementById('question-body-input')?.value || '';
        const bodyTarget = previewRoot.querySelector('[data-preview-body]');
        if (bodyTarget) {
            bodyTarget.innerHTML = bodyHtml || '<p class="text-slate-muted italic">Teks soal belum diisi.</p>';
            renderMath(bodyTarget);
        }

        const setImagePreview = (slot, imgEl) => {
            if (!imgEl) return;
            const removeBox = form.querySelector(`[data-remove-image-checkbox="${slot}"]`);
            const fileInput = form.querySelector(`[data-image-input="${slot}"]`);
            const hasNewFile = Boolean(fileInput?.files?.length);
            const removed = Boolean(removeBox?.checked) && !hasNewFile;
            const src = removed ? '' : (imagePreviews.get(slot) || '');

            if (src) {
                imgEl.src = src;
                imgEl.classList.remove('hidden');
            } else {
                imgEl.removeAttribute('src');
                imgEl.classList.add('hidden');
            }
        };

        setImagePreview('body', previewRoot.querySelector('[data-preview-body-image]'));
        setImagePreview('explanation', previewRoot.querySelector('[data-preview-explanation-image]'));

        const correctRadio = form.querySelector('input[name="correct_option"]:checked');
        const correctLabel = correctRadio ? correctRadio.value : '';

        ['A', 'B', 'C', 'D', 'E'].forEach((label) => {
            const optHtml = document.getElementById(`option-body-${label}`)?.value || '';
            const optTarget = previewRoot.querySelector(`[data-preview-option-body="${label}"]`);
            const optRow = previewRoot.querySelector(`[data-preview-option-row="${label}"]`);
            const optMeta = previewRoot.querySelector(`[data-preview-option-meta="${label}"]`);

            if (optTarget) {
                optTarget.innerHTML = optHtml || `<span class="text-slate-muted italic">Opsi ${label} belum diisi</span>`;
                renderMath(optTarget);
            }

            setImagePreview(`option-${label}`, previewRoot.querySelector(`[data-preview-option-image="${label}"]`));

            if (optRow && optMeta) {
                if (subtest === 'tkp') {
                    const pointInput = form.querySelector(`select[name="options[${label}][tkp_point]"]`);
                    const pointVal = pointInput?.value || '';
                    optMeta.textContent = pointVal ? `Poin ${pointVal}` : 'Belum ada poin';
                    optMeta.classList.remove('hidden');
                    optRow.classList.toggle('is-correct', pointVal === '5');
                } else {
                    const isCorrect = correctLabel === label;
                    optMeta.textContent = isCorrect ? 'Kunci' : '';
                    optMeta.classList.toggle('hidden', !isCorrect);
                    optRow.classList.toggle('is-correct', isCorrect);
                }
            }
        });

        const expHtml = document.getElementById('question-explanation-input')?.value || '';
        const expTarget = previewRoot.querySelector('[data-preview-explanation]');
        if (expTarget) {
            expTarget.innerHTML = expHtml || '<p class="text-slate-muted italic">Pembahasan belum diisi.</p>';
            renderMath(expTarget);
        }

        const kmHtml = document.getElementById('question-key-master-input')?.value || '';
        const kmTarget = previewRoot.querySelector('[data-preview-key-master]');
        if (kmTarget) {
            kmTarget.innerHTML = kmHtml || '<p class="text-slate-muted italic">KEY MASTER belum diisi.</p>';
            renderMath(kmTarget);
        }
    }

    subMaterialSelect?.addEventListener('change', syncSubtestMode);
    form.querySelectorAll('input[name="correct_option"], select[name^="options["]').forEach((el) => {
        el.addEventListener('change', updateLivePreview);
    });

    form.addEventListener('submit', () => {
        editors.forEach(({ quill, hiddenInput }) => {
            const plain = quill.getText().trim();
            hiddenInput.value = plain === '' ? '' : quill.root.innerHTML;
        });
    });

    syncSubtestMode();
}

document.addEventListener('DOMContentLoaded', () => {
    initStaticMath();
    initPreviewThemeToggle();
    initQuestionForm();
});
