/**
 * MultiBasa Admin Guide CMS: Arc UI (uiarc.dev) Interactive Module
 * Implements: RichTextEditor (contentEditable + slash menu + floating toolbar + markdown shortcuts),
 * InlineEdit (slug), FileDropzone (drag/paste/upload + presets), ConfirmMorph (280ms guard),
 * Switch (instant AJAX toggle), SortableDataTable bulk selection (Shift-click), Tabs, and SEO SERP preview.
 */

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

        const promptText = container.dataset.confirmPrompt || 'Konfirmasi hapus?';
        const yesLabel = container.dataset.confirmYes || 'Hapus';
        const cancelLabel = container.dataset.confirmCancel || 'Batal';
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
                yesBtn.textContent = 'Memproses...';

                const form = targetFormId
                    ? document.getElementById(targetFormId)
                    : (container.tagName === 'FORM' ? container : container.closest('form'));

                if (form) {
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
                countLabel.textContent = `${count} panduan dipilih`;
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
            displayText.textContent = clean || 'slug-otomatis-dari-judul';
        }
        const seoUrl = document.querySelector('[data-seo-preview-url]');
        if (seoUrl) {
            seoUrl.textContent = `${baseUrl}/${clean || 'slug-panduan'}`;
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
    const previewImg = picker.querySelector('[data-cover-preview]');
    const pathInput = picker.querySelector('[data-cover-path-input]');
    const presetBtns = Array.from(picker.querySelectorAll('[data-cover-preset]'));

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

    const clearPresetHighlight = () => {
        presetBtns.forEach((b) => b.setAttribute('data-selected', 'false'));
    };

    const handleFile = async (file) => {
        showError('');
        if (!file) return;

        if (!allowedMimes.includes(file.type)) {
            showError('Format gambar harus JPG, PNG, atau WebP (unggah SVG tidak diizinkan demi keamanan).');
            return;
        }
        if (file.size > maxBytes) {
            showError('Ukuran berkas melebihi batas maksimal 2 MB.');
            return;
        }

        const localUrl = URL.createObjectURL(file);
        if (previewImg) previewImg.src = localUrl;
        clearPresetHighlight();

        if (!uploadUrl) return;

        if (labelEl) labelEl.textContent = 'Mengunggah gambar...';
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
                const firstError = data?.errors?.image?.[0] || data?.message || 'Gagal mengunggah gambar.';
                throw new Error(firstError);
            }

            if (pathInput) pathInput.value = data.path;
            if (previewImg) previewImg.src = data.url;
            if (fileInput) fileInput.value = '';
            if (labelEl) labelEl.textContent = 'Gambar sampul terunggah';
        } catch (err) {
            showError(err.message || 'Gagal mengunggah gambar. Silakan coba lagi.');
            if (labelEl) labelEl.textContent = 'Unggah gambar sampul';
        } finally {
            dropzone.removeAttribute('data-uploading');
            URL.revokeObjectURL(localUrl);
        }
    };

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

    presetBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const presetPath = btn.dataset.coverPreset || '';
            const presetUrl = btn.dataset.coverPresetUrl || '';
            if (pathInput) pathInput.value = presetPath;
            if (previewImg && presetUrl) previewImg.src = presetUrl;
            if (fileInput) fileInput.value = '';
            showError('');
            if (labelEl) labelEl.textContent = 'Unggah gambar sampul';
            presetBtns.forEach((b) => b.setAttribute('data-selected', b === btn ? 'true' : 'false'));
        });
    });
}

