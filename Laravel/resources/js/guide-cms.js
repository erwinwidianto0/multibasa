/**
 * MultiBasa Admin Guide CMS: Arc UI (uiarc.dev) Interactive Module
 * Implements: RichTextEditor (contentEditable + slash menu + floating toolbar + markdown shortcuts),
 * InlineEdit (slug), FileDropzone (drag/paste/upload + presets), ConfirmMorph (280ms guard),
 * Switch (instant AJAX toggle), SortableDataTable bulk selection (Shift-click), Tabs, and SEO SERP preview.
 */

import { initArcRichTextEditor } from './guide-rte';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function slugifyText(str) {
    return (str || '')
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function normalizeUrl(input) {
    const val = (input || '').trim();
    if (!val) return '';
    if (/^(https?:|mailto:|tel:|\/|#)/i.test(val)) return val;
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return `mailto:${val}`;
    return `https://${val}`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function initArcConfirmMorph() {
    const containers = document.querySelectorAll('[data-confirm-morph]');
    if (!containers.length) return;

    containers.forEach((container) => {
        if (container.dataset.confirmReady === '1') return;
        container.dataset.confirmReady = '1';

        const trigger = container.querySelector('[data-confirm-trigger]');
        if (!trigger) return;

        const promptText = container.dataset.confirmPrompt || ((typeof window !== 'undefined' && window.__mlbsI18n?.confirmDeletePrompt) || 'Konfirmasi hapus?');
        const yesLabel = container.dataset.confirmYes || ((typeof window !== 'undefined' && window.__mlbsI18n?.confirmDeleteYes) || 'Hapus');
        const cancelLabel = container.dataset.confirmCancel || ((typeof window !== 'undefined' && window.__mlbsI18n?.confirmCancel) || 'Batal');
        const targetFormId = container.dataset.confirmForm || '';

        let panel = null;
        let openedAt = 0;

        const close = ({ restoreFocus = false } = {}) => {
            if (panel) {
                panel.remove();
                panel = null;
            }
            trigger.classList.remove('hidden');
            container.removeAttribute('data-confirm-open');
            document.removeEventListener('mousedown', onOutsidePress);
            document.removeEventListener('keydown', onKeyDown);
            if (restoreFocus) trigger.focus();
        };

        const onOutsidePress = (e) => {
            if (!container.contains(e.target)) {
                close();
            }
        };

        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                close({ restoreFocus: true });
            }
        };

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();

            // Close any other open confirm morphs first
            document.querySelectorAll('[data-confirm-morph][data-confirm-open="true"]').forEach((other) => {
                if (other !== container) {
                    const cancelBtn = other.querySelector('[data-confirm-cancel-btn]');
                    if (cancelBtn) cancelBtn.click();
                }
            });

            openedAt = Date.now();
            trigger.classList.add('hidden');
            container.setAttribute('data-confirm-open', 'true');

            panel = document.createElement('span');
            panel.className = 'arc-confirm-morph-face';
            panel.setAttribute('role', 'group');
            panel.setAttribute('aria-label', promptText);
            panel.innerHTML = `
                <span class="arc-confirm-morph-prompt">${escapeHtml(promptText)}</span>
                <button type="button" class="arc-confirm-morph-cancel" data-confirm-cancel-btn>${escapeHtml(cancelLabel)}</button>
                <button type="button" class="arc-confirm-morph-yes" data-confirm-yes-btn>${escapeHtml(yesLabel)}</button>
            `;
            container.appendChild(panel);

            const cancelBtn = panel.querySelector('[data-confirm-cancel-btn]');
            const yesBtn = panel.querySelector('[data-confirm-yes-btn]');

            cancelBtn.addEventListener('click', (ev) => {
                ev.preventDefault();
                close({ restoreFocus: true });
            });

            yesBtn.addEventListener('click', (ev) => {
                ev.preventDefault();
                // 280ms anti-accidental-double-click guard per Arc ConfirmMorph spec
                if (Date.now() - openedAt < 280) return;

                yesBtn.disabled = true;
                yesBtn.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.processing) || 'Memproses...';

                const form = targetFormId
                    ? document.getElementById(targetFormId)
                    : (container.tagName === 'FORM' ? container : container.closest('form'));

                if (form) {
                    window.__arcGuideBypassUnload = true;
                    form.submit();
                }
            });

            yesBtn.focus();
            document.addEventListener('keydown', onKeyDown);
            requestAnimationFrame(() => {
                document.addEventListener('mousedown', onOutsidePress);
            });
        });
    });
}

