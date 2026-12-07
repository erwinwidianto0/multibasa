const getMlbsI18n = () => (typeof window !== 'undefined' && window.__mlbsI18n) ? window.__mlbsI18n : {};

export function initArcBlogGrid() {
    const root = document.querySelector('.arc-blog-root');
    if (!root) return;

    const dataEl = document.getElementById('arcBlogPostsData');
    let posts = [];
    if (dataEl) {
        try {
            posts = JSON.parse(dataEl.textContent) || [];
        } catch (e) {
            console.error('Failed to parse blog posts data', e);
            posts = [];
        }
    }

    const indexEl = root.querySelector('.arc-blog-index');
    const readerEl = root.querySelector('.arc-blog-reader');
    if (!indexEl && !readerEl) return;

    const gridContainer = indexEl ? indexEl.querySelector('.arc-blog-grid') : null;
    const featuredContainer = indexEl ? indexEl.querySelector('.arc-blog-featured-slot') : null;
    const emptyEl = indexEl ? indexEl.querySelector('.arc-blog-empty') : null;
    const paginationEl = indexEl ? indexEl.querySelector('.arc-blog-pagination') : null;
    const pageNumbersEl = indexEl ? indexEl.querySelector('.arc-blog-page-numbers') : null;
    const prevBtn = indexEl ? indexEl.querySelector('.arc-blog-page-step[data-step="prev"]') : null;
    const nextBtn = indexEl ? indexEl.querySelector('.arc-blog-page-step[data-step="next"]') : null;
    const filterButtons = indexEl ? indexEl.querySelectorAll('.arc-blog-filter') : [];

    // Reader elements (present ONLY on single article detail pages)
    const readerCategory = readerEl ? readerEl.querySelector('.arc-blog-meta-category') : null;
    const readerDate = readerEl ? readerEl.querySelector('.arc-blog-meta-date') : null;
    const readerTitle = readerEl ? readerEl.querySelector('.arc-blog-reader-title') : null;
    const readerAvatar = readerEl ? readerEl.querySelector('.arc-blog-avatar') : null;
    const readerAuthor = readerEl ? readerEl.querySelector('.arc-blog-author-name') : null;
    const readerReadTime = readerEl ? readerEl.querySelector('.arc-blog-read-time') : null;
    const readerImgWrap = readerEl ? readerEl.querySelector('.arc-blog-reader-image') : null;
    const readerImg = readerEl ? readerEl.querySelector('.arc-blog-image') : null;
    const readerLead = readerEl ? readerEl.querySelector('.arc-blog-lead') : null;
    const readerBody = readerEl ? readerEl.querySelector('.arc-blog-reader-content') : null;
    const readerBreadcrumbCat = readerEl ? readerEl.querySelector('.arc-breadcrumb-category') : null;
    const readerUpdatedSep = readerEl ? readerEl.querySelector('.arc-blog-meta-updated-sep') : null;
    const readerUpdated = readerEl ? readerEl.querySelector('.arc-blog-meta-updated') : null;
    const defaultDocsTitle = getMlbsI18n().docsDefaultTitle || 'Installation & Usage Guides: MultiBasa';

    // Reader UX Enhancements: Feedback Widget & Image Lightbox
    const feedbackRoot = readerEl ? readerEl.querySelector('[data-feedback-root]') : null;
    const feedbackPrompt = feedbackRoot ? feedbackRoot.querySelector('[data-feedback-prompt]') : null;
    const feedbackThanks = feedbackRoot ? feedbackRoot.querySelector('[data-feedback-thanks]') : null;
    const lightboxEl = document.getElementById('arcImageLightbox');
    const lightboxImg = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-img') : null;
    const lightboxCap = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-caption') : null;
    const lightboxClose = lightboxEl ? lightboxEl.querySelector('.arc-lightbox-close') : null;
    let lightboxOpener = null;

    // Auto Table of Contents Progress elements (@uiarc/toc-progress aesthetic)
    const tocAside = readerEl ? readerEl.querySelector('.arc-blog-toc') : null;
    const tocToggle = tocAside ? tocAside.querySelector('.arc-toc-toggle') : null;
    const tocTimeLeft = tocAside ? tocAside.querySelector('.arc-toc-time-left') : null;
    const tocList = tocAside ? tocAside.querySelector('.arc-toc-list') : null;
    const tocSvg = tocAside ? tocAside.querySelector('.arc-toc-svg') : null;
    const tocTrack = tocAside ? tocAside.querySelector('.arc-toc-track') : null;
    const tocFill = tocAside ? tocAside.querySelector('.arc-toc-fill') : null;
    const tocMarker = tocAside ? tocAside.querySelector('.arc-toc-marker') : null;
    const tocMarkerHalo = tocAside ? tocAside.querySelector('.arc-toc-marker-halo') : null;

    let tocRafId = null;
    let tocTickTimeout = null;
    let tocScrollHandler = null;
    let tocResizeHandler = null;
    let tocResizeObserver = null;
    let tocState = {
        items: [],
        headings: [],
        headingTops: [],
        articleBottomY: 0,
        readMinutes: 1,
        anchorLengths: [],
        totalPathLen: 0,
        targetLen: 0,
        renderedLen: 0,
        activeIndex: -1,
        lastTimeText: '',
        measureRail: () => {},
        syncTarget: () => {},
        snapToCurrent: () => {},
    };

    // Share & Adjacent Navigation elements (present ONLY on single article detail pages)
    const shareBtns = readerEl ? readerEl.querySelectorAll('.arc-share-btn') : [];
    const adjacentPrev = readerEl ? readerEl.querySelector('.arc-adjacent-prev') : null;
    const adjacentNext = readerEl ? readerEl.querySelector('.arc-adjacent-next') : null;

    // Related Section elements
    const relatedSection = document.getElementById('related-guides');
    const relatedGrid = relatedSection ? relatedSection.querySelector('.arc-blog-related-grid') : null;
    const relatedHeading = relatedSection ? relatedSection.querySelector('.arc-related-heading') : null;
    const relatedBadge = relatedSection ? relatedSection.querySelector('.arc-related-badge') : null;
    const relatedDesc = relatedSection ? relatedSection.querySelector('.arc-related-description') : null;
    const troubleshootingSection = document.getElementById('troubleshooting-section');

    const allFilterBtn = indexEl
        ? (indexEl.querySelector('.arc-blog-filter[data-filter-all="true"]')
            || indexEl.querySelector('.arc-blog-filter:not([data-category-slug])'))
        : null;
    const resolveAllCategoryLabel = () => (
        (allFilterBtn ? allFilterBtn.getAttribute('data-category') : '')
        || getMlbsI18n().allCategory
        || 'All'
    ).trim();
    const isAllFilterElement = (btn) => Boolean(
        btn && (
            btn === allFilterBtn
            || btn.getAttribute('data-filter-all') === 'true'
            || !btn.hasAttribute('data-category-slug')
        )
    );
    const urlParams = new URLSearchParams(window.location.search);
    const activePressedFilter = indexEl ? indexEl.querySelector('.arc-blog-filter[aria-pressed="true"]') : null;
    let isAllCategory = !activePressedFilter || isAllFilterElement(activePressedFilter);
    let currentCategory = activePressedFilter
        ? (activePressedFilter.getAttribute('data-category') || resolveAllCategoryLabel())
        : resolveAllCategoryLabel();
    let searchQuery = (urlParams.get('q') || '').trim().toLowerCase();
    let currentPage = 1;
    const pageSize = 6;
    const initialActiveSlug = (root.getAttribute('data-active-slug') || '').trim();
    let lastOpenedPostId = initialActiveSlug || null;
    const docsBaseUrl = (root.getAttribute('data-docs-base-url') || window.location.pathname).replace(/\/+$/, '');
    const rawDocsBasePath = (root.getAttribute('data-docs-base-path') || '').trim();
    const docsBasePath = (rawDocsBasePath || (() => {
        try {
            return new URL(docsBaseUrl, window.location.origin).pathname;
        } catch {
            return '/docs';
        }
    })()).replace(/\/+$/, '') || '/docs';

    let parsedIndexSwitchMap = {
        id: (root.getAttribute('data-index-switch-id') || '').trim(),
        en: (root.getAttribute('data-index-switch-en') || '').trim(),
    };
    const rawSwitchMap = root.getAttribute('data-index-switch-map');
    if (rawSwitchMap) {
        try {
            const m = JSON.parse(rawSwitchMap);
            if (m && typeof m === 'object') {
                parsedIndexSwitchMap = { ...parsedIndexSwitchMap, ...m };
            }
        } catch {}
    }

    const indexMeta = {
        canonicalUrl: (root.getAttribute('data-index-canonical') || '').trim(),
        switchUrls: parsedIndexSwitchMap,
        alternateUrls: {
            id: (root.getAttribute('data-index-alt-id') || '').trim(),
            en: (root.getAttribute('data-index-alt-en') || '').trim(),
            'x-default': (root.getAttribute('data-index-alt-en') || root.getAttribute('data-index-alt-id') || '').trim(),
        },
    };

    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    function renderCardHtml(post, isFeatured = false) {
        const href = post.url || `${docsBaseUrl}/${encodeURIComponent(post.id)}`;
        return `
            <a class="${isFeatured ? 'arc-blog-featured' : 'arc-blog-card'}" href="${escapeHtml(href)}" data-post-id="${escapeHtml(post.id)}">
                <div class="arc-blog-image-frame">
                    <img class="arc-blog-image" src="${escapeHtml(post.image.src)}" alt="${escapeHtml(post.image.alt)}" loading="${isFeatured ? 'eager' : 'lazy'}">
                </div>
                <div class="arc-blog-card-body">
                    <div class="arc-blog-meta">
                        <span class="arc-blog-meta-category">${escapeHtml(post.category)}</span>
                        <span aria-hidden="true">·</span>
                        <time datetime="${escapeHtml(post.date)}">${escapeHtml(post.formattedDate)}</time>
                    </div>
                    <h3 class="${isFeatured ? 'arc-blog-featured-title' : 'arc-blog-card-title'}">${escapeHtml(post.title)}</h3>
                    <p class="arc-blog-excerpt">${escapeHtml(post.excerpt)}</p>
                    <div class="arc-blog-byline">
                        <img class="arc-blog-avatar" src="${escapeHtml(post.author.avatar)}" alt="" width="26" height="26" loading="lazy">
                        <span class="arc-blog-author-name">${escapeHtml(post.author.name)}</span>
                        <span class="arc-blog-read-time">${escapeHtml(post.readTime)} ${escapeHtml(getMlbsI18n().minRead || 'min read')}</span>
                    </div>
                </div>
            </a>
        `;
    }

    function hideEmptyState() {
        emptyEl.hidden = true;
        emptyEl.style.display = 'none';
        emptyEl.textContent = '';
    }

    function updateView() {
        if (!indexEl || !gridContainer || !featuredContainer || !emptyEl) return;
        const sorted = [...posts].sort((a, b) => b.date.localeCompare(a.date));
        const allLabel = resolveAllCategoryLabel();
        const showingAll = isAllCategory || currentCategory.trim().toLowerCase() === allLabel.toLowerCase();
        let filtered = showingAll
            ? sorted
            : sorted.filter(p => String(p.category || '').toLowerCase() === currentCategory.toLowerCase());
        if (searchQuery) {
            filtered = filtered.filter(p =>
                `${p.title || ''} ${p.excerpt || ''} ${p.category || ''}`.toLowerCase().includes(searchQuery)
            );
        }

        const featured = filtered.find(p => p.featured) || (filtered.length > 1 ? filtered[0] : null);
        const rest = featured ? filtered.filter(p => p.id !== featured.id) : filtered;

        const totalPages = Math.max(1, Math.ceil(rest.length / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        // Render Featured Slot (only on page 1)
        if (currentPage === 1 && featured) {
            featuredContainer.innerHTML = renderCardHtml(featured, true);
            featuredContainer.style.display = 'block';
        } else {
            featuredContainer.innerHTML = '';
            featuredContainer.style.display = 'none';
        }

        // Render Grid
        const startIndex = (currentPage - 1) * pageSize;
        const pagePosts = rest.slice(startIndex, startIndex + pageSize);

        if (pagePosts.length > 0) {
            gridContainer.innerHTML = pagePosts.map(p => renderCardHtml(p, false)).join('');
            gridContainer.style.display = 'grid';
            hideEmptyState();
        } else if (filtered.length === 0) {
            gridContainer.innerHTML = '';
            gridContainer.style.display = 'none';
            const tpl = getMlbsI18n().docsEmptyCategory || '';
            const label = showingAll ? '' : currentCategory;
            emptyEl.textContent = tpl ? tpl.replace(':category', label).replace(/\s{2,}/g, ' ').trim() : '';
            emptyEl.hidden = emptyEl.textContent === '';
            emptyEl.style.display = emptyEl.hidden ? 'none' : 'block';
        } else {
            gridContainer.innerHTML = '';
            gridContainer.style.display = 'none';
            hideEmptyState();
        }

        // Render Pagination
        if (totalPages > 1) {
            paginationEl.style.display = 'flex';
            prevBtn.disabled = currentPage === 1;
            nextBtn.disabled = currentPage === totalPages;

            let numbersHtml = '';
            for (let i = 1; i <= totalPages; i++) {
                numbersHtml += `
                    <button type="button" class="arc-blog-page-number" ${i === currentPage ? 'aria-current="page"' : ''} data-page="${i}">
                        ${i}
                    </button>
                `;
            }
            pageNumbersEl.innerHTML = numbersHtml;

            pageNumbersEl.querySelectorAll('.arc-blog-page-number').forEach(btn => {
                btn.addEventListener('click', () => {
                    const pg = parseInt(btn.dataset.page, 10);
                    if (pg !== currentPage) {
                        currentPage = pg;
                        updateView();
                        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        } else {
            paginationEl.style.display = 'none';
        }

        // Real multi-page navigation: each card is a native <a href="..."> link to its article URL.
    }

    function resolveAbsUrl(urlOrPath) {
        if (!urlOrPath) return window.location.href;
        if (/^https?:\/\//i.test(urlOrPath)) {
            return urlOrPath;
        }
        return window.location.origin + (urlOrPath.startsWith('/') ? urlOrPath : '/' + urlOrPath);
    }

    function resolvePostUrl(post) {
        if (!post) return window.location.href;
        return resolveAbsUrl(post.url || post.path || `${docsBasePath}/${encodeURIComponent(post.id)}`);
    }

    function setAlternateLink(hreflang, href) {
        let link = document.head.querySelector(`link[rel="alternate"][hreflang="${hreflang}"]`);
        if (!href) {
            if (link) link.remove();
            return;
        }
        if (!link) {
            link = document.createElement('link');
            link.setAttribute('rel', 'alternate');
            link.setAttribute('hreflang', hreflang);
            document.head.appendChild(link);
        }
        link.setAttribute('href', href);
    }

    function syncLocaleTargets(switchMap) {
        if (!switchMap || typeof switchMap !== 'object') return;
        Object.entries(switchMap).forEach(([code, href]) => {
            if (!href) return;
            document
                .querySelectorAll(`a[data-mlbs-locale-link="${code}"], a[hreflang="${code}"]`)
                .forEach((anchor) => {
                    anchor.setAttribute('href', href);
                });
        });
    }

    function syncRouteLocalization(post) {
        const meta = post || indexMeta;
        const canonicalHref = post
            ? (post.canonicalUrl || resolvePostUrl(post))
            : (meta.canonicalUrl || resolveAbsUrl(docsBasePath));

        const canonicalEl = document.head.querySelector('link[rel="canonical"]');
        if (canonicalEl && canonicalHref) {
            canonicalEl.setAttribute('href', canonicalHref);
        }

        const ogUrlEl = document.head.querySelector('meta[property="og:url"]');
        if (ogUrlEl && canonicalHref) {
            ogUrlEl.setAttribute('content', canonicalHref);
        }

        const twUrlEl = document.head.querySelector('meta[name="twitter:url"]');
        if (twUrlEl && canonicalHref) {
            twUrlEl.setAttribute('content', canonicalHref);
        }

        const alts = meta.alternateUrls || {};
        Object.entries(alts).forEach(([hl, href]) => {
            setAlternateLink(hl, href || '');
        });

        const sw = meta.switchUrls || {};
        syncLocaleTargets(sw);

        const footerEl = document.querySelector('footer.arc-footer');
        if (footerEl) {
            footerEl.setAttribute('data-footer-from', post ? 'surface' : 'background');
        }

        root.setAttribute('data-active-slug', post ? (post.id || '') : '');
    }

    function openReader(postId, { pushUrl = true, scroll = true, focusBack = true } = {}) {
        const post = posts.find(p => p.id === postId);
        if (!post) return;

        lastOpenedPostId = postId;
        readerCategory.textContent = post.category;
        readerCategory.className = `arc-blog-meta-category arc-category-${post.categoryColor || 'teal'}`;
        const readerI18n = getMlbsI18n();
        if (readerBreadcrumbCat) {
            readerBreadcrumbCat.textContent = post.category || (readerI18n.defaultCatGeneral || 'Umum');
        }
        readerDate.textContent = post.formattedDate;
        readerDate.setAttribute('datetime', post.date);
        if (readerUpdatedSep && readerUpdated) {
            if (post.formattedUpdatedDate) {
                readerUpdated.textContent = (readerI18n.updatedPrefix || 'Diperbarui :date').replace(':date', post.formattedUpdatedDate);
                readerUpdatedSep.style.display = '';
                readerUpdated.style.display = '';
            } else {
                readerUpdated.textContent = '';
                readerUpdatedSep.style.display = 'none';
                readerUpdated.style.display = 'none';
            }
        }
        readerTitle.textContent = post.title;
        readerAvatar.src = post.author.avatar;
        readerAvatar.alt = (post.author && post.author.name) ? post.author.name : (readerI18n.teamAuthorFallback || 'Tim MultiBasa');
        readerAuthor.textContent = post.author.role ? `${post.author.name} · ${post.author.role}` : post.author.name;
        readerReadTime.textContent = `${post.readTime} ${readerI18n.minRead || 'min baca'}`;

        if (readerImgWrap) {
            if (post.image && post.image.src) {
                readerImg.src = post.image.src;
                readerImg.alt = post.image.alt || post.title;
                readerImgWrap.style.display = '';
            } else {
                readerImgWrap.style.display = 'none';
            }
        } else {
            readerImg.src = post.image.src;
            readerImg.alt = post.image.alt;
        }

        readerLead.textContent = post.excerpt;
        readerBody.innerHTML = post.contentHtml;

        enhanceReaderBlocks(post);
        syncFeedbackWidget(post);

        updateShareButtons(post);
        updateAdjacentNav(post);
        updateRelatedPosts(post);

        indexEl.style.display = 'none';
        readerEl.style.display = 'grid';
        renderToc(post);
        if (relatedSection) {
            relatedSection.style.display = 'block';
            relatedSection.querySelectorAll('.arc-reveal, .arc-reveal-stage').forEach((el) => {
                el.classList.add('arc-revealed');
                el.classList.remove('is-visible');
            });
        }
        if (troubleshootingSection) {
            troubleshootingSection.style.display = 'none';
        }

        document.title = `${post.title}: MultiBasa`;
        syncRouteLocalization(post);

        if (pushUrl) {
            const targetPath = post.path || `${docsBasePath}/${encodeURIComponent(postId)}`;
            const safeDecode = (val) => { try { return decodeURIComponent(val); } catch { return val; } };
            const currentNorm = safeDecode(window.location.pathname).replace(/\/+$/, '');
            const targetNorm = safeDecode(targetPath).replace(/\/+$/, '');
            if (currentNorm !== targetNorm) {
                try {
                    history.pushState({ guideSlug: postId }, '', targetPath);
                } catch {
                    window.location.hash = `#${postId}`;
                }
            }
        }

        if (focusBack) {
            backBtn.focus({ preventScroll: true });
        }
        if (scroll) {
            readerEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function copyTextToClipboard(text, onDone) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => onDone && onDone()).catch(() => fallbackCopy(text, onDone));
            return;
        }
        fallbackCopy(text, onDone);
    }

    function fallbackCopy(text, onDone) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.setAttribute('readonly', '');
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.select();
        try {
            document.execCommand('copy');
        } catch {
            // Ignore restricted clipboard failures
        }
        document.body.removeChild(temp);
        if (onDone) onDone();
    }

    function openImageLightbox(imgEl) {
        if (!lightboxEl || !lightboxImg || !imgEl || !imgEl.src) return;
        lightboxOpener = imgEl;
        lightboxImg.src = imgEl.src;
        lightboxImg.alt = imgEl.alt || 'Pratinjau gambar panduan';
        const figure = imgEl.closest('figure');
        const capText = figure ? figure.querySelector('figcaption')?.textContent?.trim() : '';
        if (lightboxCap) {
            if (capText) {
                lightboxCap.textContent = capText;
                lightboxCap.hidden = false;
            } else {
                lightboxCap.textContent = '';
                lightboxCap.hidden = true;
            }
        }
        lightboxEl.hidden = false;
        if (lightboxClose) lightboxClose.focus();
    }

    function closeImageLightbox() {
        if (!lightboxEl || lightboxEl.hidden) return;
        lightboxEl.hidden = true;
        if (lightboxImg) lightboxImg.src = '';
        if (lightboxOpener && typeof lightboxOpener.focus === 'function') {
            lightboxOpener.focus({ preventScroll: true });
        }
        lightboxOpener = null;
    }

    if (lightboxEl && !lightboxEl.dataset.bound) {
        lightboxEl.dataset.bound = '1';
        lightboxClose?.addEventListener('click', closeImageLightbox);
        lightboxEl.addEventListener('click', (e) => {
            if (e.target === lightboxEl) closeImageLightbox();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !lightboxEl.hidden) {
                closeImageLightbox();
            }
        });
    }

    function renderFeedbackResult(vote) {
        if (!feedbackRoot || !feedbackPrompt || !feedbackThanks) return;
        const i18n = getMlbsI18n();
        const fallbackContact = i18n.locale === 'en' ? '/en/contact' : '/kontak';
        const contactUrl = feedbackRoot.getAttribute('data-contact-url') || fallbackContact;
        feedbackPrompt.hidden = true;
        feedbackThanks.hidden = false;
        if (vote === 'yes') {
            feedbackThanks.textContent = i18n.feedbackThanks || 'Terima kasih atas masukan Anda! Senang panduan ini dapat membantu.';
        } else {
            const prefix = i18n.feedbackNoPrefix || 'Terima kasih atas masukannya. Masih mengalami kendala?';
            const linkLabel = i18n.feedbackSupportLink || 'Hubungi tim teknis kami';
            const suffix = i18n.feedbackNoSuffix || 'untuk bantuan langsung.';
            feedbackThanks.innerHTML = `${escapeHtml(prefix)} <a href="${escapeHtml(contactUrl)}">${escapeHtml(linkLabel)}</a> ${escapeHtml(suffix)}`;
        }
    }

    function syncFeedbackWidget(post) {
        if (!feedbackRoot || !feedbackPrompt || !feedbackThanks || !post) return;
        let saved = null;
        try {
            saved = localStorage.getItem(`mlbs_guide_feedback_${post.id}`);
        } catch {
            saved = null;
        }
        if (saved === 'yes' || saved === 'no') {
            renderFeedbackResult(saved);
        } else {
            feedbackPrompt.hidden = false;
            feedbackThanks.hidden = true;
            feedbackThanks.textContent = '';
        }
    }

    if (feedbackRoot && !feedbackRoot.dataset.bound) {
        feedbackRoot.dataset.bound = '1';
        feedbackRoot.querySelectorAll('[data-feedback-vote]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const vote = btn.getAttribute('data-feedback-vote');
                if (!vote) return;
                const activeSlug = lastOpenedPostId || initialActiveSlug || '';
                if (activeSlug) {
                    try {
                        localStorage.setItem(`mlbs_guide_feedback_${activeSlug}`, vote);
                    } catch {
                        // Ignore storage quota errors
                    }
                }
                renderFeedbackResult(vote);
            });
        });
    }

    function enhanceReaderBlocks(post) {
        if (!readerBody) return;

        // 1. Interactive checklist clicking
        readerBody.querySelectorAll('.arc-checklist-item').forEach((item) => {
            item.style.cursor = 'pointer';
            item.addEventListener('click', () => {
                const isChecked = item.getAttribute('data-checked') === 'true';
                item.setAttribute('data-checked', isChecked ? 'false' : 'true');
            });
        });

        // 2. 1-Click Copy Button on <pre> code blocks
        readerBody.querySelectorAll('pre').forEach((pre) => {
            if (pre.parentElement && pre.parentElement.classList.contains('arc-code-block-wrap')) return;
            const wrap = document.createElement('div');
            wrap.className = 'arc-code-block-wrap';
            pre.parentNode.insertBefore(wrap, pre);
            wrap.appendChild(pre);

            const copyI18n = getMlbsI18n();
            const copyLabel = copyI18n.copyBtn || 'Salin';
            const copiedLabel = copyI18n.copiedBtn || '✓ Tersalin';
            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'arc-code-copy-btn';
            copyBtn.setAttribute('aria-label', copyI18n.copyCodeAria || 'Salin kode');
            copyBtn.textContent = copyLabel;
            copyBtn.addEventListener('click', () => {
                const codeText = pre.querySelector('code')?.textContent ?? pre.textContent ?? '';
                copyTextToClipboard(codeText, () => {
                    copyBtn.classList.add('is-copied');
                    copyBtn.textContent = copiedLabel;
                    setTimeout(() => {
                        copyBtn.classList.remove('is-copied');
                        copyBtn.textContent = copyLabel;
                    }, 2000);
                });
            });
            wrap.appendChild(copyBtn);
        });

        // 3. Heading hover copy-link anchor (#)
        readerBody.querySelectorAll('h2[id], h3[id], h4[id]').forEach((h) => {
            if (h.querySelector('.arc-heading-anchor')) return;
            const anchorI18n = getMlbsI18n();
            const anchorBtn = document.createElement('button');
            anchorBtn.type = 'button';
            anchorBtn.className = 'arc-heading-anchor';
            anchorBtn.setAttribute('aria-label', anchorI18n.copySectionAria || 'Salin tautan bagian ini');
            anchorBtn.setAttribute('title', anchorI18n.copySectionAria || 'Salin tautan bagian ini');
            anchorBtn.textContent = '#';
            anchorBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const fullUrl = `${resolvePostUrl(post)}#${h.id}`;
                try {
                    history.replaceState(history.state, '', `#${h.id}`);
                } catch {
                    // Ignore replaceState restrictions
                }
                setActiveTocLink(h.id);
                copyTextToClipboard(fullUrl, () => {
                    anchorBtn.classList.add('is-copied');
                    anchorBtn.textContent = '✓';
                    setTimeout(() => {
                        anchorBtn.classList.remove('is-copied');
                        anchorBtn.textContent = '#';
                    }, 1800);
                });
            });
            h.appendChild(anchorBtn);
        });

        // 4. Inline Image Lightbox Zoom
        readerBody.querySelectorAll('img').forEach((img) => {
            if (img.dataset.lightboxBound) return;
            img.dataset.lightboxBound = '1';
            img.setAttribute('tabindex', '0');
            img.addEventListener('click', () => openImageLightbox(img));
            img.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openImageLightbox(img);
                }
            });
        });
    }

    function teardownTocObservers() {
        if (tocRafId !== null) {
            cancelAnimationFrame(tocRafId);
            tocRafId = null;
        }
        if (tocTickTimeout !== null) {
            clearTimeout(tocTickTimeout);
            tocTickTimeout = null;
        }
        if (tocResizeObserver) {
            tocResizeObserver.disconnect();
            tocResizeObserver = null;
        }
        if (tocScrollHandler) {
            window.removeEventListener('scroll', tocScrollHandler);
            tocScrollHandler = null;
        }
        if (tocResizeHandler) {
            window.removeEventListener('resize', tocResizeHandler);
            tocResizeHandler = null;
        }
    }

    function applyActiveTocState(activeIdx) {
        if (!tocList) return;
        const links = Array.from(tocList.querySelectorAll('.arc-toc-link'));
        links.forEach((link, idx) => {
            const isActive = idx === activeIdx;
            const isRead = idx < activeIdx;
            const isUpcoming = idx > activeIdx;
            link.classList.toggle('is-active', isActive);
            link.classList.toggle('is-read', isRead);
            link.classList.toggle('is-upcoming', isUpcoming);
            if (isActive) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function setActiveTocLink(targetId) {
        if (!tocList) return;
        const idx = tocState.items.findIndex((item) => item.id === targetId);
        if (idx !== -1) {
            tocState.activeIndex = idx;
            applyActiveTocState(idx);
            if (tocState.anchorLengths[idx] !== undefined) {
                tocState.targetLen = tocState.anchorLengths[idx];
            }
        }
    }

    function buildBentRailPath(rowSpecs) {
        if (!rowSpecs.length) return '';
        const first = rowSpecs[0];
        const last = rowSpecs[rowSpecs.length - 1];
        const yStart = first.anchorY;
        const yEnd = Math.max(yStart + 12, last.anchorY);
        let d = `M ${first.x} ${yStart.toFixed(1)}`;

        for (let i = 0; i < rowSpecs.length - 1; i++) {
            const cur = rowSpecs[i];
            const nxt = rowSpecs[i + 1];
            if (cur.x !== nxt.x) {
                const seamY = (cur.bottom + nxt.top) * 0.5;
                const maxRoom = Math.max(3, Math.min(seamY - cur.anchorY, nxt.anchorY - seamY) - 1);
                const halfSpan = Math.min(8, maxRoom);
                const bendStart = seamY - halfSpan;
                const bendEnd = seamY + halfSpan;
                d += ` L ${cur.x} ${bendStart.toFixed(1)}`;
                d += ` C ${cur.x} ${seamY.toFixed(1)} ${nxt.x} ${seamY.toFixed(1)} ${nxt.x} ${bendEnd.toFixed(1)}`;
            }
        }

        d += ` L ${last.x} ${yEnd.toFixed(1)}`;
        return d;
    }

    function initTocScrollSpy(items, readMinutes) {
        teardownTocObservers();
        if (!items.length || !readerBody) return;

        const headings = items
            .map((item) => document.getElementById(item.id))
            .filter((el) => el && readerBody.contains(el));

        if (!headings.length) return;

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const tocOffset = 92;

        tocState.items = items;
        tocState.headings = headings;
        tocState.readMinutes = Math.max(1, Number(readMinutes) || 1);
        tocState.activeIndex = -1;
        tocState.lastTimeText = '';

        const updateTimeLeftDisplay = (overallPct) => {
            if (!tocTimeLeft) return;
            const tocI18n = getMlbsI18n();
            const finished = overallPct >= 0.96;
            const minsLeft = Math.max(1, Math.ceil(tocState.readMinutes * (1 - overallPct)));
            const key = finished ? 'finished' : `${minsLeft} ${tocI18n.minLeftSuffix || 'mnt tersisa'}`;
            if (key === tocState.lastTimeText) return;
            const hadPrev = tocState.lastTimeText !== '';
            tocState.lastTimeText = key;

            const applyText = () => {
                if (finished) {
                    tocTimeLeft.setAttribute('data-state', 'finished');
                    tocTimeLeft.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg><span>${escapeHtml(tocI18n.doneLabel || 'Selesai')}</span>`;
                } else {
                    tocTimeLeft.setAttribute('data-state', 'reading');
                    tocTimeLeft.textContent = key;
                }
            };

            if (hadPrev && !prefersReduced) {
                if (tocTickTimeout !== null) clearTimeout(tocTickTimeout);
                tocTimeLeft.classList.add('is-ticking');
                tocTickTimeout = setTimeout(() => {
                    applyText();
                    requestAnimationFrame(() => tocTimeLeft.classList.remove('is-ticking'));
                }, 110);
            } else {
                tocTimeLeft.classList.remove('is-ticking');
                applyText();
            }
        };

        const measureHeadingTops = () => {
            tocState.headingTops = headings.map((el) => el.getBoundingClientRect().top + window.scrollY);
            const bodyRect = readerBody.getBoundingClientRect();
            tocState.articleBottomY = bodyRect.bottom + window.scrollY;
        };

        const measureRailGeometry = () => {
            if (!tocList || !tocSvg || !tocTrack || !tocFill || !tocMarker) return;
            if (tocList.offsetHeight === 0) return;

            const listItems = Array.from(tocList.querySelectorAll('.arc-toc-item'));
            if (!listItems.length) return;

            const laneX = (depth) => 6 + Math.max(0, Math.min(2, depth)) * 12;
            const rowSpecs = listItems.map((li) => {
                const depth = parseInt(li.getAttribute('data-depth') || '0', 10);
                return {
                    top: li.offsetTop,
                    bottom: li.offsetTop + li.offsetHeight,
                    anchorY: li.offsetTop + Math.min(li.offsetHeight * 0.5, 14.5),
                    x: laneX(depth),
                };
            });

            const totalH = Math.ceil(tocList.offsetHeight);
            const d = buildBentRailPath(rowSpecs);
            if (!d) return;

            tocSvg.setAttribute('height', String(totalH));
            tocSvg.setAttribute('viewBox', `0 0 38 ${totalH}`);
            tocTrack.setAttribute('d', d);
            tocFill.setAttribute('d', d);

            let totalLen = 0;
            try {
                totalLen = tocFill.getTotalLength();
            } catch {
                totalLen = 0;
            }

            if (totalLen <= 0) return;

            tocState.totalPathLen = totalLen;
            tocFill.style.strokeDasharray = `${totalLen} ${totalLen}`;

            // Map each heading row's first-line anchorY to exact path length via monotonic binary search
            tocState.anchorLengths = rowSpecs.map((row, idx) => {
                if (idx === 0) return 0;
                if (idx === rowSpecs.length - 1) return totalLen;
                let lo = 0;
                let hi = totalLen;
                for (let step = 0; step < 14; step++) {
                    const mid = (lo + hi) * 0.5;
                    const pt = tocFill.getPointAtLength(mid);
                    if (pt.y < row.anchorY) {
                        lo = mid;
                    } else {
                        hi = mid;
                    }
                }
                return (lo + hi) * 0.5;
            });
        };

        const renderSvgFrame = (len) => {
            if (!tocFill || !tocMarker || tocState.totalPathLen <= 0) return;
            const clamped = Math.max(0, Math.min(tocState.totalPathLen, len));
            tocFill.style.strokeDashoffset = String(Math.max(0, tocState.totalPathLen - clamped));
            try {
                const pt = tocFill.getPointAtLength(clamped);
                const cx = pt.x.toFixed(1);
                const cy = pt.y.toFixed(1);
                tocMarker.setAttribute('cx', cx);
                tocMarker.setAttribute('cy', cy);
                tocMarker.style.opacity = '1';
                if (tocMarkerHalo) {
                    tocMarkerHalo.setAttribute('cx', cx);
                    tocMarkerHalo.setAttribute('cy', cy);
                    tocMarkerHalo.style.opacity = '1';
                }
            } catch {
                // Ignore SVG point lookup issues in detached DOM states
            }
        };

        const runDampedRaf = () => {
            const diff = tocState.targetLen - tocState.renderedLen;
            if (prefersReduced || Math.abs(diff) < 0.35) {
                tocState.renderedLen = tocState.targetLen;
                renderSvgFrame(tocState.renderedLen);
                tocRafId = null;
                return;
            }
            tocState.renderedLen += diff * 0.20;
            renderSvgFrame(tocState.renderedLen);
            tocRafId = requestAnimationFrame(runDampedRaf);
        };

        const computeScrollReadingState = () => {
            const tops = tocState.headingTops;
            if (!tops.length) return;

            const scrollY = window.scrollY;
            const firstTop = tops[0];
            const articleEndY = Math.max(tops[tops.length - 1] + 120, tocState.articleBottomY);
            const effectiveBottomReach = scrollY + window.innerHeight - 36;
            const endBlend = Math.max(0, Math.min(1, (effectiveBottomReach - (articleEndY - 220)) / 220));
            const readingY = (scrollY + tocOffset) * (1 - endBlend) + effectiveBottomReach * endBlend;

            let secIdx = 0;
            let secFrac = 0;

            if (readingY <= firstTop) {
                secIdx = 0;
                secFrac = 0;
            } else if (readingY >= articleEndY) {
                secIdx = tops.length - 1;
                secFrac = 1;
            } else {
                for (let i = 0; i < tops.length; i++) {
                    const nextBoundary = (i < tops.length - 1) ? tops[i + 1] : articleEndY;
                    if (readingY >= tops[i] && readingY < nextBoundary) {
                        secIdx = i;
                        secFrac = Math.max(0, Math.min(1, (readingY - tops[i]) / Math.max(1, nextBoundary - tops[i])));
                        break;
                    }
                    secIdx = i;
                    secFrac = 1;
                }
            }

            if (secIdx !== tocState.activeIndex) {
                tocState.activeIndex = secIdx;
                applyActiveTocState(secIdx);
            }

            const overallPct = Math.max(0, Math.min(1, (secIdx + secFrac) / Math.max(1, tops.length)));
            updateTimeLeftDisplay(overallPct);

            if (tocState.totalPathLen > 0 && tocState.anchorLengths.length === tops.length) {
                const startLen = tocState.anchorLengths[secIdx];
                const endLen = (secIdx < tops.length - 1)
                    ? tocState.anchorLengths[secIdx + 1]
                    : tocState.totalPathLen;
                tocState.targetLen = startLen + (endLen - startLen) * secFrac;
                if (tocRafId === null) {
                    tocRafId = requestAnimationFrame(runDampedRaf);
                }
            }
        };

        tocState.measureRail = measureRailGeometry;
        tocState.syncTarget = computeScrollReadingState;
        tocState.snapToCurrent = () => {
            measureHeadingTops();
            measureRailGeometry();
            computeScrollReadingState();
            tocState.renderedLen = tocState.targetLen;
            renderSvgFrame(tocState.renderedLen);
        };

        tocState.snapToCurrent();
        requestAnimationFrame(() => tocState.snapToCurrent());

        tocScrollHandler = () => {
            computeScrollReadingState();
        };
        window.addEventListener('scroll', tocScrollHandler, { passive: true });

        tocResizeHandler = () => {
            tocState.snapToCurrent();
        };
        window.addEventListener('resize', tocResizeHandler, { passive: true });

        if ('ResizeObserver' in window) {
            tocResizeObserver = new ResizeObserver(() => {
                measureHeadingTops();
                measureRailGeometry();
                computeScrollReadingState();
            });
            tocResizeObserver.observe(readerBody);
            const readerMain = readerEl.querySelector('.arc-blog-reader-main');
            if (readerMain) tocResizeObserver.observe(readerMain);
            if (tocList) tocResizeObserver.observe(tocList);
        }
        if (readerImg && !readerImg.complete) {
            readerImg.addEventListener('load', () => tocState.snapToCurrent(), { once: true });
        }
    }

    function extractDomFallbackToc() {
        if (!readerBody) return [];
        const nodes = Array.from(readerBody.querySelectorAll('h2[id], h3[id], h4[id]'))
            .filter((el) => el.textContent.trim() !== '');
        if (nodes.length < 2) return [];
        const levels = nodes.map((el) => parseInt(el.tagName.slice(1), 10));
        const minLevel = Math.min(...levels);
        return nodes.map((el, idx) => ({
            id: el.id,
            text: el.textContent.trim().replace(/\s+/g, ' '),
            level: levels[idx],
            depth: Math.max(0, Math.min(2, levels[idx] - minLevel)),
        }));
    }

    function renderToc(post) {
        if (!tocAside || !tocList) return;
        const rawItems = Array.isArray(post.toc) && post.toc.length > 0 ? post.toc : extractDomFallbackToc();
        const readMins = Math.max(1, Number(post.readTime) || 1);
        tocAside.setAttribute('data-read-time', String(readMins));

        if (rawItems.length < 2) {
            teardownTocObservers();
            readerEl.classList.remove('has-toc');
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            tocList.innerHTML = '';
            if (tocMarker) tocMarker.style.opacity = '0';
            if (tocMarkerHalo) tocMarkerHalo.style.opacity = '0';
            if (tocTrack) tocTrack.setAttribute('d', '');
            if (tocFill) tocFill.setAttribute('d', '');
            return;
        }

        readerEl.classList.add('has-toc');
        tocAside.style.display = '';
        tocAside.classList.remove('is-open');
        if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');

        if (tocTimeLeft) {
            tocTimeLeft.setAttribute('data-state', 'reading');
            tocTimeLeft.textContent = `${readMins} ${getMlbsI18n().minLeftSuffix || 'mnt tersisa'}`;
        }

        tocList.innerHTML = rawItems.map((item, idx) => {
            const depth = Math.max(0, Math.min(2, Number(item.depth) || 0));
            return `
                <li class="arc-toc-item arc-toc-depth-${depth}" data-depth="${depth}">
                    <a class="arc-toc-link ${idx === 0 ? 'is-active' : 'is-upcoming'}"
                       href="#${escapeHtml(item.id)}"
                       data-toc-target="${escapeHtml(item.id)}"${idx === 0 ? ' aria-current="location"' : ''}>${escapeHtml(item.text)}</a>
                </li>
            `;
        }).join('');

        initTocScrollSpy(rawItems, readMins);
    }

    function closeReader({ pushUrl = true } = {}) {
        teardownTocObservers();
        readerEl.classList.remove('has-toc');
        if (tocAside) {
            tocAside.style.display = 'none';
            tocAside.classList.remove('is-open');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
        }
        if (tocMarker) tocMarker.style.opacity = '0';
        if (tocMarkerHalo) tocMarkerHalo.style.opacity = '0';

        readerEl.style.display = 'none';
        indexEl.style.display = 'grid';
        if (relatedSection) {
            relatedSection.style.display = 'none';
        }
        if (troubleshootingSection) {
            troubleshootingSection.style.display = 'block';
        }

        document.title = defaultDocsTitle;
        syncRouteLocalization(null);

        updateRelatedPosts(null);

        if (pushUrl) {
            try {
                history.pushState({ guideSlug: null }, '', docsBasePath);
            } catch {
                if (window.location.hash) {
                    history.pushState(null, '', window.location.pathname + window.location.search);
                }
            }
        }

        if (lastOpenedPostId) {
            const card = root.querySelector(`[data-post-id="${CSS.escape(lastOpenedPostId)}"]`);
            lastOpenedPostId = null;
            if (card) {
                card.focus({ preventScroll: true });
                card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }

    function updateShareButtons(post) {
        if (!shareBtns.length) return;
        const postUrl = resolvePostUrl(post);
        const postTitle = post.title;

        shareBtns.forEach((btn) => {
            btn.setAttribute('data-url', postUrl);
            btn.setAttribute('data-title', postTitle);
        });
    }

    function updateAdjacentNav(post) {
        const currentIndex = posts.findIndex(p => p.id === post.id);
        const prevPost = (currentIndex > 0) ? posts[currentIndex - 1] : null;
        const nextPost = (currentIndex !== -1 && currentIndex < posts.length - 1) ? posts[currentIndex + 1] : null;

        const navI18n = getMlbsI18n();
        const minReadSuffix = navI18n.minRead || 'min baca';
        if (adjacentPrev) {
            const titleEl = adjacentPrev.querySelector('.arc-adjacent-title');
            const metaEl = adjacentPrev.querySelector('.arc-adjacent-meta');
            if (prevPost) {
                adjacentPrev.classList.remove('arc-adjacent-disabled');
                adjacentPrev.setAttribute('data-post-id', prevPost.id);
                adjacentPrev.href = prevPost.url || `${docsBaseUrl}/${encodeURIComponent(prevPost.id)}`;
                if (titleEl) titleEl.textContent = prevPost.title;
                if (metaEl) metaEl.textContent = `${prevPost.category} · ${prevPost.readTime} ${minReadSuffix}`;
            } else {
                adjacentPrev.classList.add('arc-adjacent-disabled');
                adjacentPrev.removeAttribute('data-post-id');
                adjacentPrev.href = '#';
                if (titleEl) titleEl.textContent = navI18n.noPrevGuide || 'Tidak ada panduan sebelumnya';
                if (metaEl) metaEl.textContent = '';
            }
        }

        if (adjacentNext) {
            const titleEl = adjacentNext.querySelector('.arc-adjacent-title');
            const metaEl = adjacentNext.querySelector('.arc-adjacent-meta');
            if (nextPost) {
                adjacentNext.classList.remove('arc-adjacent-disabled');
                adjacentNext.setAttribute('data-post-id', nextPost.id);
                adjacentNext.href = nextPost.url || `${docsBaseUrl}/${encodeURIComponent(nextPost.id)}`;
                if (titleEl) titleEl.textContent = nextPost.title;
                if (metaEl) metaEl.textContent = `${nextPost.category} · ${nextPost.readTime} ${minReadSuffix}`;
            } else {
                adjacentNext.classList.add('arc-adjacent-disabled');
                adjacentNext.removeAttribute('data-post-id');
                adjacentNext.href = '#';
                if (titleEl) titleEl.textContent = navI18n.noNextGuide || 'Tidak ada panduan berikutnya';
                if (metaEl) metaEl.textContent = '';
            }
        }
    }

    function updateRelatedPosts(post) {
        if (!relatedSection || !relatedGrid) return;
        const relI18n = getMlbsI18n();

        let related = [];
        if (post) {
            const otherPosts = posts.filter(p => p.id !== post.id);
            const sameCat = otherPosts.filter(p => p.category.toLowerCase() === post.category.toLowerCase());
            const otherCat = otherPosts.filter(p => p.category.toLowerCase() !== post.category.toLowerCase());
            related = [...sameCat, ...otherCat].slice(0, 3);

            if (relatedHeading) relatedHeading.textContent = relI18n.relatedHeading || 'Panduan Terkait';
            if (relatedBadge) relatedBadge.textContent = relI18n.relatedBadge || 'Rekomendasi Terkait';
            if (relatedDesc) relatedDesc.textContent = (relI18n.relatedDescTpl || 'Pelajari topik dan panduan lainnya seputar :category serta optimasi MultiBasa.').replace(':category', post.category);
        } else {
            related = posts.slice(0, 3);
            if (relatedHeading) relatedHeading.textContent = relI18n.recHeading || 'Panduan Pilihan & Rekomendasi';
            if (relatedBadge) relatedBadge.textContent = relI18n.recBadge || 'Topik Pilihan';
            if (relatedDesc) relatedDesc.textContent = relI18n.recDesc || 'Pelajari dokumentasi teknis pilihan dari tim pengembang MultiBasa.';
        }

        if (related.length > 0) {
            relatedGrid.innerHTML = related.map(p => renderCardHtml(p, false)).join('');
        } else {
            relatedGrid.innerHTML = `<p class="text-sm text-slate-500 col-span-3">${escapeHtml(relI18n.noRelatedGuides || 'Belum ada panduan terkait lainnya.')}</p>`;
        }
    }

    // Filter Buttons click
    filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            filterButtons.forEach(b => {
                b.setAttribute('aria-pressed', 'false');
            });
            btn.setAttribute('aria-pressed', 'true');
            isAllCategory = isAllFilterElement(btn);
            currentCategory = btn.getAttribute('data-category') || resolveAllCategoryLabel();
            currentPage = 1;
            updateView();
        });
    });

    // Pagination Steps
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            if (currentPage > 1) {
                currentPage--;
                updateView();
                root.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            currentPage++;
            updateView();
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    // Back links, adjacent guide cards, and related guide cards use native <a href="..."> navigation.

    // Social Share buttons
    shareBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const platform = btn.getAttribute('data-platform');
            const url = btn.getAttribute('data-url') || window.location.href;
            const title = btn.getAttribute('data-title') || document.title;

            if (platform === 'whatsapp') {
                window.open(`https://api.whatsapp.com/send?text=${encodeURIComponent(title + ' - ' + url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'x') {
                window.open(`https://twitter.com/intent/tweet?text=${encodeURIComponent(title)}&url=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'facebook') {
                window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'linkedin') {
                window.open(`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'telegram') {
                window.open(`https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`, '_blank', 'noopener,noreferrer');
            } else if (platform === 'copy') {
                const shareI18n = getMlbsI18n();
                const copyTextEl = btn.querySelector('.arc-share-copy-text');
                const origText = copyTextEl ? copyTextEl.textContent : (shareI18n.copyLinkBtn || 'Salin Tautan');
                copyTextToClipboard(url, () => {
                    btn.classList.add('arc-share-copied');
                    if (copyTextEl) copyTextEl.textContent = shareI18n.copiedLinkBtn || '✓ Tersalin!';
                    setTimeout(() => {
                        btn.classList.remove('arc-share-copied');
                        if (copyTextEl) copyTextEl.textContent = origText;
                    }, 2000);
                });
            }
        });
    });

    // Adjacent Nav and Related Guide cards navigate directly via their native <a href="..."> URLs.

    // Auto TOC mobile collapsible toggle (re-measures SVG bent rail when expanded)
    if (tocToggle && tocAside) {
        tocToggle.addEventListener('click', () => {
            if (window.innerWidth >= 1080) return;
            const willOpen = !tocAside.classList.contains('is-open');
            tocAside.classList.toggle('is-open', willOpen);
            tocToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                requestAnimationFrame(() => tocState.snapToCurrent());
            }
        });
    }

    // Auto TOC smooth anchor scroll + history.replaceState + accessible focus + mobile auto-close
    if (tocList) {
        tocList.addEventListener('click', (e) => {
            const link = e.target.closest('.arc-toc-link');
            if (!link || !tocList.contains(link)) return;
            const targetId = link.getAttribute('data-toc-target');
            if (!targetId) return;
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            e.preventDefault();
            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            targetEl.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'start' });
            setActiveTocLink(targetId);

            if (!targetEl.hasAttribute('tabindex')) {
                targetEl.setAttribute('tabindex', '-1');
            }
            targetEl.focus({ preventScroll: true });

            try {
                history.replaceState(history.state, '', `#${targetId}`);
            } catch {
                // Ignore replaceState failures in restricted contexts
            }

            if (window.innerWidth < 1080 && tocAside) {
                tocAside.classList.remove('is-open');
                if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            }
        });

        tocList.addEventListener('keydown', (e) => {
            const links = Array.from(tocList.querySelectorAll('.arc-toc-link'));
            if (!links.length) return;
            const idx = links.indexOf(document.activeElement);
            if (idx === -1) return;

            let nextIdx = -1;
            if (e.key === 'ArrowDown') {
                nextIdx = (idx + 1) % links.length;
            } else if (e.key === 'ArrowUp') {
                nextIdx = (idx - 1 + links.length) % links.length;
            } else if (e.key === 'Home') {
                nextIdx = 0;
            } else if (e.key === 'End') {
                nextIdx = links.length - 1;
            }

            if (nextIdx !== -1) {
                e.preventDefault();
                links[nextIdx].focus();
            }
        });
    }

    // Handle initial path/hash routing & popstate (supporting #section-anchor deep links across all locales & Unicode slugs)
    function safeDecodePath(val) {
        try {
            return decodeURIComponent(val);
        } catch {
            return val;
        }
    }

    function resolveCurrentSlugFromUrl() {
        const cleanPath = safeDecodePath(window.location.pathname).replace(/\/+$/, '');
        const normBase = safeDecodePath(docsBasePath).replace(/\/+$/, '');
        if (normBase && cleanPath.toLowerCase().startsWith(normBase.toLowerCase() + '/')) {
            const remainder = cleanPath.slice(normBase.length + 1);
            if (remainder && !remainder.includes('/')) {
                return remainder;
            }
        }

        const match = cleanPath.match(/\/(?:panduan|en\/docs|docs)\/([^/?#]+)$/i);
        if (match && match[1]) return match[1];

        const hash = safeDecodePath(window.location.hash.replace(/^#/, '')).trim();
        if (hash && posts.some(p => p.id === hash)) return hash;

        return '';
    }

    function checkRoute({ initial = false } = {}) {
        const slug = (initial && initialActiveSlug) ? initialActiveSlug : resolveCurrentSlugFromUrl();
        if (slug) {
            const match = posts.find(p => p.id === slug);
            if (match) {
                const alreadyOpen = readerEl.style.display === 'grid' && lastOpenedPostId === match.id;
                if (!alreadyOpen) {
                    openReader(match.id, { pushUrl: false, scroll: !initial, focusBack: !initial });
                }
                const hash = window.location.hash.replace(/^#/, '').trim();
                if (hash && hash !== match.id) {
                    const targetEl = document.getElementById(hash);
                    if (targetEl) {
                        requestAnimationFrame(() => {
                            targetEl.scrollIntoView({ behavior: initial ? 'auto' : 'smooth', block: 'start' });
                            setActiveTocLink(hash);
                        });
                    }
                }
                return;
            }
        }
        if (readerEl.style.display === 'grid') {
            closeReader({ pushUrl: false });
        }
    }

    if (indexEl && !readerEl) {
        updateView();
    } else if (readerEl) {
        const activeSlug = initialActiveSlug || resolveCurrentSlugFromUrl();
        const readMins = Math.max(1, parseInt(tocAside?.getAttribute('data-read-time') || '1', 10) || 1);
        const activePost = {
            id: activeSlug,
            url: window.location.href.split('#')[0],
            title: readerTitle ? readerTitle.textContent.trim() : document.title,
            readTime: readMins,
        };
        lastOpenedPostId = activeSlug || null;
        syncFeedbackWidget(activePost);
        enhanceReaderBlocks(activePost);

        if (tocAside && tocList) {
            const domItems = extractDomFallbackToc();
            if (domItems.length >= 2) {
                initTocScrollSpy(domItems, readMins);
            }
        }

        const hash = safeDecodePath(window.location.hash.replace(/^#/, '')).trim();
        if (hash) {
            const targetEl = document.getElementById(hash);
            if (targetEl) {
                requestAnimationFrame(() => {
                    targetEl.scrollIntoView({ behavior: 'auto', block: 'start' });
                    setActiveTocLink(hash);
                });
            }
        }
    }
}

/**
 * Arc UI FAQ Section Block (@uiarc/faq-section)
 * Supports accordion, columns topic rail, and live search with text highlighting
 */