function initArcRichTextEditor() {
    const root = document.querySelector('[data-arc-rte]');
    if (!root) return;

    const surface = root.querySelector('[data-rte-surface]');
    const source = root.querySelector('[data-rte-source]');
    const preview = root.querySelector('[data-rte-preview]');
    const statsEl = root.querySelector('[data-rte-stats]');
    const liveEl = root.querySelector('[data-rte-live]');
    const floatBar = root.querySelector('[data-rte-float]');
    const floatActions = root.querySelector('[data-rte-float-actions]');
    const floatLink = root.querySelector('[data-rte-float-link]');
    const linkInput = root.querySelector('[data-rte-link-input]');
    const slashMenu = root.querySelector('[data-rte-slash]');
    const slashItems = Array.from(root.querySelectorAll('[data-slash-cmd]'));
    const tabBtns = Array.from(root.querySelectorAll('[data-rte-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-rte-panel]'));
    const readTimeInput = document.querySelector('[data-readtime-input]');
    const readTimeAutoBtn = document.querySelector('[data-readtime-auto]');
    const editorRoot = document.querySelector('[data-arc-guide-editor]');
    const isEdit = editorRoot?.dataset.isEdit === 'true';

    if (!surface || !source) return;

    let readTimeManual = isEdit;
    let savedRange = null;
    let slashOpen = false;
    let slashActiveIdx = 0;
    let currentMode = 'visual';

    // Initialize visual surface from hidden HTML source
    surface.innerHTML = source.value.trim() || '<p><br></p>';

    const announce = (msg) => {
        if (liveEl) liveEl.textContent = msg;
    };

    const syncFromSurface = () => {
        const html = surface.innerHTML.trim();
        source.value = html === '<br>' || html === '' ? '<p></p>' : html;
        updateStats();
    };

    const syncFromSource = () => {
        surface.innerHTML = source.value.trim() || '<p><br></p>';
        updateStats();
    };

    const computeReadStats = () => {
        const text = (surface.innerText || surface.textContent || '').trim();
        const words = text ? text.split(/\s+/).filter(Boolean).length : 0;
        const mins = Math.max(1, Math.ceil(words / 200));
        return { words, mins };
    };

    const updateStats = () => {
        const { words, mins } = computeReadStats();
        if (statsEl) {
            statsEl.textContent = `${words} kata · Estimasi baca ${mins} menit`;
        }
        if (readTimeInput && !readTimeManual) {
            readTimeInput.value = String(mins);
        }
    };

    if (readTimeInput) {
        readTimeInput.addEventListener('input', () => {
            readTimeManual = true;
        });
    }

    if (readTimeAutoBtn && readTimeInput) {
        readTimeAutoBtn.addEventListener('click', () => {
            readTimeManual = false;
            const { mins } = computeReadStats();
            readTimeInput.value = String(mins);
            announce(`Estimasi waktu baca diperbarui menjadi ${mins} menit.`);
        });
    }

    // Arc Tabs (Editor visual / Kode HTML / Pratinjau) — track currentMode so HTML edits are NEVER overwritten!
    const switchTab = (mode) => {
        if (mode === currentMode) return;

        if (currentMode === 'visual') {
            syncFromSurface();
        } else if (currentMode === 'html') {
            syncFromSource();
        }

        if (mode === 'preview') {
            if (preview) {
                // Strip any script tags in live client preview for safety
                const tpl = document.createElement('template');
                tpl.innerHTML = source.value;
                tpl.content.querySelectorAll('script, iframe, object, embed').forEach((el) => el.remove());
                preview.innerHTML = tpl.innerHTML;
            }
            const titleEl = document.querySelector('[data-guide-title]');
            const excerptEl = document.querySelector('[data-guide-excerpt]');
            const prevTitle = root.querySelector('[data-preview-title]');
            const prevExcerpt = root.querySelector('[data-preview-excerpt]');
            if (prevTitle && titleEl) prevTitle.textContent = titleEl.value.trim() || 'Pratinjau judul panduan';
            if (prevExcerpt && excerptEl) prevExcerpt.textContent = excerptEl.value.trim();
        }

        currentMode = mode;

        tabBtns.forEach((btn) => {
            const active = btn.dataset.rteTab === mode;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
            p.classList.toggle('hidden', p.dataset.rtePanel !== mode);
        });
        hideFloat();
        closeSlash();
    };

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.rteTab));
        btn.addEventListener('keydown', (e) => {
            const idx = tabBtns.indexOf(btn);
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                const next = tabBtns[(idx + 1) % tabBtns.length];
                next.focus();
                switchTab(next.dataset.rteTab);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                const prev = tabBtns[(idx - 1 + tabBtns.length) % tabBtns.length];
                prev.focus();
                switchTab(prev.dataset.rteTab);
            }
        });
    });

    const setCaretInside = (el) => {
        const range = document.createRange();
        range.selectNodeContents(el);
        range.collapse(false);
        const sel = window.getSelection();
        if (sel) {
            sel.removeAllRanges();
            sel.addRange(range);
        }
    };

    const convertCurrentBlockTo = (tag) => {
        surface.focus();
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            let node = sel.anchorNode;
            let block = null;

            if (node && node !== surface) {
                let curr = node.nodeType === Node.ELEMENT_NODE ? node : node.parentNode;
                while (curr && curr !== surface) {
                    if (['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'BLOCKQUOTE'].includes(curr.nodeName)) {
                        block = curr;
                        break;
                    }
                    curr = curr.parentNode;
                }
            }

            if (block && surface.contains(block) && !block.classList.contains('arc-blog-reader-callout')) {
                const replacement = document.createElement(tag);
                if (block.innerHTML.trim() === '' || block.innerHTML === '<br>') {
                    replacement.innerHTML = '<br>';
                } else {
                    replacement.innerHTML = block.innerHTML;
                }
                block.replaceWith(replacement);
                setCaretInside(replacement);
                syncFromSurface();
                updateToolbarStates();
                return;
            }

            // Bare text node or empty surface: create the block directly and place caret inside
            const newEl = document.createElement(tag);
            if (node && node.nodeType === Node.TEXT_NODE && node.parentNode === surface) {
                const txt = node.textContent || '';
                if (txt.trim() !== '') {
                    newEl.textContent = txt;
                } else {
                    newEl.innerHTML = '<br>';
                }
                node.replaceWith(newEl);
            } else {
                newEl.innerHTML = '<br>';
                surface.appendChild(newEl);
            }
            setCaretInside(newEl);
            syncFromSurface();
            updateToolbarStates();
            return;
        }

        document.execCommand('formatBlock', false, `<${tag}>`);
        syncFromSurface();
        updateToolbarStates();
    };

    // Block / Inline insertion helpers
    const execBlock = (tag) => {
        convertCurrentBlockTo(tag);
        announce(`Format blok diubah ke ${tag.toUpperCase()}`);
    };

    const toggleInlineCode = () => {
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (!surface.contains(range.commonAncestorContainer)) return;

        const parentCode = range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE
            ? range.commonAncestorContainer.closest('code')
            : range.commonAncestorContainer.parentElement?.closest('code');

        if (parentCode && !parentCode.closest('pre')) {
            const textNode = document.createTextNode(parentCode.textContent || '');
            parentCode.replaceWith(textNode);
        } else if (!range.collapsed) {
            const code = document.createElement('code');
            code.textContent = range.toString();
            range.deleteContents();
            range.insertNode(code);
            sel.collapseToEnd();
        }
        syncFromSurface();
        updateToolbarStates();
    };

    const insertSpecialBlock = (type) => {
        surface.focus();
        if (type === 'pre' || type === 'callout' || type === 'hr') {
            const sel = window.getSelection();
            let insertedEl = null;

            if (type === 'pre') {
                const pre = document.createElement('pre');
                const code = document.createElement('code');
                code.textContent = '// Tulis potongan kode di sini';
                pre.appendChild(code);
                insertedEl = pre;
            } else if (type === 'callout') {
                const callout = document.createElement('div');
                callout.className = 'arc-blog-reader-callout';
                callout.innerHTML = '<div><strong>Kiat penting:</strong> Tulis catatan penting untuk pembaca di sini.</div>';
                insertedEl = callout;
            } else if (type === 'hr') {
                insertedEl = document.createElement('hr');
            }

            if (sel && sel.rangeCount > 0) {
                const range = sel.getRangeAt(0);
                if (surface.contains(range.commonAncestorContainer)) {
                    let block = range.commonAncestorContainer;
                    if (block.nodeType === Node.TEXT_NODE) block = block.parentNode;
                    while (block && block.parentNode !== surface && block !== surface) {
                        block = block.parentNode;
                    }

                    // If currently on an empty paragraph, replace it directly
                    if (block && block !== surface && block.parentNode === surface && (block.innerHTML.trim() === '' || block.innerHTML === '<br>')) {
                        block.replaceWith(insertedEl);
                        const nextP = document.createElement('p');
                        nextP.innerHTML = '<br>';
                        insertedEl.after(nextP);
                        setCaretInside(nextP);
                        syncFromSurface();
                        updateToolbarStates();
                        return;
                    }

                    range.collapse(false);
                    range.insertNode(insertedEl);
                    const nextP = document.createElement('p');
                    nextP.innerHTML = '<br>';
                    insertedEl.after(nextP);
                    setCaretInside(nextP);
                    syncFromSurface();
                    updateToolbarStates();
                    return;
                }
            }

            // Fallback: append to surface
            surface.appendChild(insertedEl);
            const nextP = document.createElement('p');
            nextP.innerHTML = '<br>';
            surface.appendChild(nextP);
            setCaretInside(nextP);
            syncFromSurface();
            updateToolbarStates();
            return;
        }

        if (type === 'ul') {
            document.execCommand('insertUnorderedList', false);
        } else if (type === 'ol') {
            document.execCommand('insertOrderedList', false);
        } else if (type === 'h2' || type === 'h3' || type === 'blockquote') {
            convertCurrentBlockTo(type);
            return;
        }
        syncFromSurface();
        updateToolbarStates();
    };

    // Update active highlight states on top toolbar buttons based on selection/caret
    const updateToolbarStates = () => {
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (!surface.contains(range.commonAncestorContainer)) return;

        // Command states: bold, italic, strikeThrough, insertUnorderedList, insertOrderedList
        root.querySelectorAll('[data-rte-cmd]').forEach((btn) => {
            const cmd = btn.dataset.rteCmd;
            if (['bold', 'italic', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList'].includes(cmd)) {
                try {
                    const active = document.queryCommandState(cmd);
                    btn.classList.toggle('active', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                } catch {}
            }
        });

        // Block states: h2, h3, p, blockquote
        let curr = range.commonAncestorContainer;
        if (curr.nodeType === Node.TEXT_NODE) curr = curr.parentNode;
        let currentBlockTag = 'p';
        while (curr && curr !== surface) {
            const tag = curr.nodeName.toLowerCase();
            if (['h2', 'h3', 'blockquote', 'p'].includes(tag)) {
                currentBlockTag = tag;
                break;
            }
            curr = curr.parentNode;
        }

        root.querySelectorAll('[data-rte-block]').forEach((btn) => {
            const block = btn.dataset.rteBlock;
            const active = block === currentBlockTag;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        // Inline code state
        const isCode = !!range.commonAncestorContainer.parentElement?.closest('code') ||
                       (range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE && !!range.commonAncestorContainer.closest('code'));
        root.querySelectorAll('[data-rte-inline="code"]').forEach((btn) => {
            btn.classList.toggle('active', isCode);
            btn.setAttribute('aria-pressed', isCode ? 'true' : 'false');
        });

        // Link state
        const isLink = !!range.commonAncestorContainer.parentElement?.closest('a') ||
                       (range.commonAncestorContainer.nodeType === Node.ELEMENT_NODE && !!range.commonAncestorContainer.closest('a'));
        root.querySelectorAll('[data-rte-link]').forEach((btn) => {
            btn.classList.toggle('active', isLink);
            btn.setAttribute('aria-pressed', isLink ? 'true' : 'false');
        });
    };

    // Floating Toolbar
    const hideFloat = () => {
        if (!floatBar) return;
        floatBar.classList.add('hidden');
        if (floatActions) floatActions.classList.remove('hidden');
        if (floatLink) {
            floatLink.classList.add('hidden');
            floatLink.classList.remove('flex');
        }
        if (linkInput) linkInput.value = '';
    };

    const showLinkFace = () => {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && surface.contains(sel.getRangeAt(0).commonAncestorContainer)) {
            savedRange = sel.getRangeAt(0).cloneRange();
        }
        if (!floatBar || !floatActions || !floatLink || !linkInput) return;

        floatBar.classList.remove('hidden');
        floatActions.classList.add('hidden');
        floatLink.classList.remove('hidden');
        floatLink.classList.add('flex');
        positionFloatAtSelection();

        const container = savedRange?.commonAncestorContainer;
        let existingLink = null;
        if (container) {
            if (container.nodeType === Node.ELEMENT_NODE) {
                existingLink = container.closest('a') || container.querySelector('a');
            } else {
                existingLink = container.parentElement?.closest('a') || container.parentElement?.querySelector('a');
            }
        }

        const unlinkBtn = root.querySelector('[data-rte-link-unlink]');
        if (existingLink) {
            linkInput.value = existingLink.getAttribute('href') || '';
            if (unlinkBtn) unlinkBtn.classList.remove('hidden');
        } else {
            linkInput.value = '';
            if (unlinkBtn) unlinkBtn.classList.add('hidden');
        }

        linkInput.focus();
        linkInput.select();
    };

    const positionFloatAtSelection = () => {
        if (!floatBar) return;
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (!surface.contains(range.commonAncestorContainer)) return;

        const rect = range.getBoundingClientRect();
        const wrap = surface.parentElement;
        const wrapRect = wrap.getBoundingClientRect();

        let rTop = rect.top;
        let rBottom = rect.bottom;
        let rLeft = rect.left;
        let rWidth = rect.width;

        if (!rWidth && !rect.height) {
            const clientRects = range.getClientRects();
            if (clientRects.length > 0) {
                rTop = clientRects[0].top;
                rBottom = clientRects[0].bottom;
                rLeft = clientRects[0].left;
                rWidth = clientRects[0].width;
            } else {
                rTop = wrapRect.top + 20;
                rBottom = wrapRect.top + 42;
                rLeft = wrapRect.left + 22;
                rWidth = 100;
            }
        }

        const barHeight = floatBar.offsetHeight || 38;
        const isLinkOpen = floatLink && !floatLink.classList.contains('hidden');
        const barWidth = floatBar.offsetWidth || (isLinkOpen ? 290 : 230);

        const relTop = rTop - wrapRect.top;
        const relBottom = rBottom - wrapRect.top;

        // If space above selection relative to wrapper is less than toolbar height + 12px,
        // flip BELOW the selection so it NEVER covers the text!
        let top;
        if (relTop >= barHeight + 12) {
            top = relTop - barHeight - 8;
        } else {
            top = relBottom + 8;
        }

        // Center horizontally on the selection, clamped within wrapper
        const selCenter = (rLeft - wrapRect.left) + (rWidth / 2);
        let left = selCenter - (barWidth / 2);
        left = Math.max(8, Math.min(wrapRect.width - barWidth - 8, left));

        floatBar.style.top = `${Math.round(top)}px`;
        floatBar.style.left = `${Math.round(left)}px`;
    };

    const applyLink = () => {
        if (!linkInput) return;
        const url = normalizeUrl(linkInput.value);
        surface.focus();
        if (savedRange) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(savedRange);
        }
        if (url) {
            if (savedRange && savedRange.collapsed) {
                const text = url.replace(/^https?:\/\//i, '');
                const a = document.createElement('a');
                a.href = url;
                a.textContent = text;
                savedRange.insertNode(a);
                savedRange.setStartAfter(a);
                savedRange.collapse(true);
            } else {
                document.execCommand('createLink', false, url);
            }
            announce('Tautan ditambahkan');
        } else {
            document.execCommand('unlink', false);
        }
        syncFromSurface();
        hideFloat();
        updateToolbarStates();
    };

    // Toolbar buttons (prevent mousedown on all buttons so selection in contentEditable is never lost!)
    root.querySelectorAll('.arc-rte-btn, .arc-rte-float-btn').forEach((btn) => {
        btn.addEventListener('mousedown', (e) => {
            e.preventDefault();
        });
    });

    root.querySelectorAll('[data-rte-cmd]').forEach((btn) => {
        btn.addEventListener('click', () => {
            surface.focus();
            document.execCommand(btn.dataset.rteCmd, false);
            syncFromSurface();
            updateToolbarStates();
        });
    });

    root.querySelectorAll('[data-rte-block]').forEach((btn) => {
        btn.addEventListener('click', () => execBlock(btn.dataset.rteBlock));
    });

    root.querySelectorAll('[data-rte-inline="code"]').forEach((btn) => {
        btn.addEventListener('click', toggleInlineCode);
    });

    root.querySelectorAll('[data-rte-insert]').forEach((btn) => {
        btn.addEventListener('click', () => insertSpecialBlock(btn.dataset.rteInsert));
    });

    root.querySelectorAll('[data-rte-link], [data-rte-open-link]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            showLinkFace();
        });
    });

    const linkApplyBtn = root.querySelector('[data-rte-link-apply]');
    const linkCancelBtn = root.querySelector('[data-rte-link-cancel]');
    const unlinkBtn = root.querySelector('[data-rte-link-unlink]');
    if (linkApplyBtn) linkApplyBtn.addEventListener('click', applyLink);
    if (linkCancelBtn) linkCancelBtn.addEventListener('click', hideFloat);
    if (unlinkBtn) {
        unlinkBtn.addEventListener('click', () => {
            surface.focus();
            if (savedRange) {
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(savedRange);
            }
            document.execCommand('unlink', false);
            // Explicit unwrap fallback to ensure <a> is always cleanly removed
            const container = savedRange?.commonAncestorContainer;
            const a = container?.nodeType === Node.ELEMENT_NODE
                ? (container.closest('a') || container.querySelector('a'))
                : (container?.parentElement?.closest('a') || container?.parentElement?.querySelector('a'));
            if (a) {
                const parent = a.parentNode;
                if (parent) {
                    while (a.firstChild) parent.insertBefore(a.firstChild, a);
                    a.remove();
                }
            }
            announce('Tautan dihapus');
            syncFromSurface();
            hideFloat();
            updateToolbarStates();
        });
    }
    if (linkInput) {
        linkInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyLink();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                hideFloat();
                surface.focus();
            }
        });
    }

    // Slash Command Menu (/)
    const closeSlash = () => {
        if (!slashMenu) return;
        slashOpen = false;
        slashMenu.classList.add('hidden');
    };

    const getVisibleSlashItems = () => slashItems.filter((item) => !item.classList.contains('hidden'));

    const highlightSlashItem = (idx) => {
        const visible = getVisibleSlashItems();
        if (!visible.length) return;
        slashActiveIdx = (idx + visible.length) % visible.length;
        visible.forEach((item, i) => {
            item.classList.toggle('active', i === slashActiveIdx);
            item.setAttribute('aria-selected', i === slashActiveIdx ? 'true' : 'false');
        });
    };

    const openSlash = (query = '') => {
        if (!slashMenu) return;
        const q = query.toLowerCase();
        slashItems.forEach((item) => {
            const hay = `${item.textContent} ${item.dataset.slashKeywords || ''}`.toLowerCase();
            item.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });

        const visible = getVisibleSlashItems();
        if (!visible.length) {
            closeSlash();
            return;
        }

        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const rect = sel.getRangeAt(0).getBoundingClientRect();
            const wrapRect = surface.parentElement.getBoundingClientRect();
            slashMenu.style.top = `${Math.max(12, rect.bottom - wrapRect.top + 6)}px`;
            slashMenu.style.left = `${Math.max(12, Math.min(wrapRect.width - 260, rect.left - wrapRect.left))}px`;
        }

        slashOpen = true;
        slashMenu.classList.remove('hidden');
        highlightSlashItem(0);
    };

    const runSlashCommand = (cmd) => {
        // Remove the trailing /query from current text node
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const node = sel.anchorNode;
            if (node && node.nodeType === Node.TEXT_NODE) {
                const offset = sel.anchorOffset;
                const before = node.textContent.slice(0, offset);
                const slashMatch = before.match(/(?:^|\s)(\/[^\s]*)$/);
                if (slashMatch) {
                    const tokenLen = slashMatch[1].length;
                    node.textContent = before.slice(0, offset - tokenLen) + node.textContent.slice(offset);
                    const r = document.createRange();
                    r.setStart(node, offset - tokenLen);
                    r.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(r);
                }
            }
        }
        closeSlash();
        insertSpecialBlock(cmd);
    };

    slashItems.forEach((item) => {
        item.addEventListener('mousedown', (e) => e.preventDefault());
        item.addEventListener('click', () => runSlashCommand(item.dataset.slashCmd));
    });

    // Keyboard Shortcuts + Markdown Block Triggers + Slash Navigation
    surface.addEventListener('keydown', (e) => {
        if (slashOpen) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightSlashItem(slashActiveIdx + 1);
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightSlashItem(slashActiveIdx - 1);
                return;
            }
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                const visible = getVisibleSlashItems();
                if (visible[slashActiveIdx]) {
                    runSlashCommand(visible[slashActiveIdx].dataset.slashCmd);
                }
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                closeSlash();
                return;
            }
        }

        const mod = e.metaKey || e.ctrlKey;
        if (mod && e.key.toLowerCase() === 'u') {
            // Block underline per Arc RichTextEditor spec
            e.preventDefault();
            return;
        }
        if (mod && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            showLinkFace();
            return;
        }
        if (mod && e.key.toLowerCase() === 'e') {
            e.preventDefault();
            toggleInlineCode();
            return;
        }
        if (mod && e.shiftKey && e.key.toLowerCase() === 'x') {
            e.preventDefault();
            document.execCommand('strikeThrough', false);
            syncFromSurface();
            return;
        }

        // Markdown block triggers on Space
        if (e.key === ' ') {
            const sel = window.getSelection();
            if (sel && sel.isCollapsed && sel.anchorNode && sel.anchorNode.nodeType === Node.TEXT_NODE) {
                const text = sel.anchorNode.textContent.slice(0, sel.anchorOffset);
                const shortcuts = {
                    '##': 'h2',
                    '###': 'h3',
                    '-': 'ul',
                    '*': 'ul',
                    '1.': 'ol',
                    '>': 'blockquote',
                    '---': 'hr',
                    '```': 'pre',
                };
                if (Object.prototype.hasOwnProperty.call(shortcuts, text)) {
                    e.preventDefault();
                    sel.anchorNode.textContent = sel.anchorNode.textContent.slice(sel.anchorOffset);
                    insertSpecialBlock(shortcuts[text]);
                    return;
                }
            }
        }
    });

    surface.addEventListener('input', () => {
        syncFromSurface();

        // Check if user is typing a /slash command
        const sel = window.getSelection();
        if (sel && sel.isCollapsed && sel.anchorNode && sel.anchorNode.nodeType === Node.TEXT_NODE) {
            const before = sel.anchorNode.textContent.slice(0, sel.anchorOffset);
            const match = before.match(/(?:^|\s)\/([^\s]*)$/);
            if (match) {
                openSlash(match[1]);
                return;
            }
        }
        if (slashOpen) closeSlash();
    });

    // Show floating toolbar on non-empty text selection & sync toolbar button active states
    let selRaf = 0;
    document.addEventListener('selectionchange', () => {
        if (selRaf) cancelAnimationFrame(selRaf);
        selRaf = requestAnimationFrame(() => {
            updateToolbarStates();

            const sel = window.getSelection();
            if (!sel || sel.isCollapsed || sel.rangeCount === 0) {
                if (floatLink && floatLink.classList.contains('hidden')) {
                    hideFloat();
                }
                return;
            }
            const range = sel.getRangeAt(0);
            if (!surface.contains(range.commonAncestorContainer) || !range.toString().trim()) {
                if (floatLink && floatLink.classList.contains('hidden')) {
                    hideFloat();
                }
                return;
            }
            // If the link face is open, don't revert to floatActions while typing link
            if (floatLink && !floatLink.classList.contains('hidden')) {
                return;
            }
            positionFloatAtSelection();
            if (floatBar) {
                floatBar.classList.remove('hidden');
                if (floatActions) floatActions.classList.remove('hidden');
                if (floatLink) {
                    floatLink.classList.add('hidden');
                    floatLink.classList.remove('flex');
                }
            }
        });
    });

    // Sync HTML textarea directly on input
    source.addEventListener('input', () => {
        updateStats();
    });

    // Ensure final sync right before submitting form
    const form = root.closest('form');
    if (form) {
        form.addEventListener('submit', () => {
            const visualActive = !root.querySelector('[data-rte-panel="visual"]')?.classList.contains('hidden');
            if (visualActive) {
                syncFromSurface();
            }
        });
    }

    updateStats();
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

    submitBtn.addEventListener('click', async () => {
        const name = nameInput.value.trim();
        if (!name) {
            if (errorEl) {
                errorEl.textContent = 'Masukkan nama kategori terlebih dahulu.';
                errorEl.classList.remove('hidden');
            }
            nameInput.focus();
            return;
        }

        if (errorEl) errorEl.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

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
                const msg = data?.errors?.name?.[0] || data?.message || 'Gagal menambah kategori.';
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
                errorEl.textContent = err.message || 'Gagal menambah kategori.';
                errorEl.classList.remove('hidden');
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Tambah';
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
            excerptCounter.textContent = `${excerptInput.value.trim().length} karakter`;
        }
        const effectiveTitle = (seoTitleInput?.value.trim() || titleInput?.value.trim() || 'Judul panduan di hasil pencarian Google');
        const effectiveDesc = (seoDescInput?.value.trim() || excerptInput?.value.trim() || 'Deskripsi meta singkat yang membantu pengunjung memahami isi panduan Anda.');

        if (previewTitle) previewTitle.textContent = effectiveTitle;
        if (previewDesc) previewDesc.textContent = effectiveDesc;
        if (seoTitleCount) seoTitleCount.textContent = `${(seoTitleInput?.value.trim() || '').length} / 60`;
        if (seoDescCount) seoDescCount.textContent = `${(seoDescInput?.value.trim() || '').length} / 160`;
    };

    [titleInput, excerptInput, seoTitleInput, seoDescInput].forEach((el) => {
        if (el) el.addEventListener('input', syncSeo);
    });
    syncSeo();

    // Unsaved changes guard
    if (form) {
        let dirty = false;
        form.addEventListener('input', () => {
            dirty = true;
        });
        form.addEventListener('submit', () => {
            dirty = false;
        });
        window.addEventListener('beforeunload', (e) => {
            if (dirty) {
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
