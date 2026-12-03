/**
 * MultiBasa Arc Rich Text Editor engine (uiarc.dev rich-text-editor pattern).
 *
 * Why this exists: raw document.execCommand() on a bare contentEditable produced
 * broken markup (bare text + <div> lines, block elements nested inside <b>/<p>,
 * lists wrapped in <h2>, <strike> that the server sanitizer strips, junk inline
 * styles) and its native undo stack ignored every toolbar block operation.
 *
 * This engine keeps a strict block model at the top level of the surface
 * (p, h2, h3, h4, blockquote, ul/ol, pre, hr, div.arc-blog-reader-callout),
 * implements block/list/inline-code/insert operations directly on the DOM,
 * and owns a snapshot-based history so Undo/Redo (toolbar, Cmd/Ctrl+Z,
 * Cmd/Ctrl+Shift+Z, Ctrl+Y) reverts every kind of change.
 */

const t = (key, fallback, vars = null) => {
    let text = (typeof window !== 'undefined' && window.__mlbsI18n && window.__mlbsI18n[key]) || fallback;
    if (vars) {
        Object.entries(vars).forEach(([k, v]) => {
            text = text.replace(new RegExp(`:${k}`, 'g'), String(v));
        });
    }
    return text;
};
const escAttr = (val) => String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
const ZWSP = '\u200B';
const TEXT_BLOCKS = ['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE'];
const BLOCK_RE = /^(P|H[1-6]|LI|UL|OL|PRE|BLOCKQUOTE|DIV|HR|TABLE|THEAD|TBODY|TR|TD|TH|FIGURE|FIGCAPTION|DETAILS|SUMMARY)$/;
const MARKER_ATTR = 'data-rte-marker';