function initArcSwitchToggle() {
    const switches = document.querySelectorAll('[data-arc-switch]');
    if (!switches.length) return;

    switches.forEach((btn) => {
        if (btn.dataset.switchReady === '1') return;
        btn.dataset.switchReady = '1';

        btn.addEventListener('click', async () => {
            if (btn.dataset.busy === '1') return;
            const url = btn.dataset.switchUrl;
            if (!url) return;

            const prev = btn.getAttribute('aria-checked') === 'true';
            const next = !prev;
            btn.dataset.busy = '1';
            btn.setAttribute('aria-checked', next ? 'true' : 'false');

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!res.ok) throw new Error('Request failed');
                const data = await res.json();
                if (typeof data.is_featured === 'boolean') {
                    btn.setAttribute('aria-checked', data.is_featured ? 'true' : 'false');
                }
            } catch {
                // Roll back state on failure
                btn.setAttribute('aria-checked', prev ? 'true' : 'false');
            } finally {
                delete btn.dataset.busy;
            }
        });
    });
}

function initArcTableBulkSelection() {
    const root = document.querySelector('[data-arc-guide-list]');
    if (!root) return;

    const selectAll = root.querySelector('[data-bulk-select-all]');
    const rowChecks = Array.from(root.querySelectorAll('[data-bulk-row]'));
    const bulkBar = root.querySelector('[data-bulk-bar]');
    const countLabel = root.querySelector('[data-bulk-count]');
    const clearBtn = root.querySelector('[data-bulk-clear]');
    const hiddenContainer = root.querySelector('[data-bulk-inputs]');

    if (!rowChecks.length || !bulkBar) return;

    let lastCheckedIndex = -1;

    const sync = () => {
        const selected = rowChecks.filter((cb) => cb.checked).map((cb) => cb.value);
        const count = selected.length;

        if (selectAll) {
            selectAll.checked = count > 0 && count === rowChecks.length;
            selectAll.indeterminate = count > 0 && count < rowChecks.length;
        }

        if (count > 0) {
            bulkBar.classList.remove('hidden');
            if (countLabel) {
                countLabel.textContent = ((typeof window !== 'undefined' && window.__mlbsI18n?.guidesBulkSelectedTpl) || ':count panduan dipilih').replace(':count', String(count));
            }
        } else {
            bulkBar.classList.add('hidden');
        }

        if (hiddenContainer) {
            hiddenContainer.innerHTML = selected
                .map((id) => `<input type="hidden" name="ids[]" value="${escapeHtml(id)}">`)
                .join('');
        }
    };

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            rowChecks.forEach((cb) => {
                cb.checked = selectAll.checked;
            });
            sync();
        });
    }

    rowChecks.forEach((cb, index) => {
        cb.addEventListener('click', (e) => {
            if (e.shiftKey && lastCheckedIndex >= 0) {
                const start = Math.min(lastCheckedIndex, index);
                const end = Math.max(lastCheckedIndex, index);
                for (let i = start; i <= end; i++) {
                    rowChecks[i].checked = cb.checked;
                }
            }
            lastCheckedIndex = index;
            sync();
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            rowChecks.forEach((cb) => {
                cb.checked = false;
            });
            sync();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !bulkBar.classList.contains('hidden')) {
            rowChecks.forEach((cb) => {
                cb.checked = false;
            });
            sync();
        }
    });
}

