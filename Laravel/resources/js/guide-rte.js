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

const ZWSP = '\u200B';
const TEXT_BLOCKS = ['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE'];
const BLOCK_RE = /^(P|H[1-6]|LI|UL|OL|PRE|BLOCKQUOTE|DIV|HR|TABLE|THEAD|TBODY|TR|TD|TH|FIGURE|FIGCAPTION)$/;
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
const cleanText = (s) => (s || '').replace(/\u200B/g, '');
const hasVisibleContent = (el) => cleanText(el.textContent).trim() !== '' || !!el.querySelector('img, hr');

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
                if (child.nodeName === 'DIV' && !isCallout(child)) {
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

        // 4) Always keep a writable paragraph after a trailing pre/hr/callout/table and never be empty
        const last = surface.lastElementChild;
        if (!last || ['PRE', 'HR', 'TABLE', 'FIGURE'].includes(last.nodeName) || isCallout(last)) {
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
        clone.querySelectorAll(`[${MARKER_ATTR}]`).forEach((m) => m.remove());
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
        if (statsEl) statsEl.textContent = `${words} kata · Estimasi baca ${mins} menit`;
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
        if (!prev) { announce('Tidak ada perubahan untuk diurungkan'); return; }
        history.redo.push(current);
        applySnapshot(prev);
        announce('Perubahan diurungkan');
    };

    const redo = () => {
        const next = history.redo.pop();
        if (!next) { announce('Tidak ada perubahan untuk diulangi'); return; }
        history.undo.push(snapshot());
        applySnapshot(next);
        announce('Perubahan diulangi');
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
        if (block.nodeName === 'HR' || block.nodeName === 'TABLE' || block.nodeName === 'FIGURE') return null;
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
            announce(`Format blok diubah ke ${target.toUpperCase()}`);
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
                announce('Daftar dihapus');
                return;
            }
            if (items.length === blocks.length) {
                new Set(items.map((li) => li.parentNode)).forEach((l) => mergeAdjacentLists(renameElement(l, type)));
                announce(T === 'UL' ? 'Diubah ke daftar poin' : 'Diubah ke daftar bernomor');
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
            announce(T === 'UL' ? 'Daftar poin dibuat' : 'Daftar bernomor dibuat');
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
                announce('Kode sebaris dihapus');
                return;
            }
            if (closestInSurface(range.startContainer, 'pre')) return;

            if (range.collapsed) {
                const code = document.createElement('code');
                code.textContent = ZWSP;
                range.insertNode(code);
                placeCaret(code.firstChild, 1);
                announce('Ketik kode sebaris, tekan panah kanan untuk keluar');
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
            announce('Kode sebaris diterapkan');
        });
    };

    const execInline = (cmd) => {
        mutate(() => {
            document.execCommand(cmd, false);
        });
    };

    const insertSpecialBlock = (type) => {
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
                el.innerHTML = '<div><strong>Kiat penting:</strong> Tulis catatan penting untuk pembaca di sini.</div>';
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
                announce('Blok kode disisipkan');
            } else if (type === 'callout') {
                const inner = el.querySelector('div');
                const textNode = inner.lastChild;
                const r = document.createRange();
                r.setStart(textNode, 1);
                r.setEnd(textNode, textNode.textContent.length);
                setRange(r);
                announce('Kotak kiat penting disisipkan, ketik untuk mengganti teks contoh');
            } else {
                placeCaretAtStart(next);
                announce('Garis pemisah disisipkan');
            }
        });
    };

    const runBlockCommand = (cmd) => {
        if (cmd === 'h2' || cmd === 'h3' || cmd === 'p' || cmd === 'blockquote') setBlockType(cmd);
        else if (cmd === 'ul' || cmd === 'ol') toggleList(cmd);
        else if (cmd === 'pre' || cmd === 'callout' || cmd === 'hr') insertSpecialBlock(cmd);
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
        announce('Tautan disimpan');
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
        announce('Tautan dihapus');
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
        const shortcuts = { '#': 'h2', '##': 'h2', '###': 'h3', '-': 'ul', '*': 'ul', '1.': 'ol', '>': 'blockquote', '---': 'hr', '```': 'pre' };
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

    // Paste as clean text paragraphs (Word/Docs/web pastes carry junk styles)
    surface.addEventListener('paste', (e) => {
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
            tpl.content.querySelectorAll('script, iframe, object, embed, style').forEach((el) => el.remove());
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
            if (prevTitle && titleEl) prevTitle.textContent = titleEl.value.trim() || 'Pratinjau judul panduan';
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
            announce(`Estimasi waktu baca diperbarui menjadi ${mins} menit.`);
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