function normalizeUrl(input) {
    const val = (input || '').trim();
    if (!val) return '';
    if (/^(https?:|mailto:|tel:|\/|#)/i.test(val)) return val;
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) return `mailto:${val}`;
    return `https://${val}`;
}

const isBlockEl = (n) => !!n && n.nodeType === Node.ELEMENT_NODE && BLOCK_RE.test(n.nodeName);
const isCallout = (n) => !!n && n.nodeType === Node.ELEMENT_NODE && n.classList.contains('arc-blog-reader-callout');
const isSpecialBlock = (n) => !!n && n.nodeType === Node.ELEMENT_NODE && (
    isCallout(n) ||
    n.classList.contains('arc-alert') ||
    n.classList.contains('arc-table-wrapper') ||
    n.classList.contains('arc-image-block') ||
    n.classList.contains('arc-gallery-block') ||
    n.classList.contains('arc-embed-block') ||
    n.classList.contains('arc-accordion-block') ||
    n.classList.contains('arc-btn-group') ||
    n.classList.contains('arc-columns-block') ||
    n.classList.contains('arc-quote-block') ||
    n.classList.contains('arc-checklist-block') ||
    n.classList.contains('arc-spacer-block')
);
const cleanText = (s) => (s || '').replace(/\u200B/g, '');
const hasVisibleContent = (el) => cleanText(el.textContent).trim() !== '' || !!el.querySelector('img, hr, iframe, video, table');

function ensureCaretPlaceholder(el) {
    if (!hasVisibleContent(el) && !el.querySelector('br')) {
        el.appendChild(document.createElement('br'));
    }
}

function renameElement(el, tag) {
    if (el.nodeName === tag.toUpperCase()) return el;
    const next = document.createElement(tag);
    while (el.firstChild) next.appendChild(el.firstChild);
    el.replaceWith(next);
    return next;
}

function unwrapElement(el) {
    const parent = el.parentNode;
    if (!parent) return;
    while (el.firstChild) parent.insertBefore(el.firstChild, el);
    el.remove();
}

export function initArcRichTextEditor() {
    const root = document.querySelector('[data-arc-rte]');
    if (!root) return;

    const surface = root.querySelector('[data-rte-surface]');
    const source = root.querySelector('[data-rte-source]');
    if (!surface || !source) return;

    const preview = root.querySelector('[data-rte-preview]');
    const statsEl = root.querySelector('[data-rte-stats]');
    const liveEl = root.querySelector('[data-rte-live]');
    const floatBar = root.querySelector('[data-rte-float]');
    const linkInput = root.querySelector('[data-rte-link-input]');
    const unlinkBtn = root.querySelector('[data-rte-link-unlink]');
    const slashMenu = root.querySelector('[data-rte-slash]');
    const slashItems = Array.from(root.querySelectorAll('[data-slash-cmd]'));
    const tabBtns = Array.from(root.querySelectorAll('[data-rte-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-rte-panel]'));
    const readTimeInput = document.querySelector('[data-readtime-input]');
    const readTimeAutoBtn = document.querySelector('[data-readtime-auto]');
    const editorRoot = document.querySelector('[data-arc-guide-editor]');

    let readTimeManual = editorRoot?.dataset.isEdit === 'true';
    let savedRange = null;
    let slashOpen = false;
    let slashActiveIdx = 0;
    let currentMode = 'visual';

    // Enter creates <p> (not <div>) and inline formatting uses tags, not style spans.
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch { /* unsupported */ }
    try { document.execCommand('styleWithCSS', false, false); } catch { /* unsupported */ }

    const announce = (msg) => { if (liveEl) liveEl.textContent = msg; };

    /* ------------------------------------------------------------------ */
    /* Selection helpers                                                   */
    /* ------------------------------------------------------------------ */

    const currentRange = () => {
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return null;
        const range = sel.getRangeAt(0);
        return surface.contains(range.commonAncestorContainer) ? range : null;
    };

    const setRange = (range) => {
        const sel = window.getSelection();
        if (!sel) return;
        sel.removeAllRanges();
        sel.addRange(range);
    };

    const placeCaret = (node, offset) => {
        const r = document.createRange();
        r.setStart(node, offset);
        r.collapse(true);
        setRange(r);
    };

    const placeCaretAtEnd = (el) => {
        const r = document.createRange();
        r.selectNodeContents(el);
        r.collapse(false);
        // Keep caret before a trailing placeholder <br>
        const last = el.lastChild;
        if (last && last.nodeName === 'BR') r.setStartBefore(last);
        r.collapse(true);
        setRange(r);
    };

    const placeCaretAtStart = (el) => {
        const r = document.createRange();
        r.selectNodeContents(el);
        r.collapse(true);
        setRange(r);
    };

    // Make sure there is a caret inside the surface (toolbar clicked before focusing).
    const ensureRange = () => {
        let range = currentRange();
        if (range) return range;
        surface.focus();
        let last = surface.lastElementChild;
        if (!last || !TEXT_BLOCKS.includes(last.nodeName)) {
            last = document.createElement('p');
            last.appendChild(document.createElement('br'));
            surface.appendChild(last);
        }
        placeCaretAtEnd(last);
        return currentRange();
    };

    // Serialize the caret as a character index (block boundaries count as 1) so it
    // survives innerHTML snapshots for Undo/Redo.
    const caretToIndex = (container, offset) => {
        let count = 0;
        let found = null;
        const walk = (node, isTop) => {
            if (found !== null) return;
            if (node.nodeType === Node.TEXT_NODE) {
                if (node === container) { found = count + offset; return; }
                count += node.textContent.length;
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (!isTop && node !== surface && isBlockEl(node) && count > 0) count += 1;
            if (node.nodeName === 'BR') {
                if (node === container) { found = count; return; }
                count += 1;
                return;
            }
            const kids = node.childNodes;
            let prevBlock = true;
            for (let i = 0; i < kids.length; i++) {
                if (node === container && i === offset) { found = count; return; }
                if (node === surface) {
                    const startsLine = isBlockEl(kids[i]) || prevBlock;
                    if (startsLine && count > 0) count += 1;
                    prevBlock = isBlockEl(kids[i]);
                    walk(kids[i], true);
                } else {
                    walk(kids[i], false);
                }
                if (found !== null) return;
            }
            if (node === container) found = count;
        };
        walk(surface, false);
        return found ?? count;
    };

    const indexToCaret = (target) => {
        let count = 0;
        let result = null;
        const walk = (node, isTop) => {
            if (result) return;
            if (node.nodeType === Node.TEXT_NODE) {
                const len = node.textContent.length;
                if (target <= count + len) { result = [node, target - count]; return; }
                count += len;
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (!isTop && node !== surface && isBlockEl(node) && count > 0) count += 1;
            if (node.nodeName === 'BR') {
                if (count >= target) { result = [node.parentNode, Array.prototype.indexOf.call(node.parentNode.childNodes, node)]; return; }
                count += 1;
                return;
            }
            if (isBlockEl(node) && count === target && !node.textContent.length) { result = [node, 0]; return; }
            const kids = node.childNodes;
            let prevBlock = true;
            for (let i = 0; i < kids.length; i++) {
                if (node === surface) {
                    const startsLine = isBlockEl(kids[i]) || prevBlock;
                    if (startsLine && count > 0) count += 1;
                    prevBlock = isBlockEl(kids[i]);
                    if (count === target && kids[i].nodeType === Node.ELEMENT_NODE && !kids[i].textContent.length && kids[i].nodeName !== 'HR') {
                        result = [kids[i], 0];
                        return;
                    }
                    walk(kids[i], true);
                } else {
                    walk(kids[i], false);
                }
                if (result) return;
            }
        };
        walk(surface, false);
        return result;
    };

    const saveSel = () => {
        const range = currentRange();
        if (!range) return null;
        return {
            s: caretToIndex(range.startContainer, range.startOffset),
            e: caretToIndex(range.endContainer, range.endOffset),
        };
    };

    const restoreSel = (saved) => {
        if (!saved) return false;
        const a = indexToCaret(saved.s);
        const b = indexToCaret(saved.e);
        if (!a) return false;
        try {
            const r = document.createRange();
            r.setStart(a[0], a[1]);
            if (b) r.setEnd(b[0], b[1]); else r.collapse(true);
            setRange(r);
            return true;
        } catch {
            return false;
        }
    };

    // Invisible markers keep the exact selection through DOM restructuring.
    const insertMarkers = (range) => {
        const mk = (k) => {
            const s = document.createElement('span');
            s.setAttribute(MARKER_ATTR, k);
            return s;
        };
        const end = mk('e');
        const start = mk('s');
        const rEnd = range.cloneRange();
        rEnd.collapse(false);
        rEnd.insertNode(end);
        const rStart = range.cloneRange();
        rStart.collapse(true);
        rStart.insertNode(start);
    };

    const restoreMarkers = () => {
        const s = surface.querySelector(`[${MARKER_ATTR}="s"]`);
        const e = surface.querySelector(`[${MARKER_ATTR}="e"]`);
        if (!s) {
            if (e) e.remove();
            return false;
        }
        const r = document.createRange();
        r.setStartBefore(s);
        if (e) r.setEndBefore(e); else r.collapse(true);
        const parents = new Set([s.parentNode, e?.parentNode].filter(Boolean));
        s.remove();
        if (e) e.remove();
        setRange(r);
        parents.forEach((p) => p.normalize());
        return true;
    };

    /* ------------------------------------------------------------------ */
    /* Block model                                                         */
    /* ------------------------------------------------------------------ */

    const topBlockOf = (node) => {
        let el = node;
        if (!el || el === surface) return null;
        while (el && el.parentNode !== surface) el = el.parentNode;
        return el && el.parentNode === surface ? el : null;
    };

    const lineBlockOf = (node) => {
        let el = node && node.nodeType === Node.ELEMENT_NODE ? node : node?.parentNode;
        while (el && el !== surface) {
            if (el.nodeName === 'LI' || el.nodeName === 'PRE' || isCallout(el) || TEXT_BLOCKS.includes(el.nodeName)) return el;
            if (el.parentNode === surface) return el;
            el = el.parentNode;
        }
        return null;
    };

    const lineBlockAt = (container, offset) => {
        if (container === surface) {
            const kids = surface.childNodes;
            const child = kids[Math.min(offset, kids.length - 1)];
            return child ? lineBlockOf(child) || child : null;
        }
        return lineBlockOf(container);
    };

    const selectedLineBlocks = (range) => {
        const start = lineBlockAt(range.startContainer, range.startOffset);
        const end = lineBlockAt(range.endContainer, range.endOffset);
        if (!start) return [];
        if (!end || start === end) return [start];
        const all = Array.from(surface.querySelectorAll('li, p, h2, h3, h4, blockquote, pre, div, hr'))
            .filter((el) => lineBlockOf(el) === el);
        const i = all.indexOf(start);
        const j = all.indexOf(end);
        return i >= 0 && j >= i ? all.slice(i, j + 1) : [start];
    };

    // Structural cleanup. Keeps the caret through character indexes.
    const normalizeStructure = ({ keepSelection = true } = {}) => {
        const saved = keepSelection ? saveSel() : null;
        let changed = false;

        // 1) Stray inline/text at the top level -> <p>; plain <div> lines -> <p>
        let guard = 0;
        let dirty = true;
        while (dirty && guard++ < 5) {
            dirty = false;
            let run = [];
            const flush = (before) => {
                if (!run.length) return;
                const onlyWhitespace = run.every((n) => n.nodeType === Node.TEXT_NODE && /^\s*$/.test(n.textContent) && /\n|^$/.test(n.textContent));
                if (onlyWhitespace) {
                    run.forEach((n) => n.remove());
                } else {
                    const p = document.createElement('p');
                    surface.insertBefore(p, before);
                    run.forEach((n) => p.appendChild(n));
                }
                run = [];
                changed = true;
            };
            Array.from(surface.childNodes).forEach((child) => {
                if (child.nodeType === Node.COMMENT_NODE) { child.remove(); changed = true; return; }
                if (!isBlockEl(child)) { run.push(child); return; }
                flush(child);
                if (child.nodeName === 'DIV' && !isCallout(child) && !isSpecialBlock(child)) {
                    if (Array.from(child.childNodes).some(isBlockEl)) {
                        unwrapElement(child);
                        dirty = true;
                    } else {
                        renameElement(child, 'p');
                    }
                    changed = true;
                } else if (child.nodeName === 'H1' || child.nodeName === 'H5' || child.nodeName === 'H6') {
                    renameElement(child, child.nodeName === 'H1' ? 'h2' : 'h4');
                    changed = true;
                }
            });
            flush(null);
        }

        // 2) Inline hygiene: <strike> -> <s> (sanitizer allowlist), drop style spans/attrs, <font>
        surface.querySelectorAll('strike').forEach((el) => { renameElement(el, 's'); changed = true; });
        surface.querySelectorAll('font').forEach((el) => { unwrapElement(el); changed = true; });
        surface.querySelectorAll('[style]').forEach((el) => { el.removeAttribute('style'); changed = true; });
        surface.querySelectorAll(`span:not([${MARKER_ATTR}])`).forEach((el) => {
            if (!el.attributes.length) { unwrapElement(el); changed = true; }
        });

        // 3) Lists: remove empty lists, give empty items a caret placeholder
        surface.querySelectorAll('ul, ol').forEach((list) => {
            if (!list.querySelector('li')) { list.remove(); changed = true; }
        });
        surface.querySelectorAll('li, p, h2, h3, h4, blockquote').forEach((el) => {
            if (!el.childNodes.length) { el.appendChild(document.createElement('br')); changed = true; }
        });

        // 4) Always keep a writable paragraph after a trailing pre/hr/callout/table/figure/details/special and never be empty
        const last = surface.lastElementChild;
        if (!last || ['PRE', 'HR', 'TABLE', 'FIGURE', 'DETAILS'].includes(last.nodeName) || isCallout(last) || isSpecialBlock(last)) {
            const p = document.createElement('p');
            p.appendChild(document.createElement('br'));
            surface.appendChild(p);
            changed = true;
        }

        if (changed && saved) restoreSel(saved);
        return changed;
    };

    /* ------------------------------------------------------------------ */
    /* Sync, stats, history                                                */
    /* ------------------------------------------------------------------ */

    const serialize = () => {
        const clone = surface.cloneNode(true);
        clone.querySelectorAll(`[${MARKER_ATTR}], .arc-rte-image-bar, .arc-rte-table-bar`).forEach((m) => m.remove());
        clone.querySelectorAll('.arc-image-block.is-active').forEach((f) => f.classList.remove('is-active'));
        let html = clone.innerHTML.replace(/\u200B/g, '').trim();
        // Drop trailing caret placeholders and an empty final paragraph
        html = html.replace(/(<p><br><\/p>)+$/i, '').trim();
        return html === '' || html === '<br>' ? '<p></p>' : html;
    };

    const computeReadStats = () => {
        const text = cleanText(surface.innerText || surface.textContent || '').trim();
        const words = text ? text.split(/\s+/).filter(Boolean).length : 0;
        return { words, mins: Math.max(1, Math.ceil(words / 200)) };
    };

    const updateStats = () => {
        const { words, mins } = computeReadStats();
        if (statsEl) statsEl.textContent = t('rteStatsTpl', ':words kata · Estimasi baca :mins menit', { words, mins });
        if (readTimeInput && !readTimeManual) readTimeInput.value = String(mins);
        const empty = words === 0 && !surface.querySelector('img, hr, pre, li, blockquote, .arc-blog-reader-callout') && surface.children.length <= 1;
        surface.dataset.empty = empty ? 'true' : 'false';
    };

    const syncFromSurface = () => {
        source.value = serialize();
        updateStats();
    };

    // Lets the form's unsaved-changes guard notice toolbar-only edits
    const markDirty = () => source.dispatchEvent(new Event('input', { bubbles: true }));

    const loadIntoSurface = (html) => {
        surface.innerHTML = (html || '').trim() || '<p><br></p>';
        normalizeStructure({ keepSelection: false });
    };

    const history = { undo: [], redo: [], typingAt: 0, typingKind: '' };
    const snapshot = () => ({ html: surface.innerHTML, sel: saveSel() });

    const recordHistory = () => {
        const snap = snapshot();
        const top = history.undo[history.undo.length - 1];
        if (top && top.html === snap.html) {
            top.sel = snap.sel;
        } else {
            history.undo.push(snap);
            if (history.undo.length > 300) history.undo.shift();
        }
        history.redo.length = 0;
    };

    const applySnapshot = (snap) => {
        surface.innerHTML = snap.html;
        surface.focus();
        if (!restoreSel(snap.sel)) {
            const last = surface.lastElementChild;
            if (last) placeCaretAtEnd(last);
        }
        syncFromSurface();
        markDirty();
        updateToolbarStates();
    };

    const undo = () => {
        const current = snapshot();
        while (history.undo.length && history.undo[history.undo.length - 1].html === current.html) history.undo.pop();
        const prev = history.undo.pop();
        if (!prev) { announce(t('rteUndoEmpty', 'Tidak ada perubahan untuk diurungkan')); return; }
        history.redo.push(current);
        applySnapshot(prev);
        announce(t('rteUndoDone', 'Perubahan diurungkan'));
    };

    const redo = () => {
        const next = history.redo.pop();
        if (!next) { announce(t('rteRedoEmpty', 'Tidak ada perubahan untuk diulangi')); return; }
        history.undo.push(snapshot());
        applySnapshot(next);
        announce(t('rteRedoDone', 'Perubahan diulangi'));
    };

    // Run a structural change as one undoable step.
    const mutate = (fn, { useMarkers = false } = {}) => {
        surface.focus();
        const range = ensureRange();
        if (!range) return;
        recordHistory();
        if (useMarkers) insertMarkers(range);
        fn(range);
        normalizeStructure({ keepSelection: !useMarkers });
        if (useMarkers) restoreMarkers();
        syncFromSurface();
        markDirty();
        updateToolbarStates();
    };

    /* ------------------------------------------------------------------ */
    /* Operations                                                          */
    /* ------------------------------------------------------------------ */

    const liftListItem = (li, tag) => {
        const list = li.parentNode;
        const el = document.createElement(tag);
        const nested = [];
        while (li.firstChild) {
            const c = li.firstChild;
            if (c.nodeName === 'UL' || c.nodeName === 'OL') { nested.push(c); li.removeChild(c); continue; }
            el.appendChild(c);
        }
        ensureCaretPlaceholder(el);
        const after = [];
        let s = li.nextSibling;
        while (s) { after.push(s); s = s.nextSibling; }
        li.remove();
        list.parentNode.insertBefore(el, list.nextSibling);
        let anchor = el;
        nested.forEach((n) => { anchor.after(n); anchor = n; });
        if (after.length) {
            const rest = document.createElement(list.nodeName);
            after.forEach((n) => rest.appendChild(n));
            anchor.after(rest);
        }
        if (!list.querySelector('li')) list.remove();
        return el;
    };

    const convertBlock = (block, tag) => {
        const TAG = tag.toUpperCase();
        if (block.nodeName === 'LI') return liftListItem(block, tag);
        if (block.nodeName === 'HR' || block.nodeName === 'TABLE' || block.nodeName === 'FIGURE' || block.nodeName === 'DETAILS' || isSpecialBlock(block)) return null;
        if (block.nodeName === 'PRE') {
            const el = document.createElement(tag);
            const text = cleanText(block.textContent).replace(/\n+$/, '');
            const lines = text.split('\n');
            lines.forEach((line, i) => {
                if (i) el.appendChild(document.createElement('br'));
                if (line) el.appendChild(document.createTextNode(line));
            });
            ensureCaretPlaceholder(el);
            block.replaceWith(el);
            return el;
        }
        if (isCallout(block)) {
            const el = document.createElement(tag);
            const inner = block.firstElementChild && block.firstElementChild.nodeName === 'DIV' ? block.firstElementChild : block;
            while (inner.firstChild) el.appendChild(inner.firstChild);
            ensureCaretPlaceholder(el);
            block.replaceWith(el);
            return el;
        }
        if (block.nodeName === 'BLOCKQUOTE' && Array.from(block.children).some(isBlockEl)) {
            let lastEl = null;
            Array.from(block.childNodes).forEach((c) => {
                if (isBlockEl(c) && TEXT_BLOCKS.includes(c.nodeName)) {
                    lastEl = renameElement(c, TAG === 'BLOCKQUOTE' ? 'p' : tag);
                }
            });
            if (TAG !== 'BLOCKQUOTE') unwrapElement(block);
            return lastEl;
        }
        if (block.nodeName === TAG) return block;
        const el = renameElement(block, tag);
        ensureCaretPlaceholder(el);
        return el;
    };

    const setBlockType = (tag) => {
        mutate((range) => {
            const blocks = selectedLineBlocks(range);
            if (!blocks.length) return;
            const TAG = tag.toUpperCase();
            const allSame = blocks.every((b) => b.nodeName === TAG);
            // Clicking H2/H3/Kutipan again on the same block toggles back to a paragraph
            const target = allSame && TAG !== 'P' ? 'p' : tag;
            blocks.forEach((b) => convertBlock(b, target));
            announce(t('rteBlockChangedTpl', 'Format blok diubah ke :tag', { tag: target.toUpperCase() }));
        }, { useMarkers: true });
    };

    const mergeAdjacentLists = (list) => {
        let current = list;
        const prev = current.previousElementSibling;
        if (prev && prev.nodeName === current.nodeName) {
            while (current.firstChild) prev.appendChild(current.firstChild);
            current.remove();
            current = prev;
        }
        const next = current.nextElementSibling;
        if (next && next.nodeName === current.nodeName) {
            while (next.firstChild) current.appendChild(next.firstChild);
            next.remove();
        }
        return current;
    };

    const toggleList = (type) => {
        const T = type.toUpperCase();
        mutate((range) => {
            const blocks = selectedLineBlocks(range);
            if (!blocks.length) return;
            const items = blocks.filter((b) => b.nodeName === 'LI');

            if (items.length === blocks.length && items.every((li) => li.parentNode.nodeName === T)) {
                blocks.forEach((li) => liftListItem(li, 'p'));
                announce(t('rteListRemoved', 'Daftar dihapus'));
                return;
            }
            if (items.length === blocks.length) {
                new Set(items.map((li) => li.parentNode)).forEach((l) => mergeAdjacentLists(renameElement(l, type)));
                announce(T === 'UL' ? t('rteListToUl', 'Diubah ke daftar poin') : t('rteListToOl', 'Diubah ke daftar bernomor'));
                return;
            }

            let list = null;
            blocks.forEach((b) => {
                if (b.nodeName === 'LI' || b.nodeName === 'HR' || b.nodeName === 'TABLE') return;
                const li = document.createElement('li');
                if (b.nodeName === 'PRE') {
                    li.appendChild(document.createTextNode(cleanText(b.textContent).trim()));
                } else {
                    const inner = isCallout(b) && b.firstElementChild ? b.firstElementChild : b;
                    while (inner.firstChild) li.appendChild(inner.firstChild);
                }
                ensureCaretPlaceholder(li);
                if (!list || list.nextSibling !== b) {
                    list = document.createElement(type);
                    b.parentNode.insertBefore(list, b);
                }
                list.appendChild(li);
                b.remove();
            });
            if (list) mergeAdjacentLists(list);
            announce(T === 'UL' ? t('rteListUlCreated', 'Daftar poin dibuat') : t('rteListOlCreated', 'Daftar bernomor dibuat'));
        }, { useMarkers: true });
    };

    const closestInSurface = (node, selector) => {
        const el = node && (node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement);
        const found = el ? el.closest(selector) : null;
        return found && surface.contains(found) ? found : null;
    };

    const toggleInlineCode = () => {
        mutate((range) => {
            const existing = closestInSurface(range.startContainer, 'code');
            if (existing && !existing.closest('pre')) {
                const r = document.createRange();
                const first = existing.firstChild;
                const last = existing.lastChild;
                unwrapElement(existing);
                if (first && last) {
                    r.setStartBefore(first);
                    r.setEndAfter(last);
                    setRange(r);
                }
                announce(t('rteInlineCodeRemoved', 'Kode sebaris dihapus'));
                return;
            }
            if (closestInSurface(range.startContainer, 'pre')) return;

            if (range.collapsed) {
                const code = document.createElement('code');
                code.textContent = ZWSP;
                range.insertNode(code);
                placeCaret(code.firstChild, 1);
                announce(t('rteInlineCodeHint', 'Ketik kode sebaris, tekan panah kanan untuk keluar'));
                return;
            }

            // Keep inline code inside a single line
            const startBlock = lineBlockOf(range.startContainer);
            const endBlock = lineBlockOf(range.endContainer);
            if (startBlock && endBlock && startBlock !== endBlock) {
                range.setEnd(startBlock, startBlock.childNodes.length);
            }
            const text = range.toString();
            if (!text) return;
            range.deleteContents();
            const code = document.createElement('code');
            code.textContent = text;
            range.insertNode(code);
            const r = document.createRange();
            r.selectNodeContents(code);
            setRange(r);
            announce(t('rteInlineCodeApplied', 'Kode sebaris diterapkan'));
        });
    };

    const execInline = (cmd) => {
        mutate(() => {
            document.execCommand(cmd, false);
        });
    };

    const insertSpecialBlock = (type) => {
        if (type === 'accordion') { insertAccordionBlock(); return; }
        if (type === 'columns-2') { insertColumnsBlock(2); return; }
        if (type === 'checklist') { insertChecklistBlock(); return; }
        if (type === 'quote') { insertQuoteBlock(); return; }
        if (type === 'spacer') { insertSpacerBlock(32); return; }

        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            let el;
            if (type === 'pre') {
                el = document.createElement('pre');
                const code = document.createElement('code');
                code.textContent = ZWSP;
                el.appendChild(code);
            } else if (type === 'callout') {
                el = document.createElement('div');
                el.className = 'arc-blog-reader-callout';
                el.innerHTML = t('rteCalloutHtml', '<div><strong>Kiat penting:</strong> Tulis catatan penting untuk pembaca di sini.</div>');
            } else {
                el = document.createElement('hr');
            }

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(el);
            } else if (top) {
                top.after(el);
            } else {
                surface.appendChild(el);
            }

            let next = el.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                if (type === 'hr' || !next || !TEXT_BLOCKS.includes(next.nodeName)) {
                    const p = document.createElement('p');
                    p.appendChild(document.createElement('br'));
                    el.after(p);
                    next = p;
                }
            }

            if (type === 'pre') {
                placeCaret(el.querySelector('code').firstChild, 1);
                announce(t('rteCodeInserted', 'Blok kode disisipkan'));
            } else if (type === 'callout') {
                const inner = el.querySelector('div');
                const textNode = inner.lastChild;
                const r = document.createRange();
                r.setStart(textNode, 1);
                r.setEnd(textNode, textNode.textContent.length);
                setRange(r);
                announce(t('rteCalloutInserted', 'Kotak kiat penting disisipkan, ketik untuk mengganti teks contoh'));
            } else {
                placeCaretAtStart(next);
                announce(t('rteHrInserted', 'Garis pemisah disisipkan'));
            }
        });
    };

    const insertImageBlock = (url, caption = '', align = 'center') => {
        if (!url) return;
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const figure = document.createElement('figure');
            figure.className = 'arc-image-block';
            figure.setAttribute('data-align', align);

            const img = document.createElement('img');
            img.src = url;
            img.alt = caption || t('rteImageAltDefault', 'Gambar panduan');
            img.loading = 'lazy';
            img.contentEditable = 'false';

            const figcaption = document.createElement('figcaption');
            figcaption.className = 'arc-image-caption';
            figcaption.contentEditable = 'true';
            if (caption) {
                figcaption.textContent = caption;
            } else {
                figcaption.appendChild(document.createElement('br'));
            }

            figure.appendChild(img);
            figure.appendChild(figcaption);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(figure);
            } else if (top) {
                top.after(figure);
            } else {
                surface.appendChild(figure);
            }

            let next = figure.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                figure.after(p);
            }

            placeCaretAtStart(figcaption);
            announce(t('rteImageInserted', 'Blok gambar disisipkan'));
        });
    };

    const insertTableBlock = (rows = 3, cols = 3, hasHeader = true) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const wrapper = document.createElement('div');
            wrapper.className = 'arc-table-wrapper';

            const table = document.createElement('table');
            table.className = 'arc-table';

            if (hasHeader) {
                const thead = document.createElement('thead');
                const htr = document.createElement('tr');
                for (let c = 0; c < cols; c++) {
                    const th = document.createElement('th');
                    th.scope = 'col';
                    th.textContent = t('rteColTpl', 'Kolom :num', { num: c + 1 });
                    htr.appendChild(th);
                }
                thead.appendChild(htr);
                table.appendChild(thead);
            }

            const tbody = document.createElement('tbody');
            for (let r = 0; r < rows; r++) {
                const tr = document.createElement('tr');
                for (let c = 0; c < cols; c++) {
                    const td = document.createElement('td');
                    td.textContent = t('rteCellTpl', 'Data :row-:col', { row: r + 1, col: c + 1 });
                    tr.appendChild(td);
                }
                tbody.appendChild(tr);
            }
            table.appendChild(tbody);
            wrapper.appendChild(table);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(wrapper);
            } else if (top) {
                top.after(wrapper);
            } else {
                surface.appendChild(wrapper);
            }

            let next = wrapper.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                wrapper.after(p);
            }

            const firstCell = table.querySelector('th, td');
            if (firstCell) placeCaretAtStart(firstCell);
            announce(t('rteTableInserted', 'Tabel disisipkan'));
        });
    };

    const parseVideoEmbed = (rawUrl) => {
        const val = (rawUrl || '').trim();
        const ytMatch = val.match(/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
        if (ytMatch) {
            return { type: 'youtube', embedUrl: `https://www.youtube.com/embed/${ytMatch[1]}` };
        }
        const vmMatch = val.match(/(?:vimeo\.com\/|player\.vimeo\.com\/video\/)([0-9]+)/i);
        if (vmMatch) {
            return { type: 'vimeo', embedUrl: `https://player.vimeo.com/video/${vmMatch[1]}` };
        }
        return null;
    };

    const insertVideoBlock = (rawUrl, caption = '') => {
        const parsed = parseVideoEmbed(rawUrl);
        if (!parsed) {
            alert(t('rteVideoInvalid', 'Masukkan URL YouTube atau Vimeo yang valid (contoh: https://www.youtube.com/watch?v=dQw4w9WgXcQ)'));
            return;
        }
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const figure = document.createElement('figure');
            figure.className = 'arc-embed-block';
            figure.setAttribute('data-embed-type', parsed.type);

            const responsive = document.createElement('div');
            responsive.className = 'arc-embed-responsive';

            const iframe = document.createElement('iframe');
            iframe.src = parsed.embedUrl;
            iframe.title = caption || t('rteVideoTitleDefault', 'Sematan Video');
            iframe.setAttribute('allowfullscreen', 'allowfullscreen');
            iframe.setAttribute('loading', 'lazy');
            iframe.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');

            responsive.appendChild(iframe);
            figure.appendChild(responsive);

            if (caption) {
                const figcaption = document.createElement('figcaption');
                figcaption.textContent = caption;
                figure.appendChild(figcaption);
            }

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(figure);
            } else if (top) {
                top.after(figure);
            } else {
                surface.appendChild(figure);
            }

            let next = figure.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                figure.after(p);
            }

            placeCaretAtStart(figure.nextElementSibling);
            announce(t('rteVideoInserted', 'Video disematkan'));
        });
    };

    const insertAccordionBlock = (
        title = t('rteAccordionDefaultTitle', 'Pertanyaan umum / Rincian teknis'),
        body = t('rteAccordionDefaultBody', 'Tulis penjelasan rinci di sini...')
    ) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const details = document.createElement('details');
            details.className = 'arc-accordion-block';
            details.open = true;

            const summary = document.createElement('summary');
            summary.className = 'arc-accordion-summary';
            summary.innerHTML = `<span class="arc-accordion-title">${title}</span><svg class="arc-accordion-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>`;

            const content = document.createElement('div');
            content.className = 'arc-accordion-content';
            const p = document.createElement('p');
            p.textContent = body;
            content.appendChild(p);

            details.appendChild(summary);
            details.appendChild(content);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(details);
            } else if (top) {
                top.after(details);
            } else {
                surface.appendChild(details);
            }

            let next = details.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const np = document.createElement('p');
                np.appendChild(document.createElement('br'));
                details.after(np);
            }

            placeCaretAtStart(content.querySelector('p'));
            announce(t('rteAccordionInserted', 'Akordeon buka-tutup disisipkan'));
        });
    };

    const insertButtonBlock = (
        text = t('rteBtnDefaultText', 'Pelajari Selengkapnya'),
        url = '#',
        style = 'arc-btn-primary',
        align = 'center'
    ) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const group = document.createElement('div');
            group.className = 'arc-btn-group';
            group.setAttribute('data-align', align);

            const a = document.createElement('a');
            a.href = normalizeUrl(url) || '#';
            a.className = style;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.textContent = text || t('rteBtnFallbackText', 'Tombol Aksi');

            group.appendChild(a);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(group);
            } else if (top) {
                top.after(group);
            } else {
                surface.appendChild(group);
            }

            let next = group.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                group.after(p);
            }

            placeCaretAtStart(group.nextElementSibling);
            announce(t('rteBtnInserted', 'Tombol CTA disisipkan'));
        });
    };

    const insertAlertBlock = (tone = 'info', text = '') => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const alert = document.createElement('div');
            alert.className = `arc-alert arc-alert-${tone}`;

            let label = t('rteAlertInfoLabel', 'Catatan:');
            if (tone === 'warning') label = t('rteAlertWarningLabel', 'Peringatan:');
            else if (tone === 'danger') label = t('rteAlertDangerLabel', 'Perhatian penting:');
            else if (tone === 'success') label = t('rteAlertSuccessLabel', 'Berhasil:');

            alert.innerHTML = `<div class="arc-alert-body"><strong>${escAttr(label)}</strong> ${escAttr(text || t('rteAlertDefaultBody', 'Tulis informasi penekanan di sini.'))}</div>`;

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(alert);
            } else if (top) {
                top.after(alert);
            } else {
                surface.appendChild(alert);
            }

            let next = alert.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                alert.after(p);
            }

            placeCaretAtEnd(alert.querySelector('.arc-alert-body'));
            announce(t('rteAlertInsertedTpl', 'Kotak notifikasi (:tone) disisipkan', { tone }));
        });
    };

    const insertColumnsBlock = (cols = 2) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const grid = document.createElement('div');
            grid.className = `arc-columns-block arc-columns-${cols}`;

            for (let i = 0; i < cols; i++) {
                const col = document.createElement('div');
                col.className = 'arc-column';
                const p = document.createElement('p');
                p.textContent = t('rteColumnPlaceholderTpl', 'Kolom :num: tulis teks di sini...', { num: i + 1 });
                col.appendChild(p);
                grid.appendChild(col);
            }

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(grid);
            } else if (top) {
                top.after(grid);
            } else {
                surface.appendChild(grid);
            }

            let next = grid.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                grid.after(p);
            }

            const firstColP = grid.querySelector('.arc-column p');
            if (firstColP) placeCaretAtStart(firstColP);
            announce(t('rteColumnsInsertedTpl', 'Tata letak :cols kolom disisipkan', { cols }));
        });
    };

    const insertChecklistBlock = () => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const ul = document.createElement('ul');
            ul.className = 'arc-checklist-block';

            const li1 = document.createElement('li');
            li1.className = 'arc-checklist-item';
            li1.setAttribute('data-checked', 'false');
            li1.innerHTML = `<span class="arc-checklist-mark"></span><span class="arc-checklist-text">${escAttr(t('rteChecklistItem1', 'Langkah verifikasi pertama...'))}</span>`;

            const li2 = document.createElement('li');
            li2.className = 'arc-checklist-item';
            li2.setAttribute('data-checked', 'false');
            li2.innerHTML = `<span class="arc-checklist-mark"></span><span class="arc-checklist-text">${escAttr(t('rteChecklistItem2', 'Langkah verifikasi kedua...'))}</span>`;

            ul.appendChild(li1);
            ul.appendChild(li2);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(ul);
            } else if (top) {
                top.after(ul);
            } else {
                surface.appendChild(ul);
            }

            let next = ul.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                ul.after(p);
            }

            placeCaretAtStart(li1.querySelector('.arc-checklist-text'));
            announce(t('rteChecklistInserted', 'Daftar periksa (Checklist) disisipkan'));
        });
    };

    const insertSpacerBlock = (height = 32) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const spacer = document.createElement('div');
            spacer.className = 'arc-spacer-block';
            spacer.setAttribute('data-height', String(height));
            spacer.contentEditable = 'false';

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(spacer);
            } else if (top) {
                top.after(spacer);
            } else {
                surface.appendChild(spacer);
            }

            let next = spacer.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const p = document.createElement('p');
                p.appendChild(document.createElement('br'));
                spacer.after(p);
            }

            placeCaretAtStart(spacer.nextElementSibling);
            announce(t('rteSpacerInserted', 'Jarak vertikal (Spacer) disisipkan'));
        });
    };

    const insertQuoteBlock = (
        quote = t('rteQuoteDefaultText', 'Kutipan inspiratif atau prinsip teknis...'),
        cite = t('rteQuoteDefaultCite', '— Penulis atau Sumber')
    ) => {
        mutate((range) => {
            let top = topBlockOf(range.startContainer === surface ? surface.childNodes[range.startOffset] || surface.lastChild : range.startContainer);
            const blockquote = document.createElement('blockquote');
            blockquote.className = 'arc-quote-block';

            const p = document.createElement('p');
            p.textContent = quote;

            const citeEl = document.createElement('cite');
            citeEl.textContent = cite;

            blockquote.appendChild(p);
            blockquote.appendChild(citeEl);

            const replaceable = top && TEXT_BLOCKS.includes(top.nodeName) && top.nodeName !== 'BLOCKQUOTE' && !hasVisibleContent(top);
            if (replaceable) {
                top.replaceWith(blockquote);
            } else if (top) {
                top.after(blockquote);
            } else {
                surface.appendChild(blockquote);
            }

            let next = blockquote.nextElementSibling;
            if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
                const np = document.createElement('p');
                np.appendChild(document.createElement('br'));
                blockquote.after(np);
            }

            placeCaretAtStart(p);
            announce(t('rteQuoteInserted', 'Kutipan disisipkan'));
        });
    };

    const runBlockCommand = (cmd) => {
        if (cmd === 'h2' || cmd === 'h3' || cmd === 'p' || cmd === 'blockquote') setBlockType(cmd);
        else if (cmd === 'ul' || cmd === 'ol') toggleList(cmd);
        else if (cmd === 'pre' || cmd === 'callout' || cmd === 'hr') insertSpecialBlock(cmd);
        else if (cmd === 'image') showSubbar('image');
        else if (cmd === 'table') showSubbar('table');
        else if (cmd === 'video') showSubbar('video');
        else if (cmd === 'accordion') insertAccordionBlock();
        else if (cmd === 'button') showSubbar('button');
        else if (cmd === 'alert' || cmd.startsWith('alert-')) insertAlertBlock(cmd.replace('alert-', '') || 'info');
        else if (cmd === 'columns-2') insertColumnsBlock(2);
        else if (cmd === 'checklist') insertChecklistBlock();
        else if (cmd === 'quote') insertQuoteBlock();
        else if (cmd === 'spacer') insertSpacerBlock(32);
    };

    /* ------------------------------------------------------------------ */
    /* Toolbar state                                                       */
    /* ------------------------------------------------------------------ */

    const setPressed = (btn, on) => {
        btn.classList.toggle('active', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    };

    const updateToolbarStates = () => {
        const range = currentRange();
        if (!range) return;
        const block = lineBlockAt(range.startContainer, range.startOffset);
        const blockTag = block ? block.nodeName : '';
        const inList = closestInSurface(range.startContainer, 'ul, ol');
        const inPre = !!closestInSurface(range.startContainer, 'pre');
        const query = (cmd) => { try { return document.queryCommandState(cmd); } catch { return false; } };

        root.querySelectorAll('[data-rte-cmd]').forEach((btn) => {
            const cmd = btn.dataset.rteCmd;
            if (cmd === 'bold' || cmd === 'italic' || cmd === 'strikeThrough') setPressed(btn, !inPre && query(cmd));
            else if (cmd === 'insertUnorderedList') setPressed(btn, !!inList && inList.nodeName === 'UL');
            else if (cmd === 'insertOrderedList') setPressed(btn, !!inList && inList.nodeName === 'OL');
        });
        root.querySelectorAll('[data-rte-block]').forEach((btn) => {
            setPressed(btn, btn.dataset.rteBlock.toUpperCase() === blockTag);
        });
        const inCode = !!closestInSurface(range.startContainer, 'code') && !inPre;
        root.querySelectorAll('[data-rte-inline="code"]').forEach((btn) => setPressed(btn, inCode));
        const inLink = !!closestInSurface(range.startContainer, 'a');
        root.querySelectorAll('[data-rte-link]').forEach((btn) => setPressed(btn, inLink));
        root.querySelectorAll('[data-rte-insert="pre"]').forEach((btn) => setPressed(btn, inPre));
        root.querySelectorAll('[data-rte-insert="callout"]').forEach((btn) => setPressed(btn, !!closestInSurface(range.startContainer, '.arc-blog-reader-callout')));
    };

    /* ------------------------------------------------------------------ */
    /* Floating toolbar + link editing                                     */
    /* ------------------------------------------------------------------ */

    const hideFloat = () => {
        if (!floatBar) return;
        floatBar.classList.add('hidden');
        if (linkInput) linkInput.value = '';
        unlinkBtn?.classList.add('hidden');
    };

    const findLinkInRange = (range) => {
        if (!range) return null;
        const a = closestInSurface(range.startContainer, 'a') || closestInSurface(range.endContainer, 'a');
        if (a) return a;
        const c = range.commonAncestorContainer;
        if (c.nodeType === Node.ELEMENT_NODE) {
            return Array.from(c.querySelectorAll('a')).find((el) => range.intersectsNode(el)) || null;
        }
        return null;
    };

    const showLinkFace = () => {
        const range = ensureRange();
        if (!range || !floatBar || !linkInput) return;
        savedRange = range.cloneRange();
        const existing = findLinkInRange(savedRange);
        // Editing an existing link: select the whole anchor so the new URL replaces it
        if (existing && savedRange.collapsed) {
            savedRange.selectNodeContents(existing);
        }
        floatBar.classList.remove('hidden');
        linkInput.value = existing ? existing.getAttribute('href') || '' : '';
        if (unlinkBtn) unlinkBtn.classList.toggle('hidden', !existing);
        linkInput.focus();
        linkInput.select();
    };

    const restoreSavedRange = () => {
        surface.focus();
        if (savedRange) setRange(savedRange);
    };

    const applyLink = () => {
        if (!linkInput) return;
        const url = normalizeUrl(linkInput.value);
        restoreSavedRange();
        if (!url) {
            removeLink();
            return;
        }
        mutate((range) => {
            const existing = findLinkInRange(range);
            if (existing && range.collapsed) {
                existing.setAttribute('href', url);
            } else if (range.collapsed) {
                const a = document.createElement('a');
                a.href = url;
                a.textContent = url.replace(/^https?:\/\//i, '').replace(/\/$/, '');
                range.insertNode(a);
                placeCaret(a.parentNode, Array.prototype.indexOf.call(a.parentNode.childNodes, a) + 1);
            } else {
                document.execCommand('createLink', false, url);
            }
        });
        announce(t('rteLinkSaved', 'Tautan disimpan'));
        savedRange = null;
        hideFloat();
    };

    const removeLink = () => {
        restoreSavedRange();
        mutate((range) => {
            const anchors = new Set();
            const a = findLinkInRange(range);
            if (a) anchors.add(a);
            const c = range.commonAncestorContainer;
            if (c.nodeType === Node.ELEMENT_NODE) {
                c.querySelectorAll('a').forEach((el) => { if (range.intersectsNode(el)) anchors.add(el); });
            }
            anchors.forEach((el) => unwrapElement(el));
        });
        announce(t('rteLinkRemoved', 'Tautan dihapus'));
        savedRange = null;
        hideFloat();
    };

    /* ------------------------------------------------------------------ */
    /* Slash menu                                                          */
    /* ------------------------------------------------------------------ */

    const closeSlash = () => {
        if (!slashMenu) return;
        slashOpen = false;
        slashMenu.classList.add('hidden');
    };

    const visibleSlashItems = () => slashItems.filter((item) => !item.classList.contains('hidden'));

    const highlightSlashItem = (idx) => {
        const visible = visibleSlashItems();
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
        if (!visibleSlashItems().length) { closeSlash(); return; }
        const range = currentRange();
        if (range) {
            const rect = range.getBoundingClientRect();
            const wrapRect = surface.parentElement.getBoundingClientRect();
            slashMenu.style.top = `${Math.max(12, rect.bottom - wrapRect.top + 6)}px`;
            slashMenu.style.left = `${Math.max(12, Math.min(wrapRect.width - 272, rect.left - wrapRect.left))}px`;
        }
        slashOpen = true;
        slashMenu.classList.remove('hidden');
        highlightSlashItem(0);
    };

    const runSlashCommand = (cmd) => {
        const range = currentRange();
        if (range && range.startContainer.nodeType === Node.TEXT_NODE) {
            const node = range.startContainer;
            const offset = range.startOffset;
            const before = node.textContent.slice(0, offset);
            const m = before.match(/(?:^|\s)(\/[^\s]*)$/);
            if (m) {
                const start = offset - m[1].length;
                node.textContent = before.slice(0, start) + node.textContent.slice(offset);
                placeCaret(node, start);
            }
        }
        closeSlash();
        runBlockCommand(cmd);
    };

    slashItems.forEach((item) => {
        item.addEventListener('mousedown', (e) => e.preventDefault());
        item.addEventListener('click', () => runSlashCommand(item.dataset.slashCmd));
    });

    /* ------------------------------------------------------------------ */
    /* Keyboard: Enter per block type, escapes, shortcuts, history         */
    /* ------------------------------------------------------------------ */

    const textAround = (container, range) => {
        const before = document.createRange();
        before.setStart(container, 0);
        before.setEnd(range.startContainer, range.startOffset);
        const after = document.createRange();
        after.setStart(range.endContainer, range.endOffset);
        after.setEnd(container, container.childNodes.length);
        return { before: cleanText(before.toString()), after: cleanText(after.toString()), afterRange: after };
    };

    const exitBlockTo = (block) => {
        let next = block.nextElementSibling;
        if (!next || !(next.nodeName === 'P' && !hasVisibleContent(next))) {
            next = document.createElement('p');
            next.appendChild(document.createElement('br'));
            block.after(next);
        }
        placeCaretAtStart(next);
    };

    const handleEnter = (e, range) => {
        const figcaption = closestInSurface(range.startContainer, 'figcaption');
        if (figcaption) {
            e.preventDefault();
            const figure = figcaption.closest('figure');
            exitBlockTo(figure || figcaption);
            syncFromSurface();
            return true;
        }

        const summary = closestInSurface(range.startContainer, 'summary');
        if (summary) {
            e.preventDefault();
            const details = summary.closest('details');
            const content = details?.querySelector('.arc-accordion-content');
            if (content) {
                let firstP = content.querySelector('p');
                if (!firstP) {
                    firstP = document.createElement('p');
                    firstP.appendChild(document.createElement('br'));
                    content.appendChild(firstP);
                }
                placeCaretAtStart(firstP);
            }
            return true;
        }

        const alertBox = closestInSurface(range.startContainer, '.arc-alert');
        if (alertBox) {
            e.preventDefault();
            exitBlockTo(alertBox);
            syncFromSurface();
            return true;
        }

        const cell = closestInSurface(range.startContainer, 'th, td');
        if (cell) {
            e.preventDefault();
            const tr = cell.closest('tr');
            const nextCell = cell.nextElementSibling || tr?.nextElementSibling?.querySelector('td');
            if (nextCell) {
                placeCaretAtStart(nextCell);
            } else {
                const wrapper = cell.closest('.arc-table-wrapper') || cell.closest('table');
                exitBlockTo(wrapper);
            }
            return true;
        }

        const pre = closestInSurface(range.startContainer, 'pre');
        if (pre) {
            e.preventDefault();
            recordHistory();
            const code = pre.querySelector('code') || pre;
            const { before, after } = textAround(code, range);
            if (!e.shiftKey && after === '' && /\n$/.test(before)) {
                // Enter on an empty last line leaves the code block
                code.textContent = cleanText(code.textContent).replace(/\n+$/, '') || ZWSP;
                exitBlockTo(pre);
            } else {
                range.deleteContents();
                const nl = document.createTextNode(after === '' ? `\n${ZWSP}` : '\n');
                range.insertNode(nl);
                placeCaret(nl, 1);
            }
            normalizeStructure();
            syncFromSurface();
            return true;
        }

        const lineBlock = lineBlockOf(range.startContainer);
        const callout = closestInSurface(range.startContainer, '.arc-blog-reader-callout');
        const quote = lineBlock && lineBlock.nodeName === 'BLOCKQUOTE' ? lineBlock : null;
        const lineHost = callout ? (callout.firstElementChild && callout.firstElementChild.nodeName === 'DIV' ? callout.firstElementChild : callout) : quote;
        if (lineHost) {
            e.preventDefault();
            recordHistory();
            const host = callout || quote;
            const { before, after } = textAround(lineHost, range);
            const prev = range.startContainer.nodeType === Node.ELEMENT_NODE
                ? range.startContainer.childNodes[range.startOffset - 1]
                : (range.startOffset === 0 ? range.startContainer.previousSibling : null);
            const onEmptyLine = before === '' || (prev && prev.nodeName === 'BR') || /\n$/.test(before);
            if (!e.shiftKey && after === '' && onEmptyLine) {
                // Second Enter on an empty line leaves the callout/quote
                while (lineHost.lastChild && (lineHost.lastChild.nodeName === 'BR' || (lineHost.lastChild.nodeType === Node.TEXT_NODE && !cleanText(lineHost.lastChild.textContent).trim()))) {
                    lineHost.lastChild.remove();
                }
                if (!hasVisibleContent(host)) {
                    const p = document.createElement('p');
                    p.appendChild(document.createElement('br'));
                    host.replaceWith(p);
                    placeCaretAtStart(p);
                } else {
                    exitBlockTo(host);
                }
            } else {
                range.deleteContents();
                const br = document.createElement('br');
                range.insertNode(br);
                if (after === '' && !(br.nextSibling && br.nextSibling.nodeName === 'BR')) {
                    br.after(document.createElement('br'));
                }
                placeCaret(br.parentNode, Array.prototype.indexOf.call(br.parentNode.childNodes, br) + 1);
            }
            normalizeStructure();
            syncFromSurface();
            return true;
        }

        const checkItem = closestInSurface(range.startContainer, '.arc-checklist-item');
        if (checkItem) {
            e.preventDefault();
            const textEl = checkItem.querySelector('.arc-checklist-text') || checkItem;
            const text = cleanText(textEl.textContent).trim();
            if (!text) {
                const ul = checkItem.closest('ul');
                checkItem.remove();
                if (ul && !ul.querySelector('li')) {
                    const p = document.createElement('p');
                    p.appendChild(document.createElement('br'));
                    ul.replaceWith(p);
                    placeCaretAtStart(p);
                } else if (ul) {
                    exitBlockTo(ul);
                }
            } else {
                recordHistory();
                const newLi = document.createElement('li');
                newLi.className = 'arc-checklist-item';
                newLi.setAttribute('data-checked', 'false');
                newLi.innerHTML = '<span class="arc-checklist-mark"></span><span class="arc-checklist-text"><br></span>';
                checkItem.after(newLi);
                placeCaretAtStart(newLi.querySelector('.arc-checklist-text'));
            }
            normalizeStructure();
            syncFromSurface();
            return true;
        }

        const li = closestInSurface(range.startContainer, 'li');
        if (li && !hasVisibleContent(li)) {
            // Enter on an empty list item leaves the list
            e.preventDefault();
            mutate(() => {
                const p = liftListItem(li, 'p');
                placeCaretAtStart(p);
            });
            return true;
        }
        return false;
    };

    const escapeInlineCode = (e, range) => {
        const code = closestInSurface(range.endContainer, 'code');
        if (!code || code.closest('pre')) return false;
        if (!range.collapsed && closestInSurface(range.startContainer, 'code') !== code) return false;
        const after = cleanText((() => {
            const r = document.createRange();
            r.setStart(range.endContainer, range.endOffset);
            r.setEnd(code, code.childNodes.length);
            return r.toString();
        })());
        if (after !== '') return false;
        e.preventDefault();
        // Chrome snaps a caret at offset 0 of the following text back into <code>;
        // an invisible ZWSP (stripped on save) anchors the caret outside the code.
        let next = code.nextSibling;
        if (!next || next.nodeType !== Node.TEXT_NODE) {
            next = document.createTextNode(ZWSP);
            code.after(next);
        } else if (next.textContent.charAt(0) !== ZWSP) {
            next.textContent = ZWSP + next.textContent;
        }
        placeCaret(next, 1);
        updateToolbarStates();
        return true;
    };

    const applyMarkdownShortcut = (e, range) => {
        if (!range.collapsed || range.startContainer.nodeType !== Node.TEXT_NODE) return false;
        const block = lineBlockOf(range.startContainer);
        if (!block || block.nodeName !== 'P') return false;
        const { before } = textAround(block, range);
        const shortcuts = { '#': 'h2', '##': 'h2', '###': 'h3', '-': 'ul', '*': 'ul', '1.': 'ol', '>': 'blockquote', '---': 'hr', '```': 'pre', '[]': 'checklist', '[ ]': 'checklist' };
        const cmd = shortcuts[before];
        if (!cmd) return false;
        e.preventDefault();
        recordHistory();
        const node = range.startContainer;
        node.textContent = node.textContent.slice(range.startOffset);
        if (!node.textContent && !block.querySelector('br')) block.appendChild(document.createElement('br'));
        placeCaret(node, 0);
        runBlockCommand(cmd);
        return true;
    };

    surface.addEventListener('keydown', (e) => {
        if (e.isComposing) return;

        if (slashOpen) {
            if (e.key === 'ArrowDown') { e.preventDefault(); highlightSlashItem(slashActiveIdx + 1); return; }
            if (e.key === 'ArrowUp') { e.preventDefault(); highlightSlashItem(slashActiveIdx - 1); return; }
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                const visible = visibleSlashItems();
                if (visible[slashActiveIdx]) runSlashCommand(visible[slashActiveIdx].dataset.slashCmd);
                return;
            }
            if (e.key === 'Escape') { e.preventDefault(); closeSlash(); return; }
        }

        const mod = e.metaKey || e.ctrlKey;
        const key = e.key.toLowerCase();
        if (mod && key === 'z') { e.preventDefault(); if (e.shiftKey) redo(); else undo(); return; }
        if (mod && key === 'y') { e.preventDefault(); redo(); return; }
        if (mod && key === 'u') { e.preventDefault(); return; }
        if (mod && key === 'b') { e.preventDefault(); execInline('bold'); return; }
        if (mod && key === 'i') { e.preventDefault(); execInline('italic'); return; }
        if (mod && key === 'k') { e.preventDefault(); showLinkFace(); return; }
        if (mod && key === 'e') { e.preventDefault(); toggleInlineCode(); return; }
        if (mod && e.shiftKey && key === 'x') { e.preventDefault(); execInline('strikeThrough'); return; }

        const range = currentRange();
        if (!range) return;

        if (e.key === 'Tab' && !slashOpen) {
            const cell = closestInSurface(range.startContainer, 'th, td');
            if (cell) {
                e.preventDefault();
                if (e.shiftKey) {
                    const prevCell = cell.previousElementSibling || cell.closest('tr')?.previousElementSibling?.lastElementChild;
                    if (prevCell) placeCaretAtStart(prevCell);
                } else {
                    const tr = cell.closest('tr');
                    const nextCell = cell.nextElementSibling || tr?.nextElementSibling?.querySelector('th, td');
                    if (nextCell) {
                        placeCaretAtStart(nextCell);
                    } else {
                        const tbody = cell.closest('table')?.querySelector('tbody');
                        if (tbody) {
                            recordHistory();
                            const cols = cell.closest('table').querySelector('tr').children.length;
                            const newTr = document.createElement('tr');
                            for (let c = 0; c < cols; c++) {
                                const td = document.createElement('td');
                                td.appendChild(document.createElement('br'));
                                newTr.appendChild(td);
                            }
                            tbody.appendChild(newTr);
                            placeCaretAtStart(newTr.firstElementChild);
                            syncFromSurface();
                            markDirty();
                        } else {
                            const wrapper = cell.closest('.arc-table-wrapper') || cell.closest('table');
                            exitBlockTo(wrapper);
                        }
                    }
                }
                return;
            }
        }

        if ((e.key === 'Backspace' || e.key === 'Delete') && !closestInSurface(range.startContainer, 'figcaption')) {
            const activeFigure = surface.querySelector('.arc-image-block.is-active');
            if (activeFigure) {
                e.preventDefault();
                recordHistory();
                activeFigure.remove();
                normalizeStructure();
                syncFromSurface();
                markDirty();
                announce(t('rteImageRemoved', 'Blok gambar dihapus'));
                return;
            }
        }

        if (e.key === 'Enter' && handleEnter(e, range)) return;
        if (e.key === 'ArrowRight' && !e.shiftKey && escapeInlineCode(e, range)) return;
        if (e.key === ' ' && applyMarkdownShortcut(e, range)) return;

        if (e.key === 'Backspace' && range.collapsed) {
            const pre = closestInSurface(range.startContainer, 'pre');
            if (pre && !cleanText(pre.textContent).trim()) {
                e.preventDefault();
                mutate(() => {
                    const p = convertBlock(pre, 'p');
                    if (p) placeCaretAtStart(p);
                });
                return;
            }

            const alertBox = closestInSurface(range.startContainer, '.arc-alert');
            if (alertBox && !cleanText(alertBox.textContent).trim()) {
                e.preventDefault();
                mutate(() => {
                    alertBox.remove();
                });
                return;
            }
        }
    });

    // History bookkeeping for native edits (typing, deleting, native formatting).
    surface.addEventListener('beforeinput', (e) => {
        if (e.inputType === 'historyUndo') { e.preventDefault(); undo(); return; }
        if (e.inputType === 'historyRedo') { e.preventDefault(); redo(); return; }
        if (e.isComposing) return;

        // Never let the browser type into a bare text node / the surface itself
        const range = currentRange();
        if (range && (range.startContainer === surface || range.startContainer.parentNode === surface)) {
            normalizeStructure();
        }

        const now = Date.now();
        const kind = e.inputType.startsWith('delete') ? 'delete' : e.inputType;
        const isTyping = e.inputType === 'insertText' || kind === 'delete';
        if (!isTyping || kind !== history.typingKind || now - history.typingAt > 800) {
            recordHistory();
        }
        history.typingAt = now;
        history.typingKind = isTyping ? kind : '';
    });

    surface.addEventListener('input', (e) => {
        if (!e.isComposing) normalizeStructure();
        syncFromSurface();

        const range = currentRange();
        if (range && range.collapsed && range.startContainer.nodeType === Node.TEXT_NODE && !closestInSurface(range.startContainer, 'pre, code')) {
            const before = range.startContainer.textContent.slice(0, range.startOffset);
            const m = before.match(/(?:^|\s)\/([^\s]*)$/);
            if (m) { openSlash(m[1]); return; }
        }
        if (slashOpen) closeSlash();
    });

    // File & Subbars
    const fileInput = root.querySelector('[data-rte-file-input]');
    const subbars = Array.from(root.querySelectorAll('[data-rte-subbar]'));

    const hideAllSubbars = () => {
        subbars.forEach((bar) => bar.classList.add('hidden'));
        hideFloat();
    };

    const showSubbar = (name) => {
        hideAllSubbars();
        savedRange = ensureRange()?.cloneRange() || null;
        const target = root.querySelector(`[data-rte-subbar="${name}"]`);
        if (target) {
            target.classList.remove('hidden');
            const first = target.querySelector('input:not([type="hidden"]), select, button');
            first?.focus();
            if (first && first.select) first.select();
        }
    };

    const uploadImageFile = (file, onSuccess) => {
        if (!file) return;
        if (file.size > 2048 * 1024) {
            alert(t('rteImageMax2mb', 'Ukuran gambar maksimal 2 MB.'));
            announce(t('rteUploadTooLargeAnnounce', 'Ukuran berkas melebihi batas 2 MB'));
            return;
        }
        const shell = root.querySelector('.arc-rte-shell');
        const uploadUrl = shell?.dataset.uploadUrl;
        const csrfToken = shell?.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.content;
        if (!uploadUrl) return;

        announce(t('coverUploading', 'Mengunggah gambar...'));
        const formData = new FormData();
        formData.append('image', file);

        fetch(uploadUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: formData,
        })
        .then((r) => r.json())
        .then((data) => {
            if (data.ok && data.url) {
                announce(t('rteUploadSuccess', 'Gambar berhasil diunggah'));
                onSuccess(data);
            } else {
                alert(t('rteUploadFailPrefix', 'Gagal mengunggah: ') + (data.message || t('rteUploadFormatFallback', 'Format harus JPG, PNG, atau WebP')));
                announce(t('rteUploadFailAnnounce', 'Gagal mengunggah berkas'));
            }
        })
        .catch((err) => {
            console.error('Upload error:', err);
            alert(t('rteUploadNetErr', 'Kesalahan jaringan saat mengunggah berkas.'));
            announce(t('rteUploadConnErr', 'Kesalahan koneksi'));
        });
    };

    // Paste handler: handles pasted screenshot images AND clean text paragraphs
    surface.addEventListener('paste', (e) => {
        const items = (e.clipboardData || window.clipboardData)?.items;
        if (items) {
            for (let i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.startsWith('image/')) {
                    const file = items[i].getAsFile();
                    if (file) {
                        e.preventDefault();
                        uploadImageFile(file, (data) => {
                            insertImageBlock(data.url, '', 'center');
                        });
                        return;
                    }
                }
            }
        }

        const text = e.clipboardData?.getData('text/plain');
        if (text === undefined || text === null) return;
        e.preventDefault();
        mutate(() => {
            const inPre = !!closestInSurface(currentRange()?.startContainer, 'pre');
            const lines = text.replace(/\r\n?/g, '\n').split('\n');
            if (inPre || lines.length === 1) {
                document.execCommand('insertText', false, text);
                return;
            }
            const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const html = text.replace(/\r\n?/g, '\n').split(/\n{2,}/)
                .map((para) => `<p>${esc(para).replace(/\n/g, '<br>')}</p>`).join('');
            document.execCommand('insertHTML', false, html);
        });
    });

    // Drag-and-drop image file directly into editor
    surface.addEventListener('dragover', (e) => {
        e.preventDefault();
    });
    surface.addEventListener('drop', (e) => {
        const files = e.dataTransfer?.files;
        if (files && files.length > 0 && files[0].type.startsWith('image/')) {
            e.preventDefault();
            uploadImageFile(files[0], (data) => {
                insertImageBlock(data.url, '', 'center');
            });
        }
    });

    // Checklist click interaction & link click guard
    surface.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (link && !e.metaKey && !e.ctrlKey) {
            e.preventDefault();
        }

        const checkItem = e.target.closest('.arc-checklist-item');
        if (checkItem && (e.target.classList.contains('arc-checklist-mark') || e.target === checkItem)) {
            const current = checkItem.getAttribute('data-checked') === 'true';
            recordHistory();
            checkItem.setAttribute('data-checked', current ? 'false' : 'true');
            syncFromSurface();
            markDirty();
            return;
        }

        // Image block interaction in editor
        const img = e.target.closest('img');
        const figure = img ? img.closest('.arc-image-block') : null;
        if (figure) {
            surface.querySelectorAll('.arc-image-block.is-active').forEach((f) => f.classList.remove('is-active'));
            figure.classList.add('is-active');
            let imgBar = figure.querySelector('.arc-rte-image-bar');
            if (!imgBar) {
                imgBar = document.createElement('div');
                imgBar.className = 'arc-rte-image-bar';
                imgBar.contentEditable = 'false';
                const curAlign = figure.getAttribute('data-align') || 'center';
                imgBar.innerHTML = `
                    <button type="button" class="arc-rte-image-btn ${curAlign === 'left' ? 'active' : ''}" data-img-align="left" title="${escAttr(t('rteImgAlignLeftTitle', 'Rata Kiri'))}">${escAttr(t('rteImgAlignLeft', '⫷ Kiri'))}</button>
                    <button type="button" class="arc-rte-image-btn ${curAlign === 'center' ? 'active' : ''}" data-img-align="center" title="${escAttr(t('rteImgAlignCenterTitle', 'Rata Tengah'))}">${escAttr(t('rteImgAlignCenter', '≡ Tengah'))}</button>
                    <button type="button" class="arc-rte-image-btn ${curAlign === 'right' ? 'active' : ''}" data-img-align="right" title="${escAttr(t('rteImgAlignRightTitle', 'Rata Kanan'))}">${escAttr(t('rteImgAlignRight', '⫸ Kanan'))}</button>
                    <button type="button" class="arc-rte-image-btn ${curAlign === 'wide' ? 'active' : ''}" data-img-align="wide" title="${escAttr(t('rteImgAlignWideTitle', 'Lebar Penuh'))}">${escAttr(t('rteImgAlignWide', '⬌ Lebar'))}</button>
                    <button type="button" class="arc-rte-image-btn" data-img-replace title="${escAttr(t('rteImgReplaceTitle', 'Ganti berkas'))}">${escAttr(t('rteImgReplace', 'Ganti'))}</button>
                    <button type="button" class="arc-rte-image-btn arc-rte-image-btn-danger" data-img-remove title="${escAttr(t('rteImgRemoveTitle', 'Hapus gambar'))}">✕</button>
                `;
                figure.appendChild(imgBar);

                imgBar.querySelectorAll('[data-img-align]').forEach((btn) => {
                    btn.addEventListener('click', (ev) => {
                        ev.stopPropagation();
                        recordHistory();
                        figure.setAttribute('data-align', btn.dataset.imgAlign);
                        imgBar.querySelectorAll('[data-img-align]').forEach((b) => b.classList.toggle('active', b === btn));
                        syncFromSurface();
                        markDirty();
                    });
                });
                imgBar.querySelector('[data-img-replace]')?.addEventListener('click', (ev) => {
                    ev.stopPropagation();
                    fileInput?.click();
                    const once = () => {
                        const file = fileInput.files?.[0];
                        if (file) {
                            uploadImageFile(file, (data) => {
                                recordHistory();
                                const imgTag = figure.querySelector('img');
                                if (imgTag) imgTag.src = data.url;
                                syncFromSurface();
                                markDirty();
                            });
                        }
                        fileInput.removeEventListener('change', once);
                    };
                    fileInput?.addEventListener('change', once);
                });
                imgBar.querySelector('[data-img-remove]')?.addEventListener('click', (ev) => {
                    ev.stopPropagation();
                    recordHistory();
                    figure.remove();
                    syncFromSurface();
                    markDirty();
                    announce(t('rteImageRemoved', 'Blok gambar dihapus'));
                });
            }
        } else if (!e.target.closest('.arc-rte-image-bar')) {
            surface.querySelectorAll('.arc-image-block.is-active').forEach((f) => {
                f.classList.remove('is-active');
                f.querySelector('.arc-rte-image-bar')?.remove();
            });
        }

        // Table block interaction in editor
        const cell = e.target.closest('th, td');
        const tableWrapper = cell ? cell.closest('.arc-table-wrapper') : null;
        if (tableWrapper) {
            surface.querySelectorAll('.arc-table-wrapper.is-active').forEach((w) => {
                if (w !== tableWrapper) {
                    w.classList.remove('is-active');
                    w.querySelector('.arc-rte-table-bar')?.remove();
                }
            });
            tableWrapper.classList.add('is-active');
            let tblBar = tableWrapper.querySelector('.arc-rte-table-bar');
            if (!tblBar) {
                tblBar = document.createElement('div');
                tblBar.className = 'arc-rte-table-bar';
                tblBar.contentEditable = 'false';
                tblBar.innerHTML = `
                    <button type="button" class="arc-rte-table-btn" data-tbl-action="add-row" title="${escAttr(t('rteTblAddRowTitle', 'Tambah baris baru'))}">${escAttr(t('rteTblAddRow', '+ Baris'))}</button>
                    <button type="button" class="arc-rte-table-btn" data-tbl-action="del-row" title="${escAttr(t('rteTblDelRowTitle', 'Hapus baris aktif'))}">${escAttr(t('rteTblDelRow', '- Baris'))}</button>
                    <button type="button" class="arc-rte-table-btn" data-tbl-action="add-col" title="${escAttr(t('rteTblAddColTitle', 'Tambah kolom baru'))}">${escAttr(t('rteTblAddCol', '+ Kolom'))}</button>
                    <button type="button" class="arc-rte-table-btn" data-tbl-action="del-col" title="${escAttr(t('rteTblDelColTitle', 'Hapus kolom aktif'))}">${escAttr(t('rteTblDelCol', '- Kolom'))}</button>
                    <button type="button" class="arc-rte-table-btn arc-rte-table-btn-danger" data-tbl-action="del-table" title="${escAttr(t('rteTblDelTableTitle', 'Hapus seluruh tabel'))}">${escAttr(t('rteTblDelTable', '✕ Hapus Tabel'))}</button>
                `;
                tableWrapper.insertBefore(tblBar, tableWrapper.firstChild);

                tblBar.addEventListener('click', (ev) => {
                    const btn = ev.target.closest('[data-tbl-action]');
                    if (!btn) return;
                    ev.stopPropagation();
                    const action = btn.dataset.tblAction;
                    const table = tableWrapper.querySelector('table');
                    if (!table) return;

                    recordHistory();
                    if (action === 'add-row') {
                        const tbody = table.querySelector('tbody') || table;
                        const cols = table.querySelector('tr')?.children.length || 3;
                        const tr = document.createElement('tr');
                        for (let c = 0; c < cols; c++) {
                            const td = document.createElement('td');
                            td.appendChild(document.createElement('br'));
                            tr.appendChild(td);
                        }
                        tbody.appendChild(tr);
                        placeCaretAtStart(tr.firstElementChild);
                    } else if (action === 'del-row') {
                        const trs = table.querySelectorAll('tbody tr');
                        if (trs.length > 1) {
                            trs[trs.length - 1].remove();
                        } else {
                            announce(t('rteTblMinRow', 'Minimal tersisa 1 baris.'));
                        }
                    } else if (action === 'add-col') {
                        const rows = table.querySelectorAll('tr');
                        rows.forEach((r) => {
                            const isHeader = r.parentElement?.tagName === 'THEAD';
                            const newCell = document.createElement(isHeader ? 'th' : 'td');
                            if (isHeader) {
                                newCell.scope = 'col';
                                newCell.textContent = t('rteColTpl', 'Kolom :num', { num: r.children.length + 1 });
                            } else {
                                newCell.appendChild(document.createElement('br'));
                            }
                            r.appendChild(newCell);
                        });
                    } else if (action === 'del-col') {
                        const rows = table.querySelectorAll('tr');
                        if (rows[0] && rows[0].children.length > 1) {
                            rows.forEach((r) => r.lastElementChild?.remove());
                        } else {
                            announce(t('rteTblMinCol', 'Minimal tersisa 1 kolom.'));
                        }
                    } else if (action === 'del-table') {
                        tableWrapper.remove();
                        announce(t('rteTblRemoved', 'Tabel dihapus'));
                    }
                    normalizeStructure();
                    syncFromSurface();
                    markDirty();
                });
            }
        } else if (!e.target.closest('.arc-rte-table-bar')) {
            surface.querySelectorAll('.arc-table-wrapper.is-active').forEach((w) => {
                w.classList.remove('is-active');
                w.querySelector('.arc-rte-table-bar')?.remove();
            });
        }
    });

    /* ------------------------------------------------------------------ */
    /* Toolbar bindings                                                    */
    /* ------------------------------------------------------------------ */

    // Keep the editor selection when pressing any toolbar button
    root.querySelectorAll('.arc-rte-btn, .arc-rte-float-btn').forEach((btn) => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
    });

    root.querySelectorAll('[data-rte-cmd]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const cmd = btn.dataset.rteCmd;
            if (cmd === 'undo') undo();
            else if (cmd === 'redo') redo();
            else if (cmd === 'insertUnorderedList') toggleList('ul');
            else if (cmd === 'insertOrderedList') toggleList('ol');
            else execInline(cmd);
        });
    });
    root.querySelectorAll('[data-rte-block]').forEach((btn) => {
        btn.addEventListener('click', () => setBlockType(btn.dataset.rteBlock));
    });
    root.querySelectorAll('[data-rte-inline="code"]').forEach((btn) => {
        btn.addEventListener('click', toggleInlineCode);
    });
    root.querySelectorAll('[data-rte-insert]').forEach((btn) => {
        btn.addEventListener('click', () => insertSpecialBlock(btn.dataset.rteInsert));
    });
    root.querySelectorAll('[data-rte-link], [data-rte-open-link]').forEach((btn) => {
        btn.addEventListener('click', (e) => { e.preventDefault(); showLinkFace(); });
    });

    // Subbar triggers
    root.querySelectorAll('[data-rte-open-subbar]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            showSubbar(btn.dataset.rteOpenSubbar);
        });
    });
    root.querySelectorAll('[data-rte-subbar-cancel]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            restoreSavedRange();
            savedRange = null;
            hideAllSubbars();
        });
    });

    // 1. Image subbar actions
    root.querySelector('[data-rte-image-pick]')?.addEventListener('click', () => {
        fileInput?.click();
    });
    fileInput?.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (file) {
            uploadImageFile(file, (data) => {
                insertImageBlock(data.url, '', 'center');
                fileInput.value = '';
                hideAllSubbars();
            });
        }
    });
    root.querySelector('[data-rte-image-apply]')?.addEventListener('click', () => {
        const urlInput = root.querySelector('[data-rte-image-url]');
        const capInput = root.querySelector('[data-rte-image-caption]');
        const url = urlInput?.value.trim();
        const caption = capInput?.value.trim() || '';
        if (url) {
            insertImageBlock(url, caption, 'center');
            if (urlInput) urlInput.value = '';
            if (capInput) capInput.value = '';
            hideAllSubbars();
        } else {
            alert(t('rteImageUrlRequired', 'Masukkan URL gambar atau gunakan tombol Unggah berkas.'));
        }
    });

    // 2. Table subbar actions
    root.querySelector('[data-rte-table-apply]')?.addEventListener('click', () => {
        const rows = parseInt(root.querySelector('[data-rte-table-rows]')?.value || '3', 10);
        const cols = parseInt(root.querySelector('[data-rte-table-cols]')?.value || '3', 10);
        const hasHeader = root.querySelector('[data-rte-table-header]')?.checked ?? true;
        insertTableBlock(Math.min(Math.max(rows, 1), 25), Math.min(Math.max(cols, 1), 10), hasHeader);
        hideAllSubbars();
    });

    // 3. Video embed subbar actions
    root.querySelector('[data-rte-video-apply]')?.addEventListener('click', () => {
        const videoInput = root.querySelector('[data-rte-video-url]');
        const url = videoInput?.value.trim();
        if (url) {
            insertVideoBlock(url);
            if (videoInput) videoInput.value = '';
            hideAllSubbars();
        } else {
            alert(t('rteVideoUrlRequired', 'Tempel URL YouTube atau Vimeo terlebih dahulu.'));
        }
    });

    // 4. CTA Button subbar actions
    root.querySelector('[data-rte-btn-apply]')?.addEventListener('click', () => {
        const text = root.querySelector('[data-rte-btn-text]')?.value.trim() || t('rteBtnDefaultText', 'Pelajari Selengkapnya');
        const url = root.querySelector('[data-rte-btn-url]')?.value.trim() || '#';
        const style = root.querySelector('[data-rte-btn-style]')?.value || 'arc-btn-primary';
        const align = root.querySelector('[data-rte-btn-align]')?.value || 'center';
        insertButtonBlock(text, url, style, align);
        hideAllSubbars();
    });

    // 5. Alert tone selection actions
    root.querySelectorAll('[data-rte-alert-tone]').forEach((btn) => {
        btn.addEventListener('click', () => {
            insertAlertBlock(btn.dataset.rteAlertTone);
            hideAllSubbars();
        });
    });

    root.querySelector('[data-rte-link-apply]')?.addEventListener('click', applyLink);
    root.querySelector('[data-rte-link-cancel]')?.addEventListener('click', () => {
        restoreSavedRange();
        savedRange = null;
        hideFloat();
    });
    unlinkBtn?.addEventListener('click', removeLink);
    linkInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); applyLink(); }
        else if (e.key === 'Escape') { e.preventDefault(); restoreSavedRange(); savedRange = null; hideFloat(); }
    });

    let selRaf = 0;
    document.addEventListener('selectionchange', () => {
        if (selRaf) cancelAnimationFrame(selRaf);
        selRaf = requestAnimationFrame(updateToolbarStates);
    });

    /* ------------------------------------------------------------------ */
    /* Tabs, stats, submit                                                 */
    /* ------------------------------------------------------------------ */

    const switchTab = (mode) => {
        if (mode === currentMode) return;
        if (currentMode === 'visual') {
            syncFromSurface();
        } else if (currentMode === 'html') {
            if (source.value.trim() !== serialize()) {
                recordHistory();
                loadIntoSurface(source.value);
            }
            updateStats();
        }

        if (mode === 'preview' && preview) {
            const tpl = document.createElement('template');
            tpl.innerHTML = source.value;
            tpl.content.querySelectorAll('script, object, embed, style').forEach((el) => el.remove());
            tpl.content.querySelectorAll('iframe').forEach((el) => {
                const src = el.getAttribute('src') || '';
                if (!/^(https:\/\/www\.youtube\.com\/embed\/|https:\/\/player\.vimeo\.com\/video\/)/i.test(src)) {
                    el.remove();
                }
            });
            tpl.content.querySelectorAll('*').forEach((el) => {
                Array.from(el.attributes).forEach((attr) => {
                    if (/^on/i.test(attr.name) || /^\s*javascript:/i.test(attr.value)) el.removeAttribute(attr.name);
                });
            });
            preview.innerHTML = tpl.innerHTML;
            const titleEl = document.querySelector('[data-guide-title]');
            const excerptEl = document.querySelector('[data-guide-excerpt]');
            const prevTitle = root.querySelector('[data-preview-title]');
            const prevExcerpt = root.querySelector('[data-preview-excerpt]');
            if (prevTitle && titleEl) prevTitle.textContent = titleEl.value.trim() || t('rtePreviewTitleFallback', 'Pratinjau judul panduan');
            if (prevExcerpt && excerptEl) prevExcerpt.textContent = excerptEl.value.trim();
        }

        currentMode = mode;
        tabBtns.forEach((btn) => {
            const active = btn.dataset.rteTab === mode;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => p.classList.toggle('hidden', p.dataset.rtePanel !== mode));
        hideFloat();
        closeSlash();
    };

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.rteTab));
        btn.addEventListener('keydown', (e) => {
            const idx = tabBtns.indexOf(btn);
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            const next = tabBtns[(idx + (e.key === 'ArrowRight' ? 1 : -1) + tabBtns.length) % tabBtns.length];
            next.focus();
            switchTab(next.dataset.rteTab);
        });
    });

    readTimeInput?.addEventListener('input', () => { readTimeManual = true; });
    if (readTimeAutoBtn && readTimeInput) {
        readTimeAutoBtn.addEventListener('click', () => {
            readTimeManual = false;
            const { mins } = computeReadStats();
            readTimeInput.value = String(mins);
            announce(t('rteReadtimeUpdatedTpl', 'Estimasi waktu baca diperbarui menjadi :mins menit.', { mins }));
        });
    }
    source.addEventListener('input', updateStats);

    const form = root.closest('form');
    form?.addEventListener('submit', () => {
        if (currentMode === 'html') loadIntoSurface(source.value);
        syncFromSurface();
    });

    // Boot
    loadIntoSurface(source.value);
    syncFromSurface();

    // Public accessor for AI Auto-Translate: always returns the clean, serialized HTML that the form would submit
    // (strips caret markers, image/table toolbars & zero-width chars; respects edits made in the "Kode HTML" tab).
    source.mlbsGetHtml = () => {
        if (currentMode !== 'html') syncFromSurface();
        return source.value;
    };

    // Sticky toolbar: flag the stuck state for the grounding shadow
    const head = root.querySelector('.arc-rte-head');
    const scroller = root.closest('main') || null;
    if (head) {
        const updateStuck = () => {
            const top = scroller ? scroller.getBoundingClientRect().top : 0;
            const shellTop = head.parentElement.getBoundingClientRect().top;
            head.dataset.stuck = shellTop < top - 1 ? 'true' : 'false';
        };
        (scroller || window).addEventListener('scroll', updateStuck, { passive: true });
        updateStuck();
    }
}