function initArcInlineSlug() {
    const editorRoot = document.querySelector('[data-arc-guide-editor]');
    const slugWrap = document.querySelector('[data-inline-slug]');
    if (!editorRoot || !slugWrap) return;

    const isEdit = editorRoot.dataset.isEdit === 'true';
    const titleInput = editorRoot.querySelector('[data-guide-title]');
    const displayBtn = slugWrap.querySelector('[data-slug-display-btn]');
    const displayText = slugWrap.querySelector('[data-slug-display]');
    const editorBox = slugWrap.querySelector('[data-slug-editor-wrap]');
    const slugInput = slugWrap.querySelector('[data-slug-input]');
    const doneBtn = slugWrap.querySelector('[data-slug-done]');
    const baseUrl = slugWrap.dataset.baseUrl || '';

    let userEditedSlug = isEdit || (slugInput && slugInput.value.trim() !== '');

    const updateDisplays = (val) => {
        const clean = slugifyText(val);
        if (displayText) {
            displayText.textContent = clean || ((typeof window !== 'undefined' && window.__mlbsI18n?.guideSlugPlaceholder) || 'slug-otomatis-dari-judul');
        }
        const seoUrl = document.querySelector('[data-seo-preview-url]');
        if (seoUrl) {
            seoUrl.textContent = `${baseUrl}/${clean || ((typeof window !== 'undefined' && window.__mlbsI18n?.guideSeoSlugFallback) || 'slug-panduan')}`;
        }
    };

    const openEdit = () => {
        if (!displayBtn || !editorBox || !slugInput) return;
        displayBtn.classList.add('hidden');
        editorBox.classList.remove('hidden');
        editorBox.classList.add('flex');
        slugInput.focus();
        slugInput.select();
    };

    const commitEdit = () => {
        if (!displayBtn || !editorBox || !slugInput) return;
        const clean = slugifyText(slugInput.value);
        slugInput.value = clean;
        userEditedSlug = clean !== '';
        updateDisplays(clean || (titleInput ? titleInput.value : ''));
        editorBox.classList.add('hidden');
        editorBox.classList.remove('flex');
        displayBtn.classList.remove('hidden');
    };

    if (displayBtn) displayBtn.addEventListener('click', openEdit);
    if (doneBtn) doneBtn.addEventListener('click', commitEdit);

    if (slugInput) {
        slugInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                commitEdit();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                editorBox.classList.add('hidden');
                editorBox.classList.remove('flex');
                displayBtn.classList.remove('hidden');
                displayBtn.focus();
            }
        });
    }

    if (titleInput) {
        titleInput.addEventListener('input', () => {
            if (!userEditedSlug) {
                const auto = slugifyText(titleInput.value);
                if (slugInput) slugInput.value = auto;
                updateDisplays(auto);
            }
        });
    }
}

function initArcDropzone() {
    const picker = document.querySelector('[data-arc-cover-picker]');
    if (!picker) return;

    const uploadUrl = picker.dataset.uploadUrl || '';
    const dropzone = picker.querySelector('[data-arc-dropzone]');
    const fileInput = picker.querySelector('[data-dropzone-input]');
    const labelEl = picker.querySelector('[data-dropzone-label]');
    const errorEl = picker.querySelector('[data-dropzone-error]');
    const previewWrap = picker.querySelector('[data-cover-preview-wrap]');
    const previewImg = picker.querySelector('[data-cover-preview]');
    const removeBtn = picker.querySelector('[data-cover-remove-btn]');
    const pathInput = picker.querySelector('[data-cover-path-input]');

    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxBytes = 2 * 1024 * 1024;

    const showError = (msg) => {
        if (!errorEl) return;
        if (!msg) {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
        } else {
            errorEl.classList.remove('hidden');
            errorEl.textContent = msg;
        }
    };

    const setPreviewState = (src) => {
        const hasImg = Boolean(src && src.trim() !== '');
        if (previewWrap) {
            previewWrap.classList.toggle('hidden', !hasImg);
        }
        if (removeBtn) {
            removeBtn.classList.toggle('hidden', !hasImg);
        }
        if (previewImg) {
            if (hasImg) {
                previewImg.src = src;
            } else {
                previewImg.removeAttribute('src');
            }
        }
    };

    const handleFile = async (file) => {
        showError('');
        if (!file) return;

        if (!allowedMimes.includes(file.type)) {
            showError(((typeof window !== 'undefined' && window.__mlbsI18n?.coverInvalidType) || 'Format gambar harus JPG, PNG, atau WebP (unggah SVG tidak diizinkan demi keamanan).'));
            return;
        }
        if (file.size > maxBytes) {
            showError(((typeof window !== 'undefined' && window.__mlbsI18n?.coverTooLarge) || 'Ukuran berkas melebihi batas maksimal 2 MB.'));
            return;
        }

        const prevSrc = previewImg ? (previewImg.getAttribute('src') || '') : '';
        const localUrl = URL.createObjectURL(file);
        setPreviewState(localUrl);

        if (!uploadUrl) return;

        if (labelEl) labelEl.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.coverUploading) || 'Mengunggah gambar...';
        dropzone.setAttribute('data-uploading', 'true');

        try {
            const fd = new FormData();
            fd.append('image', file);

            const res = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                const firstError = data?.errors?.image?.[0] || data?.message || (typeof window !== 'undefined' && window.__mlbsI18n?.coverUploadFailed) || 'Gagal mengunggah gambar.';
                throw new Error(firstError);
            }

            if (pathInput) pathInput.value = data.path;
            setPreviewState(data.url);
            if (fileInput) fileInput.value = '';
            if (labelEl) labelEl.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.coverReplace) || 'Ganti gambar sampul';
        } catch (err) {
            setPreviewState(prevSrc);
            showError(err.message || ((typeof window !== 'undefined' && window.__mlbsI18n?.coverUploadRetry) || 'Gagal mengunggah gambar. Silakan coba lagi.'));
            if (labelEl) {
                labelEl.textContent = prevSrc
                    ? ((typeof window !== 'undefined' && window.__mlbsI18n?.coverReplace) || 'Ganti gambar sampul')
                    : ((typeof window !== 'undefined' && window.__mlbsI18n?.coverUploadCta) || 'Unggah gambar sampul');
            }
        } finally {
            dropzone.removeAttribute('data-uploading');
            URL.revokeObjectURL(localUrl);
        }
    };

    if (removeBtn) {
        removeBtn.addEventListener('click', () => {
            if (pathInput) {
                pathInput.value = '';
                pathInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (fileInput) fileInput.value = '';
            setPreviewState('');
            showError('');
            if (labelEl) labelEl.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.coverUploadCta) || 'Unggah gambar sampul';
        });
    }

    if (dropzone && fileInput) {
        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) {
                handleFile(fileInput.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.setAttribute('data-dragover', 'true');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.removeAttribute('data-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer?.files;
            if (files && files[0]) {
                handleFile(files[0]);
            }
        });

        dropzone.addEventListener('paste', (e) => {
            const items = e.clipboardData?.items;
            if (!items) return;
            for (const item of items) {
                if (item.kind === 'file' && item.type.startsWith('image/')) {
                    const f = item.getAsFile();
                    if (f) {
                        e.preventDefault();
                        handleFile(f);
                        break;
                    }
                }
            }
        });
    }
}

