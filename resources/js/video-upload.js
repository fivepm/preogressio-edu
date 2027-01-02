import * as tus from 'tus-js-client';

function initBunnyVideoUploader() {
    const form = document.querySelector('[data-bunny-upload-form]');
    if (!form) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const initUrl = form.getAttribute('data-init-url') || '';
    const fileInput = form.querySelector('[data-video-file]');
    const startBtn = form.querySelector('[data-upload-start]');
    const pauseBtn = form.querySelector('[data-upload-pause]');
    const resumeBtn = form.querySelector('[data-upload-resume]');
    const progressWrap = form.querySelector('[data-upload-progress-wrap]');
    const progressBar = form.querySelector('[data-upload-progress-bar]');
    const progressPercent = form.querySelector('[data-upload-progress-percent]');
    const statusText = form.querySelector('[data-upload-status]');
    const errorBox = form.querySelector('[data-upload-error]');
    const successBox = form.querySelector('[data-upload-success]');
    const editLink = form.querySelector('[data-upload-edit-link]');
    const subtestSelect = form.querySelector('[name="subtest"]');
    const subMaterialSelect = form.querySelector('[name="sub_material_id"]');

    let currentUpload = null;
    let activeVideoMeta = null;

    function filterSubMaterials() {
        if (!subtestSelect || !subMaterialSelect) {
            return;
        }
        const selectedSubtest = subtestSelect.value;
        Array.from(subMaterialSelect.options).forEach((option) => {
            const optSubtest = option.getAttribute('data-subtest');
            if (!optSubtest) {
                option.hidden = false;
                return;
            }
            const match = optSubtest === selectedSubtest;
            option.hidden = !match;
            if (!match && option.selected) {
                subMaterialSelect.value = '';
            }
        });
    }

    if (subtestSelect) {
        subtestSelect.addEventListener('change', filterSubMaterials);
        filterSubMaterials();
    }

    function showError(message) {
        if (!errorBox) return;
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
    }

    function clearError() {
        if (!errorBox) return;
        errorBox.textContent = '';
        errorBox.classList.add('hidden');
    }

    function setProgress(pct, label) {
        if (progressWrap) progressWrap.classList.remove('hidden');
        const clamped = Math.max(0, Math.min(100, pct));
        if (progressBar) progressBar.style.width = `${clamped}%`;
        if (progressPercent) progressPercent.textContent = `${clamped.toFixed(1)}%`;
        if (statusText && label) statusText.textContent = label;
    }

    function collectPayload() {
        const fd = new FormData(form);
        return {
            subtest: fd.get('subtest'),
            sub_material_id: fd.get('sub_material_id') || null,
            title: fd.get('title'),
            description: fd.get('description') || null,
            sort_order: Number(fd.get('sort_order') || 0),
            package_ids: fd.getAll('package_ids[]').map(Number),
            bundle_ids: fd.getAll('bundle_ids[]').map(Number),
            offline_class_ids: fd.getAll('offline_class_ids[]').map(Number),
        };
    }

    async function fetchFreshSignature(signatureUrl) {
        const res = await fetch(signatureUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        const data = await res.json();
        if (!res.ok || !data.upload) {
            throw new Error(data.message || 'Gagal memperbarui tanda tangan upload.');
        }
        return data.upload;
    }

    function startTusTransfer(file, uploadConfig, videoMeta) {
        currentUpload = new tus.Upload(file, {
            endpoint: uploadConfig.tus_endpoint,
            retryDelays: [0, 3000, 5000, 10000, 20000],
            headers: {
                AuthorizationSignature: uploadConfig.signature,
                AuthorizationExpire: String(uploadConfig.expiration_time),
                LibraryId: String(uploadConfig.library_id),
                VideoId: String(uploadConfig.video_id),
            },
            metadata: {
                filetype: file.type || 'video/mp4',
                title: videoMeta.title || file.name,
            },
            onError(err) {
                showError(`Upload terhenti: ${err?.message || 'Koneksi terputus.'} Anda dapat menekan Lanjutkan Upload.`);
                if (pauseBtn) pauseBtn.classList.add('hidden');
                if (resumeBtn) resumeBtn.classList.remove('hidden');
                if (statusText) statusText.textContent = 'Upload terhenti. Siap dilanjutkan.';
            },
            onProgress(bytesUploaded, bytesTotal) {
                const pct = bytesTotal > 0 ? (bytesUploaded / bytesTotal) * 100 : 0;
                const mbDone = (bytesUploaded / (1024 * 1024)).toFixed(1);
                const mbTotal = (bytesTotal / (1024 * 1024)).toFixed(1);
                setProgress(pct, `Mengunggah langsung ke Bunny Stream (${mbDone} MB / ${mbTotal} MB)...`);
            },
            async onSuccess() {
                setProgress(100, 'Upload selesai. Memeriksa status encoding di Bunny Stream...');
                if (pauseBtn) pauseBtn.classList.add('hidden');
                if (resumeBtn) resumeBtn.classList.add('hidden');

                try {
                    await fetch(videoMeta.sync_url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                } catch {
                    // Status encoding dapat disinkronkan ulang lewat webhook atau tombol Cek Status.
                }

                if (statusText) {
                    statusText.textContent = 'Upload selesai. Video sedang diproses (encoding) di Bunny Stream.';
                }
                if (successBox) {
                    successBox.classList.remove('hidden');
                }
                if (editLink && videoMeta.edit_url) {
                    editLink.setAttribute('href', videoMeta.edit_url);
                }
            },
        });

        currentUpload.findPreviousUploads().then((previousUploads) => {
            if (previousUploads.length > 0) {
                currentUpload.resumeFromPreviousUpload(previousUploads[0]);
            }
            currentUpload.start();
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError();

        const file = fileInput?.files?.[0];
        if (!file) {
            showError('Pilih file video terlebih dahulu.');
            return;
        }

        if (startBtn) {
            startBtn.disabled = true;
            startBtn.textContent = 'Menyiapkan upload...';
        }

        try {
            const response = await fetch(initUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(collectPayload()),
            });

            const data = await response.json();
            if (!response.ok) {
                const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstErr || data?.message || 'Gagal menyiapkan upload video.');
            }

            activeVideoMeta = data.video;
            setProgress(0, 'Tanda tangan diterima. Memulai upload langsung ke Bunny Stream...');
            if (pauseBtn) pauseBtn.classList.remove('hidden');
            if (resumeBtn) resumeBtn.classList.add('hidden');

            startTusTransfer(file, data.upload, data.video);
        } catch (err) {
            showError(err?.message || 'Terjadi kesalahan saat menyiapkan upload.');
            if (startBtn) {
                startBtn.disabled = false;
                startBtn.textContent = 'Mulai Upload ke Bunny Stream';
            }
        }
    });

    if (pauseBtn) {
        pauseBtn.addEventListener('click', () => {
            if (currentUpload) {
                currentUpload.abort();
                pauseBtn.classList.add('hidden');
                if (resumeBtn) resumeBtn.classList.remove('hidden');
                if (statusText) statusText.textContent = 'Upload dijeda. Klik Lanjutkan Upload untuk meneruskan.';
            }
        });
    }

    if (resumeBtn) {
        resumeBtn.addEventListener('click', async () => {
            clearError();
            if (!currentUpload || !activeVideoMeta) {
                return;
            }
            try {
                const fresh = await fetchFreshSignature(activeVideoMeta.signature_url);
                currentUpload.options.headers = {
                    AuthorizationSignature: fresh.signature,
                    AuthorizationExpire: String(fresh.expiration_time),
                    LibraryId: String(fresh.library_id),
                    VideoId: String(fresh.video_id),
                };
                resumeBtn.classList.add('hidden');
                if (pauseBtn) pauseBtn.classList.remove('hidden');
                if (statusText) statusText.textContent = 'Melanjutkan upload ke Bunny Stream...';
                currentUpload.start();
            } catch (err) {
                showError(err?.message || 'Gagal melanjutkan upload.');
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', initBunnyVideoUploader);