function initQuickCategoryForm() {
    const box = document.querySelector('[data-quick-category-box]');
    if (!box) return;

    const toggleBtn = box.querySelector('[data-quick-cat-toggle]');
    const panel = box.querySelector('[data-quick-cat-panel]');
    const nameInput = box.querySelector('[data-quick-cat-name]');
    const colorSelect = box.querySelector('[data-quick-cat-color]');
    const submitBtn = box.querySelector('[data-quick-cat-submit]');
    const errorEl = box.querySelector('[data-quick-cat-error]');
    const mainSelect = box.querySelector('[data-category-select]');

    if (!toggleBtn || !panel || !submitBtn || !nameInput || !mainSelect) return;

    toggleBtn.addEventListener('click', () => {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
            nameInput.focus();
        }
    });

    nameInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            submitBtn.click();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            panel.classList.add('hidden');
            toggleBtn.focus();
        }
    });

    submitBtn.addEventListener('click', async () => {
        const name = nameInput.value.trim();
        if (!name) {
            if (errorEl) {
                errorEl.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.catNameRequired) || 'Masukkan nama kategori terlebih dahulu.';
                errorEl.classList.remove('hidden');
            }
            nameInput.focus();
            return;
        }

        if (errorEl) errorEl.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.saving) || 'Menyimpan...';

        try {
            const res = await fetch(panel.dataset.quickCatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    name,
                    color: colorSelect ? colorSelect.value : 'teal',
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                const msg = data?.errors?.name?.[0] || data?.message || (typeof window !== 'undefined' && window.__mlbsI18n?.catCreateFailed) || 'Gagal menambah kategori.';
                throw new Error(msg);
            }

            const opt = document.createElement('option');
            opt.value = String(data.category.id);
            opt.textContent = data.category.name;
            opt.selected = true;
            mainSelect.appendChild(opt);

            nameInput.value = '';
            panel.classList.add('hidden');
        } catch (err) {
            if (errorEl) {
                errorEl.textContent = err.message || ((typeof window !== 'undefined' && window.__mlbsI18n?.catCreateFailed) || 'Gagal menambah kategori.');
                errorEl.classList.remove('hidden');
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = (typeof window !== 'undefined' && window.__mlbsI18n?.addBtn) || 'Tambah';
        }
    });
}

function initSeoAndCounters() {
    const editorRoot = document.querySelector('[data-arc-guide-editor]');
    if (!editorRoot) return;

    const titleInput = editorRoot.querySelector('[data-guide-title]');
    const excerptInput = editorRoot.querySelector('[data-guide-excerpt]');
    const excerptCounter = editorRoot.querySelector('[data-excerpt-counter]');
    const seoTitleInput = editorRoot.querySelector('[data-seo-title]');
    const seoDescInput = editorRoot.querySelector('[data-seo-desc]');
    const seoTitleCount = editorRoot.querySelector('[data-seo-title-count]');
    const seoDescCount = editorRoot.querySelector('[data-seo-desc-count]');
    const previewTitle = editorRoot.querySelector('[data-seo-preview-title]');
    const previewDesc = editorRoot.querySelector('[data-seo-preview-desc]');
    const form = document.getElementById('guideEditorForm');

    const syncSeo = () => {
        if (excerptInput && excerptCounter) {
            excerptCounter.textContent = ((typeof window !== 'undefined' && window.__mlbsI18n?.charCountTpl) || ':count karakter').replace(':count', String(excerptInput.value.trim().length));
        }
        const effectiveTitle = (seoTitleInput?.value.trim() || titleInput?.value.trim() || ((typeof window !== 'undefined' && window.__mlbsI18n?.seoPreviewTitleFallback) || 'Judul panduan di hasil pencarian Google'));
        const effectiveDesc = (seoDescInput?.value.trim() || excerptInput?.value.trim() || ((typeof window !== 'undefined' && window.__mlbsI18n?.seoPreviewDescFallback) || 'Deskripsi meta singkat yang membantu pengunjung memahami isi panduan Anda.'));

        if (previewTitle) previewTitle.textContent = effectiveTitle;
        if (previewDesc) previewDesc.textContent = effectiveDesc;
        if (seoTitleCount) seoTitleCount.textContent = `${(seoTitleInput?.value.trim() || '').length} / 60`;
        if (seoDescCount) seoDescCount.textContent = `${(seoDescInput?.value.trim() || '').length} / 160`;
    };

    [titleInput, excerptInput, seoTitleInput, seoDescInput].forEach((el) => {
        if (el) el.addEventListener('input', syncSeo);
    });
    syncSeo();

    // Sync status dropdown with primary publish/update button label
    const statusSelect = document.getElementById('guideStatusSelect');
    const primaryPublishBtn = editorRoot.querySelector('[data-publish-primary-btn]');
    if (statusSelect && primaryPublishBtn && primaryPublishBtn.value === 'update') {
        const syncPublishLabel = () => {
            primaryPublishBtn.textContent = statusSelect.value === 'draft'
                ? ((typeof window !== 'undefined' && window.__mlbsI18n?.saveDraftChanges) || 'Simpan perubahan (Draf)')
                : ((typeof window !== 'undefined' && window.__mlbsI18n?.updateGuide) || 'Perbarui panduan');
        };
        statusSelect.addEventListener('change', syncPublishLabel);
        syncPublishLabel();
    }

    // Unsaved changes guard (bypass on intentional submit, duplicate, or trash)
    if (form) {
        let dirty = false;
        window.__arcGuideBypassUnload = false;
        form.addEventListener('input', () => {
            dirty = true;
        });
        form.addEventListener('change', () => {
            dirty = true;
        });
        form.addEventListener('submit', () => {
            dirty = false;
            window.__arcGuideBypassUnload = true;
        });
        ['duplicateGuideForm', 'deleteGuideForm'].forEach((id) => {
            const auxForm = document.getElementById(id);
            if (auxForm) {
                auxForm.addEventListener('submit', () => {
                    dirty = false;
                    window.__arcGuideBypassUnload = true;
                });
            }
        });
        window.addEventListener('beforeunload', (e) => {
            if (dirty && !window.__arcGuideBypassUnload) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }
}

export function initArcGuideCms() {
    initArcConfirmMorph();
    initArcSwitchToggle();
    initArcTableBulkSelection();
    initArcInlineSlug();
    initArcDropzone();
    initArcRichTextEditor();
    initQuickCategoryForm();
    initSeoAndCounters();
}
