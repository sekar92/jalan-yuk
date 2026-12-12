/**
 * Jalan Yuk! - Core Frontend Script
 * Handling: Maps Extractor, Leaflet Maps, Dynamic Filters, PWA Service Worker
 */

document.addEventListener('DOMContentLoaded', () => {
    initNavbarDropdowns();
    initDashboardDrawer();
    initAdminBulkTables();
    initExploreInfiniteScroll();
    initBackToTop();
    initCoordinateExtractor();
    initAiDescriptionGenerator();
    initDynamicMediaInputs();
    initSocialThumbnailFetcher();
    initShareAndLike();
    initPersonalStatusButtons();
    initReplyToggles();
    initFormSubmitFeedback();
    initSingleSpotMap();
    initMasterMap();
    initImagePreview();
    initGalleryUploads();
    initAjaxMediaDelete();
    initPhotoLightbox();
    initFeaturedCarousel();
    initBannerCascadingSelect();
    initCookieNotice();
    registerServiceWorker();
});

/* -------------------------------------------------------------
 * Navbar Dropdowns (Click Toggle, Keyboard Escape & Outside Click)
 * ------------------------------------------------------------- */
function initNavbarDropdowns() {
    const userBtn = document.getElementById('user-menu-btn');
    const userWrapper = document.getElementById('user-dropdown-wrapper');
    const adminBtn = document.getElementById('admin-menu-btn');
    const adminWrapper = document.getElementById('admin-dropdown-wrapper');

    function toggleMenu(wrapper, btn) {
        if (!wrapper || !btn) return;
        const isOpen = wrapper.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function closeAllMenus() {
        if (userWrapper) {
            userWrapper.classList.remove('is-open');
            userBtn?.setAttribute('aria-expanded', 'false');
        }
        if (adminWrapper) {
            adminWrapper.classList.remove('is-open');
            adminBtn?.setAttribute('aria-expanded', 'false');
        }
    }

    if (userBtn && userWrapper) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (adminWrapper) adminWrapper.classList.remove('is-open');
            toggleMenu(userWrapper, userBtn);
        });
    }

    if (adminBtn && adminWrapper) {
        adminBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (userWrapper) userWrapper.classList.remove('is-open');
            toggleMenu(adminWrapper, adminBtn);
        });
    }

    // Close when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.user-badge-menu') && !e.target.closest('.nav-dropdown')) {
            closeAllMenus();
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllMenus();
        }
    });
}

/* -------------------------------------------------------------
 * 0b. Mobile Dashboard Navigation Drawer (<dialog> + Swipe Close)
 * ------------------------------------------------------------- */
function initDashboardDrawer() {
    const drawer = document.getElementById('dashboard-mobile-drawer');
    if (!drawer) return;

    const scroller = drawer.querySelector('.dashboard-drawer-scroller');
    const sheet = drawer.querySelector('.dashboard-drawer-sheet');
    const closeBtn = document.getElementById('dashboard-drawer-close');
    const openBtns = document.querySelectorAll('[data-open-dashboard-drawer]');

    if (!scroller || !sheet || openBtns.length === 0) return;

    let hasEnteredView = false;
    const reducedMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const supportsInitialTarget = Boolean(window.CSS && CSS.supports && CSS.supports('scroll-initial-target', 'nearest'));
    const supportsScrollTimeline = Boolean(window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()'));

    const setExpanded = (expanded) => {
        openBtns.forEach((btn) => btn.setAttribute('aria-expanded', expanded ? 'true' : 'false'));
    };

    const updateBackdropFallback = () => {
        if (supportsScrollTimeline) return;
        const maxScroll = sheet.offsetWidth || 1;
        const progress = Math.min(1, Math.max(0, 1 - (scroller.scrollLeft / maxScroll)));
        drawer.style.setProperty('--drawer-backdrop', (0.5 * progress).toFixed(3));
    };

    if (!supportsScrollTimeline) {
        scroller.addEventListener('scroll', updateBackdropFallback, { passive: true });
    }

    const observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) {
                hasEnteredView = true;
            } else if (drawer.open && hasEnteredView) {
                hasEnteredView = false;
                drawer.close();
                setExpanded(false);
            }
        },
        { root: drawer, threshold: 0.02 }
    );
    observer.observe(sheet);

    const openDrawer = () => {
        if (drawer.open) return;
        hasEnteredView = false;
        drawer.showModal();
        setExpanded(true);

        if (reducedMotion()) {
            scroller.scrollTo({ left: 0, behavior: 'instant' });
            hasEnteredView = true;
            updateBackdropFallback();
            return;
        }

        if (!supportsInitialTarget) {
            scroller.scrollTo({ left: sheet.offsetWidth, behavior: 'instant' });
            updateBackdropFallback();
        }

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                scroller.scrollTo({ left: 0, behavior: 'smooth' });
            });
        });
    };

    const closeDrawer = () => {
        if (!drawer.open) return;
        if (!hasEnteredView || reducedMotion()) {
            hasEnteredView = false;
            drawer.close();
            setExpanded(false);
            return;
        }
        scroller.scrollTo({ left: sheet.offsetWidth, behavior: 'smooth' });
        setTimeout(() => {
            if (drawer.open && scroller.scrollLeft >= sheet.offsetWidth - 4) {
                hasEnteredView = false;
                drawer.close();
                setExpanded(false);
            }
        }, 450);
    };

    openBtns.forEach((btn) => {
        btn.addEventListener('click', openDrawer);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeDrawer);
    }

    drawer.addEventListener('click', (e) => {
        if (!sheet.contains(e.target)) {
            closeDrawer();
        }
    });

    drawer.addEventListener('cancel', (e) => {
        e.preventDefault();
        closeDrawer();
    });

    drawer.addEventListener('close', () => {
        hasEnteredView = false;
        setExpanded(false);
    });

    window.addEventListener('resize', () => {
        if (drawer.open && window.innerWidth >= 1024) {
            hasEnteredView = false;
            drawer.close();
            setExpanded(false);
        }
    });
}

/* -------------------------------------------------------------
 * 0c. Admin & Dashboard Bulk Table Selection + Actions
 * ------------------------------------------------------------- */
function initAdminBulkTables() {
    document.querySelectorAll('[data-bulk-table]').forEach((container) => {
        const selectAll = container.querySelector('[data-bulk-select-all]');
        const checkboxes = Array.from(container.querySelectorAll('[data-bulk-checkbox]'));
        const countEl = container.querySelector('[data-bulk-count]');
        const actionSelect = container.querySelector('[data-bulk-action-select]');
        const submitBtn = container.querySelector('[data-bulk-submit]');
        const bulkForm = container.querySelector('[data-bulk-form]');

        if (!bulkForm || checkboxes.length === 0) {
            if (selectAll) selectAll.disabled = true;
            return;
        }

        const syncState = () => {
            const checkedCount = checkboxes.filter((cb) => cb.checked).length;

            if (countEl) {
                countEl.textContent = String(checkedCount);
                countEl.classList.toggle('bg-blue-600', checkedCount > 0);
                countEl.classList.toggle('text-white', checkedCount > 0);
                countEl.classList.toggle('bg-slate-200', checkedCount === 0);
                countEl.classList.toggle('text-slate-700', checkedCount === 0);
            }

            if (selectAll) {
                selectAll.checked = checkedCount > 0 && checkedCount === checkboxes.length;
                selectAll.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
            }

            checkboxes.forEach((cb) => {
                const row = cb.closest('tr');
                if (row) {
                    row.classList.toggle('bg-blue-50/50', cb.checked);
                }
            });

            if (submitBtn) {
                const hasAction = !actionSelect || actionSelect.value !== '';
                submitBtn.disabled = !(checkedCount > 0 && hasAction);
            }
        };

        if (selectAll) {
            selectAll.addEventListener('change', () => {
                checkboxes.forEach((cb) => {
                    cb.checked = selectAll.checked;
                });
                syncState();
            });
        }

        checkboxes.forEach((cb) => {
            cb.addEventListener('change', syncState);
        });

        if (actionSelect) {
            actionSelect.addEventListener('change', syncState);
        }

        bulkForm.addEventListener('submit', (e) => {
            const checkedCount = checkboxes.filter((cb) => cb.checked).length;
            if (checkedCount === 0) {
                e.preventDefault();
                return;
            }
            if (actionSelect) {
                const selectedOpt = actionSelect.options[actionSelect.selectedIndex];
                const confirmMsg = selectedOpt ? selectedOpt.getAttribute('data-confirm') : '';
                if (confirmMsg && !window.confirm(`${confirmMsg} (${checkedCount} item dipilih)`)) {
                    e.preventDefault();
                }
            }
        });

        syncState();
    });
}

/* -------------------------------------------------------------
 * 0d. Jelajah Infinite Scroll & Back-to-Top Floating Icon
 * ------------------------------------------------------------- */
function initExploreInfiniteScroll() {
    const grid = document.getElementById('explore-locations-grid');
    const sentinel = document.getElementById('explore-scroll-sentinel');
    const loader = document.getElementById('explore-scroll-loader');
    const loadMoreBtn = document.getElementById('btn-explore-load-more');
    const doneEl = document.getElementById('explore-scroll-done');

    if (!grid || !sentinel) return;

    let currentPage = parseInt(grid.dataset.currentPage || '1', 10);
    const totalPages = parseInt(grid.dataset.totalPages || '1', 10);
    let isLoading = false;

    const loadNextPage = async () => {
        if (isLoading || currentPage >= totalPages) return;
        isLoading = true;
        if (loader) {
            loader.classList.remove('hidden');
            loader.classList.add('inline-flex');
        }
        if (loadMoreBtn) loadMoreBtn.classList.add('hidden');

        const nextPage = currentPage + 1;
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(nextPage));
        url.searchParams.set('partial', '1');

        try {
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data && data.success && data.html) {
                const temp = document.createElement('div');
                temp.innerHTML = data.html;
                while (temp.firstElementChild) {
                    grid.appendChild(temp.firstElementChild);
                }
                currentPage = data.current_page || nextPage;
                grid.dataset.currentPage = String(currentPage);

                if (!data.has_more || currentPage >= totalPages) {
                    sentinel.classList.add('hidden');
                    if (doneEl) doneEl.classList.remove('hidden');
                    observer.disconnect();
                } else if (loadMoreBtn) {
                    loadMoreBtn.classList.remove('hidden');
                }
            }
        } catch (err) {
            console.error('Failed to load more explore locations:', err);
            if (loadMoreBtn) loadMoreBtn.classList.remove('hidden');
        } finally {
            isLoading = false;
            if (loader) {
                loader.classList.add('hidden');
                loader.classList.remove('inline-flex');
            }
        }
    };

    const observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                loadNextPage();
            }
        },
        { rootMargin: '220px 0px' }
    );

    if (currentPage < totalPages) {
        observer.observe(sentinel);
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', loadNextPage);
    }
}

function initBackToTop() {
    const btn = document.getElementById('btn-back-to-top');
    if (!btn) return;

    const toggleVisibility = () => {
        const visible = window.scrollY > 280;
        btn.classList.toggle('opacity-100', visible);
        btn.classList.toggle('translate-y-0', visible);
        btn.classList.toggle('pointer-events-auto', visible);
        btn.classList.toggle('opacity-0', !visible);
        btn.classList.toggle('translate-y-3', !visible);
        btn.classList.toggle('pointer-events-none', !visible);
    };

    window.addEventListener('scroll', toggleVisibility, { passive: true });
    toggleVisibility();

    btn.addEventListener('click', () => {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    });
}

/* -------------------------------------------------------------
 * 1. Google Maps URL Coordinate Extractor (AJAX)
 * ------------------------------------------------------------- */
function initCoordinateExtractor() {
    const btn = document.getElementById('btn-extract-coords');
    const urlInput = document.getElementById('maps_url');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const spinner = document.getElementById('extract-spinner');
    const hint = document.getElementById('extract-status-hint');

    if (!btn || !urlInput) return;

    function cleanMapsInputValue(val) {
        const trimmed = val.trim();
        const match = trimmed.match(/https?:\/\/[^\s"'<>]+/i);
        return match ? match[0].replace(/[.,;)]+$/, '') : trimmed;
    }

    const pasteBtn = document.getElementById('btn-paste-maps');
    if (pasteBtn) {
        pasteBtn.addEventListener('click', async () => {
            try {
                if (!navigator.clipboard || !navigator.clipboard.readText) {
                    urlInput.focus();
                    if (hint) {
                        hint.textContent = 'Browser tidak mengizinkan akses clipboard otomatis. Silakan tempel manual (Ctrl+V / tahan lalu Tempel).';
                        hint.style.color = 'var(--warning-dark)';
                    }
                    return;
                }
                const clipText = await navigator.clipboard.readText();
                const cleaned = cleanMapsInputValue(clipText || '');
                if (!cleaned) {
                    if (hint) {
                        hint.textContent = 'Clipboard kosong. Salin link Google Maps terlebih dahulu.';
                        hint.style.color = 'var(--danger)';
                    }
                    return;
                }
                urlInput.value = cleaned;
                btn.click();
            } catch (err) {
                urlInput.focus();
                if (hint) {
                    hint.textContent = 'Izin clipboard ditolak browser. Silakan tempel manual ke kolom link.';
                    hint.style.color = 'var(--warning-dark)';
                }
            }
        });
    }

    urlInput.addEventListener('paste', () => {
        setTimeout(() => {
            const cleaned = cleanMapsInputValue(urlInput.value);
            if (cleaned && cleaned !== urlInput.value) {
                urlInput.value = cleaned;
            }
            if (cleaned && latInput && lngInput && !latInput.value && !lngInput.value) {
                btn.click();
            }
        }, 50);
    });

    btn.addEventListener('click', async () => {
        const url = cleanMapsInputValue(urlInput.value);
        if (url && url !== urlInput.value) {
            urlInput.value = url;
        }
        if (!url) {
            alert('Silakan masukkan link Google Maps terlebih dahulu.');
            urlInput.focus();
            return;
        }

        btn.disabled = true;
        if (spinner) spinner.classList.remove('icon-spin-hidden');
        if (hint) {
            hint.textContent = 'Mengekstrak koordinat dari URL...';
            hint.style.color = 'var(--primary)';
        }

        try {
            const formData = new FormData();
            formData.append('url', url);

            const res = await fetch('/api/extract-coords', {
                method: 'POST',
                body: formData
            });

            const data = await res.json();

            if (data.success && data.latitude !== null && data.longitude !== null) {
                if (latInput) latInput.value = data.latitude;
                if (lngInput) lngInput.value = data.longitude;

                const gRatingInput = document.getElementById('google_rating');
                const gReviewsInput = document.getElementById('google_reviews_count');
                const titleInput = document.getElementById('title');
                if (gRatingInput && data.google_rating !== null && data.google_rating !== undefined) {
                    gRatingInput.value = data.google_rating;
                }
                if (gReviewsInput && data.google_reviews_count !== null && data.google_reviews_count !== undefined) {
                    gReviewsInput.value = data.google_reviews_count;
                }
                if (titleInput && data.place_name && !titleInput.value.trim()) {
                    titleInput.value = data.place_name;
                }

                if (hint) {
                    const pInfo = data.place_name ? ` | 📍 ${data.place_name}` : '';
                    const gInfo = data.google_rating ? ` | Google Maps: ⭐ ${data.google_rating}` : '';
                    hint.textContent = `✓ Koordinat berhasil terdeteksi: ${data.latitude}, ${data.longitude}${pInfo}${gInfo}`;
                    hint.style.color = 'var(--success-dark)';
                }
            } else {
                if (hint) {
                    hint.textContent = data.error || 'Gagal mengekstrak koordinat otomatis. Silakan masukkan manual.';
                    hint.style.color = 'var(--danger)';
                }
            }
        } catch (err) {
            console.error('Error extracting coords:', err);
            if (hint) {
                hint.textContent = 'Terjadi kesalahan jaringan saat mengekstrak koordinat.';
                hint.style.color = 'var(--danger)';
            }
        } finally {
            btn.disabled = false;
            if (spinner) spinner.classList.add('icon-spin-hidden');
        }
    });
}

/* -------------------------------------------------------------
 * 1b. AI Description Generator (OpenAI-compatible / 9router)
 * ------------------------------------------------------------- */
function initAiDescriptionGenerator() {
    const btn = document.getElementById('btn-ai-generate-desc');
    const descInput = document.getElementById('description');
    const titleInput = document.getElementById('title');
    const categorySelect = document.getElementById('category_id');
    const gRatingInput = document.getElementById('google_rating');
    const notesInput = document.getElementById('personal_notes');
    const spinner = document.getElementById('ai-desc-spinner');
    const hint = document.getElementById('ai-desc-hint');

    if (!btn || !descInput) return;

    btn.addEventListener('click', async () => {
        const title = titleInput ? titleInput.value.trim() : '';
        if (!title) {
            if (hint) {
                hint.textContent = 'Isi Nama Tempat terlebih dahulu (atau paste link Google Maps) sebelum memakai AI.';
                hint.style.color = 'var(--danger)';
            }
            if (titleInput) titleInput.focus();
            return;
        }

        let categoryName = '';
        if (categorySelect && categorySelect.selectedIndex >= 0) {
            const opt = categorySelect.options[categorySelect.selectedIndex];
            if (opt && opt.value) {
                categoryName = opt.textContent.trim();
            }
        }

        btn.disabled = true;
        if (spinner) spinner.classList.remove('icon-spin-hidden');
        if (hint) {
            hint.textContent = '✨ Sedang menyusun deskripsi dengan AI...';
            hint.style.color = 'var(--primary)';
        }

        try {
            const fd = new FormData();
            fd.append('title', title);
            fd.append('category_name', categoryName);
            if (gRatingInput && gRatingInput.value) fd.append('google_rating', gRatingInput.value);
            if (notesInput && notesInput.value.trim()) fd.append('personal_notes', notesInput.value.trim());

            const res = await fetch('/api/generate-description', {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (res.ok && data && data.success && data.description) {
                descInput.value = data.description;
                descInput.focus();
                if (hint) {
                    hint.textContent = '✓ Deskripsi berhasil dibuat AI. Silakan tinjau atau sesuaikan sebelum menyimpan.';
                    hint.style.color = 'var(--success-dark)';
                }
            } else {
                if (hint) {
                    hint.textContent = (data && data.error) || 'Gagal membuat deskripsi dengan AI.';
                    hint.style.color = 'var(--danger)';
                }
            }
        } catch (err) {
            console.error('AI description error:', err);
            if (hint) {
                hint.textContent = 'Terjadi kesalahan jaringan saat menghubungi layanan AI.';
                hint.style.color = 'var(--danger)';
            }
        } finally {
            btn.disabled = false;
            if (spinner) spinner.classList.add('icon-spin-hidden');
        }
    });
}

/* -------------------------------------------------------------
 * 2. Dynamic Media Inputs (Create Form)
 * ------------------------------------------------------------- */
function initDynamicMediaInputs() {
    const btnAdd = document.getElementById('btn-add-media-input');
    const container = document.getElementById('media-inputs-container');

    if (!btnAdd || !container) return;

    btnAdd.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'media-input-row';
        row.style.display = 'flex';
        row.style.gap = '0.5rem';
        row.style.marginTop = '0.5rem';

        row.innerHTML = `
            <input type="url" name="media_urls[]" class="form-control social-media-url-input" placeholder="https://www.tiktok.com/@... atau https://youtu.be/... atau Instagram">
            <button type="button" class="btn btn-outline btn-sm btn-remove-media" style="color: var(--danger);">&times;</button>
        `;

        row.querySelector('.btn-remove-media').addEventListener('click', () => {
            row.remove();
        });

        container.appendChild(row);
    });
}

/* -------------------------------------------------------------
 * 2a. Auto-Fetch Social Media Thumbnail (YouTube / TikTok / IG)
 * ------------------------------------------------------------- */
function initSocialThumbnailFetcher() {
    const previewBox = document.getElementById('social-thumb-preview');
    const hiddenThumbInput = document.getElementById('social_thumbnail_url');
    if (!previewBox || !hiddenThumbInput) return;

    let lastCheckedUrl = '';

    async function tryFetchThumb(url) {
        const clean = (url || '').trim();
        if (!clean || clean === lastCheckedUrl || !/^https?:\/\//i.test(clean)) return;
        lastCheckedUrl = clean;

        previewBox.innerHTML = '<span class="text-xs text-blue-600">Mengambil thumbnail otomatis dari tautan media sosial...</span>';
        try {
            const fd = new FormData();
            fd.append('url', clean);
            const res = await fetch('/api/fetch-thumbnail', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success && data.thumbnail_url) {
                hiddenThumbInput.value = data.thumbnail_url;
                previewBox.innerHTML = `
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white border border-emerald-200">
                        <img src="${escapeHtml(data.thumbnail_url)}" alt="Thumbnail Sosmed" class="w-16 h-16 rounded-lg object-cover shrink-0">
                        <div class="text-xs">
                            <div class="font-bold text-emerald-700">✓ Thumbnail ${escapeHtml(data.media_type)} berhasil diambil otomatis!</div>
                            <div class="text-slate-500">Anda tidak perlu mengunggah foto sampul manual.</div>
                        </div>
                    </div>
                `;
            } else {
                previewBox.innerHTML = '';
            }
        } catch (err) {
            previewBox.innerHTML = '';
        }
    }

    document.addEventListener('change', (e) => {
        if (e.target && e.target.classList && e.target.classList.contains('social-media-url-input')) {
            tryFetchThumb(e.target.value);
        }
    });

    document.addEventListener('paste', (e) => {
        if (e.target && e.target.classList && e.target.classList.contains('social-media-url-input')) {
            setTimeout(() => tryFetchThumb(e.target.value), 100);
        }
    });
}

/* -------------------------------------------------------------
 * 2b. Share Link / Blog Embed & Interactive Love Toggle
 * ------------------------------------------------------------- */
function initShareAndLike() {
    // Copy Link & Copy Blog Embed HTML buttons
    document.querySelectorAll('.btn-copy-text').forEach(btn => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-copy') || '';
            const original = btn.innerHTML;
            try {
                await navigator.clipboard.writeText(text);
                btn.textContent = '✓ Tersalin!';
                setTimeout(() => { btn.innerHTML = original; }, 2000);
            } catch (err) {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                btn.textContent = '✓ Tersalin!';
                setTimeout(() => { btn.innerHTML = original; }, 2000);
            }
        });
    });

    // Native Web Share API on mobile devices
    const nativeShareBtn = document.getElementById('btn-native-share');
    if (nativeShareBtn && navigator.share) {
        nativeShareBtn.classList.remove('hidden');
        nativeShareBtn.addEventListener('click', () => {
            navigator.share({
                title: nativeShareBtn.dataset.title || 'Jalan Yuk!',
                text: `Cek rekomendasi tempat ini di Jalan Yuk!: ${nativeShareBtn.dataset.title || ''}`,
                url: nativeShareBtn.dataset.url || window.location.href
            }).catch(() => {});
        });
    }

    // AJAX Love Toggle
    const likeForm = document.getElementById('like-location-form');
    const likeBtn = document.getElementById('btn-like-location');
    if (likeForm && likeBtn) {
        likeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            likeBtn.disabled = true;
            try {
                const res = await fetch(likeForm.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (res.status === 401) {
                    let loginUrl = '/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    try {
                        const errData = await res.json();
                        if (errData && errData.login_url) loginUrl = errData.login_url;
                    } catch (_) {}
                    window.location.href = loginUrl;
                    return;
                }
                const data = await res.json();
                if (data.success) {
                    const heart = document.getElementById('like-heart-icon');
                    const countEl = document.getElementById('like-count-value');
                    if (heart) heart.textContent = data.liked ? '❤️' : '🤍';
                    if (countEl) countEl.textContent = data.count;
                    likeBtn.dataset.liked = data.liked ? '1' : '0';
                    likeBtn.classList.toggle('bg-rose-50', data.liked);
                    likeBtn.classList.toggle('text-rose-600', data.liked);
                    likeBtn.classList.toggle('border-rose-200', data.liked);
                    likeBtn.classList.toggle('bg-white', !data.liked);
                    likeBtn.classList.toggle('text-slate-600', !data.liked);
                    likeBtn.classList.toggle('border-slate-200', !data.liked);
                }
            } catch (err) {
                likeForm.submit();
            } finally {
                likeBtn.disabled = false;
            }
        });
    }
}

/* -------------------------------------------------------------
 * 2b-2. Personal Location Status Toggles (Wishlist / Visited / Favorite / Recommend)
 * ------------------------------------------------------------- */
function initPersonalStatusButtons() {
    const bar = document.getElementById('personal-status-bar');
    if (!bar) return;

    const locationId = bar.dataset.locationId;
    const buttons = Array.from(bar.querySelectorAll('[data-personal-status-btn]'));
    const recCountEl = document.getElementById('rec-count-value');
    if (!locationId || buttons.length === 0) return;

    const activeStyles = {
        wishlist: ['bg-indigo-600', 'text-white', 'border-indigo-600', 'shadow-sm'],
        visited: ['bg-emerald-600', 'text-white', 'border-emerald-600', 'shadow-sm'],
        favorite: ['bg-amber-500', 'text-white', 'border-amber-500', 'shadow-sm'],
        recommend: ['bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm'],
    };
    const inactiveClasses = ['bg-white', 'text-slate-700', 'border-slate-200'];

    const syncButtons = (state) => {
        const activeMap = {
            wishlist: state.visit_status === 'wishlist',
            visited: state.visit_status === 'visited',
            favorite: Number(state.is_favorite) === 1,
            recommend: Number(state.is_recommended) === 1,
        };

        buttons.forEach((btn) => {
            const key = btn.dataset.personalStatusBtn;
            const isActive = Boolean(activeMap[key]);
            btn.dataset.active = isActive ? '1' : '0';
            (activeStyles[key] || []).forEach((c) => btn.classList.toggle(c, isActive));
            inactiveClasses.forEach((c) => btn.classList.toggle(c, !isActive));
        });

        if (recCountEl && state.recommendation_count !== undefined) {
            recCountEl.textContent = String(state.recommendation_count);
        }
    };

    buttons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const action = btn.dataset.personalStatusBtn;
            buttons.forEach((b) => { b.disabled = true; });
            try {
                const fd = new FormData();
                fd.append('status_action', action);
                const res = await fetch(`/locations/${locationId}/status`, {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (res.status === 401) {
                    let loginUrl = '/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    try {
                        const errData = await res.json();
                        if (errData && errData.login_url) loginUrl = errData.login_url;
                    } catch (_) {}
                    window.location.href = loginUrl;
                    return;
                }
                const data = await res.json();
                if (res.ok && data && data.success) {
                    syncButtons(data);
                }
            } catch (err) {
                console.error('Personal status update error:', err);
            } finally {
                buttons.forEach((b) => { b.disabled = false; });
            }
        });
    });
}

/* -------------------------------------------------------------
 * 2b-3. Threaded Review Reply Form Toggles & @Mention Prefill
 * ------------------------------------------------------------- */
function initReplyToggles() {
    document.querySelectorAll('[data-reply-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const formId = btn.dataset.replyToggle;
            const form = document.getElementById(formId);
            if (!form) return;

            form.classList.remove('hidden');
            const parentInput = form.querySelector('input[name="parent_reply_id"]');
            const textarea = form.querySelector('textarea[name="comment"]');
            if (parentInput) {
                parentInput.value = btn.dataset.parentReplyId || '';
            }
            if (textarea) {
                const targetUser = btn.dataset.replyTargetUser || '';
                if (targetUser && !textarea.value.trim()) {
                    textarea.value = `@${targetUser} `;
                }
                textarea.focus();
            }
        });
    });

    document.querySelectorAll('[data-reply-cancel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById(btn.dataset.replyCancel);
            if (form) form.classList.add('hidden');
        });
    });
}

/* -------------------------------------------------------------
 * 2c. Form Submit Feedback & Mobile URL Sanitization
 * ------------------------------------------------------------- */
function initFormSubmitFeedback() {
    document.querySelectorAll('form[data-submit-loading]').forEach(form => {
        form.addEventListener('submit', () => {
            const mapsInput = form.querySelector('#maps_url');
            if (mapsInput && mapsInput.value) {
                const match = mapsInput.value.trim().match(/https?:\/\/[^\s"'<>]+/i);
                if (match) {
                    mapsInput.value = match[0].replace(/[.,;)]+$/, '');
                }
            }

            const submitBtn = Array.from(form.querySelectorAll('button[type="submit"]'))
                .find(b => !b.hasAttribute('form') || b.getAttribute('form') === form.id);

            if (submitBtn && form.checkValidity()) {
                const loadingText = form.dataset.submitLoading || 'Menyimpan...';
                setTimeout(() => {
                    submitBtn.disabled = true;
                    submitBtn.textContent = loadingText;
                }, 0);
            }
        });
    });
}

/* -------------------------------------------------------------
 * 2b-3. Threaded Review Reply Form Toggles & @Mention Prefill
 * ------------------------------------------------------------- */
function initReplyToggles() {
    document.querySelectorAll('[data-reply-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const formId = btn.dataset.replyToggle;
            const form = document.getElementById(formId);
            if (!form) return;

            form.classList.remove('hidden');
            const parentInput = form.querySelector('input[name="parent_reply_id"]');
            const textarea = form.querySelector('textarea[name="comment"]');
            if (parentInput) {
                parentInput.value = btn.dataset.parentReplyId || '';
            }
            if (textarea) {
                const targetUser = btn.dataset.replyTargetUser || '';
                if (targetUser && !textarea.value.trim()) {
                    textarea.value = `@${targetUser} `;
                }
                textarea.focus();
            }
        });
    });

    document.querySelectorAll('[data-reply-cancel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById(btn.dataset.replyCancel);
            if (form) form.classList.add('hidden');
        });
    });
}

/* -------------------------------------------------------------
 * 3. Single Spot Map (Location Detail Page)
 * ------------------------------------------------------------- */
function configureLeafletIcons() {
    if (typeof L === 'undefined') return;
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: '/assets/leaflet/marker-icon-2x.png',
        iconUrl: '/assets/leaflet/marker-icon.png',
        shadowUrl: '/assets/leaflet/marker-shadow.png',
    });
}

function createReliableTileLayer() {
    // High-performance, clean, unblocked map tiles via Esri World Street Map (No API Key Required)
    return L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, METI, TomTom'
    });
}

function initSingleSpotMap() {
    const mapEl = document.getElementById('single-spot-map');
    if (!mapEl || typeof L === 'undefined') return;

    configureLeafletIcons();

    const lat = parseFloat(mapEl.dataset.lat);
    const lng = parseFloat(mapEl.dataset.lng);
    const title = mapEl.dataset.title || 'Lokasi';

    if (isNaN(lat) || isNaN(lng)) return;

    const map = L.map(mapEl, {
        scrollWheelZoom: false
    }).setView([lat, lng], 15);

    createReliableTileLayer().addTo(map);

    const marker = L.marker([lat, lng]).addTo(map);
    marker.bindPopup(`<strong>${escapeHtml(title)}</strong>`).openPopup();

    setTimeout(() => { map.invalidateSize(); }, 200);
}

/* -------------------------------------------------------------
 * 4. Master Map View (Leaflet + Interactive Sidebar)
 * ------------------------------------------------------------- */
function initMasterMap() {
    const mapEl = document.getElementById('master-map-container');
    if (!mapEl || typeof L === 'undefined') return;

    configureLeafletIcons();

    const map = L.map(mapEl, {
        zoomControl: true,
        attributionControl: true
    }).setView([-2.5489, 118.0149], 5); // Center on Indonesia

    createReliableTileLayer().addTo(map);

    // Force map to adapt immediately to container height
    setTimeout(() => { map.invalidateSize(); }, 150);
    window.addEventListener('resize', () => { map.invalidateSize(); });

    let markersLayer = L.layerGroup().addTo(map);
    let userMarkerLayer = L.layerGroup().addTo(map);
    let markerInstances = {};
    let allLocations = [];
    let userCoords = null;
    let viewportFilterActive = false;

    const categorySelect = document.getElementById('map-filter-category');
    const statusSelect = document.getElementById('map-filter-status');
    const showClosedCheckbox = document.getElementById('map-filter-show-closed');
    const searchInput = document.getElementById('map-search-query');
    const sidebarList = document.getElementById('map-spots-sidebar-list');
    const countIndicator = document.getElementById('spots-count-indicator');
    const btnNearby = document.getElementById('btn-map-nearby');
    const btnAll = document.getElementById('btn-map-all');

    function calcDistanceKm(lat1, lon1, lat2, lon2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function formatDistance(km) {
        if (km === null || km === undefined || isNaN(km)) return '';
        return km < 1 ? `${Math.round(km * 1000)} m` : `${km.toFixed(1)} km`;
    }

    function updateModeButtons() {
        if (btnNearby && btnAll) {
            if (viewportFilterActive) {
                btnNearby.className = 'px-2 py-1 rounded-md text-[11px] font-bold bg-blue-600 text-white hover:bg-blue-700 transition-colors cursor-pointer';
                btnAll.className = 'px-2 py-1 rounded-md text-[11px] font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 transition-colors cursor-pointer';
            } else {
                btnNearby.className = 'px-2 py-1 rounded-md text-[11px] font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 transition-colors cursor-pointer';
                btnAll.className = 'px-2 py-1 rounded-md text-[11px] font-bold bg-blue-600 text-white hover:bg-blue-700 transition-colors cursor-pointer';
            }
        }
    }

    function getVisibleLocations() {
        let list = allLocations.map((loc) => ({
            ...loc,
            _distanceKm: userCoords ? calcDistanceKm(userCoords.lat, userCoords.lng, Number(loc.latitude), Number(loc.longitude)) : null
        }));

        if (viewportFilterActive) {
            const bounds = map.getBounds();
            list = list.filter((loc) => bounds.contains([Number(loc.latitude), Number(loc.longitude)]));
        }

        if (userCoords) {
            list.sort((a, b) => a._distanceKm - b._distanceKm);
        }

        return list;
    }

    function applyFilterAndRender(shouldFitBounds = false) {
        const visible = getVisibleLocations();
        renderMapMarkers(visible, shouldFitBounds);
        renderSidebarList(visible);
        updateModeButtons();
    }

    function drawUserLocation(lat, lng) {
        userMarkerLayer.clearLayers();
        L.circle([lat, lng], {
            radius: 500,
            color: '#2563eb',
            fillColor: '#3b82f6',
            fillOpacity: 0.12,
            weight: 1.5
        }).addTo(userMarkerLayer);

        const userDot = L.circleMarker([lat, lng], {
            radius: 8,
            color: '#ffffff',
            weight: 2.5,
            fillColor: '#2563eb',
            fillOpacity: 1
        }).addTo(userMarkerLayer);
        userDot.bindPopup('<strong>📍 Lokasi Anda Saat Ini</strong>');
    }

    function locateUser(focusMap = true) {
        if (!navigator.geolocation) {
            if (focusMap) alert('Browser Anda tidak mendukung deteksi lokasi (Geolocation).');
            return;
        }
        if (countIndicator) countIndicator.textContent = 'Mendeteksi lokasi Anda...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                userCoords = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude
                };
                drawUserLocation(userCoords.lat, userCoords.lng);
                viewportFilterActive = true;
                map.setView([userCoords.lat, userCoords.lng], 13);
                applyFilterAndRender(false);
            },
            () => {
                viewportFilterActive = false;
                applyFilterAndRender(allLocations.length > 0);
            },
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
        );
    }

    async function loadMapData(shouldFitOnAll = true) {
        const params = new URLSearchParams();
        if (categorySelect && categorySelect.value) params.set('category', categorySelect.value);
        if (statusSelect && statusSelect.value) params.set('my_status', statusSelect.value);
        if (showClosedCheckbox && showClosedCheckbox.checked) params.set('show_closed', '1');
        if (searchInput && searchInput.value.trim()) params.set('q', searchInput.value.trim());

        if (countIndicator) countIndicator.textContent = 'Memuat lokasi...';

        try {
            const res = await fetch(`/api/map-locations?${params.toString()}`, { cache: 'no-store' });
            const data = await res.json();
            allLocations = data.locations || [];

            applyFilterAndRender(!viewportFilterActive && shouldFitOnAll);
            setTimeout(() => { map.invalidateSize(); }, 200);
        } catch (err) {
            console.error('Failed to load map data:', err);
            if (countIndicator) countIndicator.textContent = 'Gagal memuat lokasi.';
        }
    }

    function renderMapMarkers(locations, shouldFitBounds = false) {
        markersLayer.clearLayers();
        markerInstances = {};

        if (countIndicator) {
            if (viewportFilterActive) {
                countIndicator.textContent = `${locations.length} tempat di area peta ini (zoom out untuk lainnya)`;
            } else {
                countIndicator.textContent = `${locations.length} tempat ditemukan di peta`;
            }
        }

        if (locations.length === 0) {
            return;
        }

        const bounds = [];

        locations.forEach(loc => {
            const lat = loc.latitude;
            const lng = loc.longitude;
            bounds.push([lat, lng]);

            const marker = L.marker([lat, lng]);

            const opStatus = loc.operational_status || 'active';
            let statusBadge = opStatus === 'permanently_closed'
                ? '<span class="badge bg-red-600 text-white">Tutup Permanen</span>'
                : (opStatus === 'temporarily_closed'
                    ? '<span class="badge bg-amber-500 text-white">Tutup Sementara</span>'
                    : '<span class="badge bg-emerald-100 text-emerald-800">● Aktif</span>');
            if (loc.is_editor_pick) {
                statusBadge += ' <span class="badge bg-amber-400 text-amber-950">✨ Editor</span>';
            }
            const distText = loc._distanceKm !== null && loc._distanceKm !== undefined ? ` <span class="text-xs font-bold text-blue-600">&bull; 📍 ${formatDistance(loc._distanceKm)}</span>` : '';

            const popupContent = `
                <div class="map-popup-card">
                    <span class="badge badge-category" style="margin-bottom: 4px;">${escapeHtml(loc.category_name)}</span>
                    <h4 class="popup-title">${escapeHtml(loc.title)}</h4>
                    <div style="display:flex;flex-wrap:wrap;gap:4px;align-items:center;margin-bottom:6px;">${statusBadge}${distText}</div>
                    ${loc.personal_notes ? `<p class="popup-notes">💡 ${escapeHtml(loc.personal_notes)}</p>` : ''}
                    <div class="popup-actions">
                        <a href="${loc.detail_url}" class="btn btn-primary btn-xs" style="color: #ffffff !important;">Buka Detail</a>
                        <a href="${escapeHtml(loc.maps_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-xs" style="color: var(--slate-700) !important;">Buka Maps</a>
                    </div>
                </div>
            `;

            marker.bindPopup(popupContent);
            marker.on('click', () => {
                setActiveSpot(loc.id);
            });
            markersLayer.addLayer(marker);
            markerInstances[loc.id] = marker;
        });

        if (shouldFitBounds && bounds.length > 0) {
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 14 });
        }
    }

    function setActiveSpot(id) {
        document.querySelectorAll('.spot-sidebar-item').forEach(el => {
            if (el.dataset.id === String(id)) {
                el.classList.add('active');
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                el.classList.remove('active');
            }
        });
    }

    function renderSidebarList(locations) {
        if (!sidebarList) return;
        sidebarList.innerHTML = '';

        if (locations.length === 0) {
            sidebarList.innerHTML = viewportFilterActive
                ? '<div style="padding: 1.5rem; color: #64748b; text-align: center; font-size: 12px;">Belum ada tempat di area peta ini. Silakan <strong>zoom out</strong> / geser peta, atau klik <strong>Semua</strong>.</div>'
                : '<div style="padding: 1.5rem; color: var(--slate-500); text-align: center;">Tidak ada tempat yang sesuai dengan filter.</div>';
            return;
        }

        locations.forEach(loc => {
            const item = document.createElement('div');
            item.className = 'spot-sidebar-item';
            item.dataset.id = loc.id;

            const opStatus = loc.operational_status || 'active';
            let statusMeta = '';
            if (loc.is_editor_pick) {
                statusMeta += `<span class="badge bg-amber-400 text-amber-950">✨ Editor</span>`;
            }
            if (opStatus === 'permanently_closed') {
                statusMeta += `<span class="badge bg-red-600 text-white">Tutup Permanen</span>`;
            } else if (opStatus === 'temporarily_closed') {
                statusMeta += `<span class="badge bg-amber-500 text-white">Tutup Sementara</span>`;
            } else if (loc.my_visit_status === 'visited') {
                statusMeta += `<span class="badge badge-status-visited">✅ Visited</span>`;
            } else if (loc.my_visit_status === 'wishlist') {
                statusMeta += `<span class="badge badge-status-wishlist">📌 Wishlist</span>`;
            }
            const distBadge = loc._distanceKm !== null && loc._distanceKm !== undefined
                ? `<span class="text-[11px] font-bold text-blue-600 ml-auto">📍 ${formatDistance(loc._distanceKm)}</span>`
                : '';

            item.innerHTML = `
                <div class="spot-item-title">${escapeHtml(loc.title)}</div>
                <div class="spot-item-meta">
                    <span class="badge badge-category">${escapeHtml(loc.category_name)}</span>
                    ${statusMeta}
                    ${distBadge}
                </div>
            `;

            item.addEventListener('click', () => {
                setActiveSpot(loc.id);

                const marker = markerInstances[loc.id];
                if (marker) {
                    map.setView([loc.latitude, loc.longitude], Math.max(map.getZoom(), 15));
                    marker.openPopup();
                    if (window.innerWidth <= 900) {
                        mapEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            });

            sidebarList.appendChild(item);
        });
    }

    // Re-filter markers & sidebar when user zooms out or pans the map in Nearby/Viewport mode
    map.on('moveend', () => {
        if (viewportFilterActive) {
            applyFilterAndRender(false);
        }
    });

    if (btnNearby) {
        btnNearby.addEventListener('click', () => {
            if (userCoords) {
                viewportFilterActive = true;
                map.setView([userCoords.lat, userCoords.lng], 13);
                applyFilterAndRender(false);
            } else {
                locateUser(true);
            }
        });
    }

    if (btnAll) {
        btnAll.addEventListener('click', () => {
            viewportFilterActive = false;
            applyFilterAndRender(true);
        });
    }

    // Event listeners
    if (categorySelect) categorySelect.addEventListener('change', () => loadMapData(true));
    if (statusSelect) statusSelect.addEventListener('change', () => loadMapData(true));
    if (showClosedCheckbox) showClosedCheckbox.addEventListener('change', () => loadMapData(true));

    let debounceTimer;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => loadMapData(true), 350);
        });
    }

    // Initial load: fetch all locations + try centering on user's geolocation
    loadMapData(true).then(() => {
        locateUser(false);
    });
}

/* -------------------------------------------------------------
 * 5. Image File Preview & Client-Side Auto-Compression
 * ------------------------------------------------------------- */
function initImagePreview() {
    const fileInput = document.getElementById('image_file');
    const previewContainer = document.getElementById('image-preview');

    if (!fileInput) return;

    fileInput.addEventListener('change', () => {
        if (previewContainer) previewContainer.innerHTML = '';
        const file = fileInput.files && fileInput.files[0];
        if (!file || !file.type.startsWith('image/')) return;

        const objectUrl = URL.createObjectURL(file);
        const imgEl = new Image();

        imgEl.onload = () => {
            const MAX_DIM = 1920;
            const MAX_BYTES = 1200 * 1024; // 1.2 MB threshold
            let targetW = imgEl.naturalWidth;
            let targetH = imgEl.naturalHeight;

            const needsResize = file.size > MAX_BYTES || targetW > MAX_DIM || targetH > MAX_DIM;

            const renderPreview = (src, sizeBytes) => {
                if (!previewContainer) return;
                previewContainer.innerHTML = '';
                const previewImg = document.createElement('img');
                previewImg.src = src;
                previewImg.alt = 'Pratinjau foto';
                previewImg.style.maxWidth = '180px';
                previewImg.style.maxHeight = '120px';
                previewImg.style.objectFit = 'cover';
                previewImg.style.borderRadius = 'var(--radius-md)';
                previewImg.style.marginTop = '0.75rem';
                previewImg.style.border = '1px solid var(--slate-200)';
                previewContainer.appendChild(previewImg);

                const sizeHint = document.createElement('small');
                sizeHint.className = 'form-hint';
                sizeHint.textContent = `Siap diunggah (${Math.round(sizeBytes / 1024)} KB)`;
                previewContainer.appendChild(sizeHint);
            };

            if (!needsResize || file.type === 'image/gif' || typeof DataTransfer === 'undefined') {
                renderPreview(objectUrl, file.size);
                return;
            }

            if (targetW > MAX_DIM || targetH > MAX_DIM) {
                const ratio = Math.min(MAX_DIM / targetW, MAX_DIM / targetH);
                targetW = Math.round(targetW * ratio);
                targetH = Math.round(targetH * ratio);
            }

            try {
                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(imgEl, 0, 0, targetW, targetH);

                canvas.toBlob((blob) => {
                    if (blob && blob.size < file.size) {
                        const baseName = file.name.replace(/\.[^.]+$/, '') || 'photo';
                        const compressedFile = new File([blob], `${baseName}.jpg`, {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });
                        const dt = new DataTransfer();
                        dt.items.add(compressedFile);
                        fileInput.files = dt.files;
                        renderPreview(URL.createObjectURL(compressedFile), compressedFile.size);
                        URL.revokeObjectURL(objectUrl);
                    } else {
                        renderPreview(objectUrl, file.size);
                    }
                }, 'image/jpeg', 0.85);
            } catch (err) {
                renderPreview(objectUrl, file.size);
            }
        };

        imgEl.onerror = () => {
            URL.revokeObjectURL(objectUrl);
        };

        imgEl.src = objectUrl;
    });
}

/* -------------------------------------------------------------
 * 5b. Multiple Photo Gallery (<=500KB auto-compress) & Video Gallery (<=2 videos, <=20MB)
 * ------------------------------------------------------------- */
function initGalleryUploads() {
    const photosInput = document.getElementById('gallery_photos');
    const photosPreview = document.getElementById('gallery-photos-preview');

    if (photosInput && photosPreview) {
        const MAX_PHOTO_BYTES = 500 * 1024; // 500 KB

        const compressPhotoToLimit = (file) => new Promise((resolve) => {
            if (file.size <= MAX_PHOTO_BYTES || file.type === 'image/gif') {
                resolve(file);
                return;
            }
            const objUrl = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(objUrl);
                let maxDim = 1400;
                const tryCompress = (dim, quality) => {
                    let w = img.naturalWidth;
                    let h = img.naturalHeight;
                    if (w > dim || h > dim) {
                        const ratio = Math.min(dim / w, dim / h);
                        w = Math.round(w * ratio);
                        h = Math.round(h * ratio);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    canvas.toBlob((blob) => {
                        if (!blob) { resolve(file); return; }
                        if (blob.size > MAX_PHOTO_BYTES && quality > 0.45) {
                            tryCompress(Math.round(dim * 0.8), quality - 0.15);
                            return;
                        }
                        const base = file.name.replace(/\.[^.]+$/, '') || 'photo';
                        resolve(new File([blob], `${base}.jpg`, { type: 'image/jpeg', lastModified: Date.now() }));
                    }, 'image/jpeg', quality);
                };
                tryCompress(maxDim, 0.82);
            };
            img.onerror = () => {
                URL.revokeObjectURL(objUrl);
                resolve(file);
            };
            img.src = objUrl;
        });

        photosInput.addEventListener('change', async () => {
            photosPreview.innerHTML = '<div class="col-span-full text-xs text-blue-600">Memproses &amp; mengompresi foto galeri...</div>';
            const rawFiles = Array.from(photosInput.files || []).filter(f => f.type.startsWith('image/'));
            if (rawFiles.length === 0) {
                photosPreview.innerHTML = '';
                return;
            }

            const processed = [];
            for (const f of rawFiles) {
                processed.push(await compressPhotoToLimit(f));
            }

            if (typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                processed.forEach(f => dt.items.add(f));
                photosInput.files = dt.files;
            }

            photosPreview.innerHTML = '';
            processed.forEach(f => {
                const kb = Math.round(f.size / 1024);
                const over = f.size > MAX_PHOTO_BYTES;
                const card = document.createElement('div');
                card.className = 'rounded-xl border border-slate-200 bg-white p-1.5 text-center space-y-1';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.className = 'w-full h-20 object-cover rounded-lg';
                const cap = document.createElement('div');
                cap.className = `text-[10px] font-bold ${over ? 'text-red-600' : 'text-emerald-700'}`;
                cap.textContent = over ? `${kb} KB (>500KB!)` : `✓ ${kb} KB`;
                const captionInput = document.createElement('input');
                captionInput.type = 'text';
                captionInput.name = 'photo_captions[]';
                captionInput.maxLength = 200;
                captionInput.placeholder = 'Keterangan foto (opsional)';
                captionInput.className = 'w-full text-[11px] px-2 py-1 rounded border border-slate-200 bg-slate-50 text-slate-700 focus:outline-none focus:border-blue-400';
                card.appendChild(img);
                card.appendChild(cap);
                card.appendChild(captionInput);
                photosPreview.appendChild(card);
            });
        });
    }

    const videosInput = document.getElementById('gallery_videos');
    const videosPreview = document.getElementById('gallery-videos-preview');
    if (videosInput && videosPreview) {
        const MAX_VIDEO_BYTES = 20 * 1024 * 1024; // 20 MB
        const maxAllowed = parseInt(videosInput.dataset.maxVideos || '2', 10);

        videosInput.addEventListener('change', () => {
            videosPreview.innerHTML = '';
            const files = Array.from(videosInput.files || []);
            if (files.length === 0) return;

            const validFiles = [];
            files.forEach((f, idx) => {
                const mb = (f.size / (1024 * 1024)).toFixed(1);
                const row = document.createElement('div');
                if (idx >= maxAllowed) {
                    row.className = 'text-xs px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800';
                    row.textContent = `⚠ ${f.name} dilewati (maksimal ${maxAllowed} video).`;
                } else if (f.size > MAX_VIDEO_BYTES) {
                    row.className = 'text-xs px-3 py-1.5 rounded-lg bg-red-50 border border-red-200 text-red-700';
                    row.textContent = `✗ ${f.name} (${mb} MB) melebihi batas 20 MB.`;
                } else {
                    validFiles.push(f);
                    row.className = 'text-xs px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800';
                    row.textContent = `✓ ${f.name} (${mb} MB) siap diunggah.`;
                }
                videosPreview.appendChild(row);
            });

            if (typeof DataTransfer !== 'undefined' && validFiles.length !== files.length) {
                const dt = new DataTransfer();
                validFiles.forEach(f => dt.items.add(f));
                videosInput.files = dt.files;
            }
        });
    }
}

function initAjaxMediaDelete() {
    const buttons = document.querySelectorAll('[data-ajax-delete-media]');
    if (buttons.length === 0) return;

    buttons.forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const mediaId = btn.dataset.mediaId;
            const locationId = btn.dataset.locationId;
            if (!mediaId || !locationId) return;

            if (!window.confirm('Hapus media ini? (Perubahan teks yang belum disimpan akan tetap aman)')) {
                return;
            }

            btn.disabled = true;
            const row = btn.closest('[data-media-item]');
            if (row) row.classList.add('opacity-50');

            try {
                const fd = new FormData();
                fd.append('location_id', locationId);

                const res = await fetch(`/locations/media/${mediaId}/delete`, {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json();
                if (res.ok && data && data.success) {
                    if (row) row.remove();
                    const list = document.getElementById('existing-media-list');
                    const section = document.getElementById('existing-media-section');
                    if (list && section && list.children.length === 0) {
                        section.remove();
                    }
                } else {
                    if (row) row.classList.remove('opacity-50');
                    btn.disabled = false;
                    alert((data && data.error) || 'Gagal menghapus media.');
                }
            } catch (err) {
                console.error('AJAX delete media error:', err);
                if (row) row.classList.remove('opacity-50');
                btn.disabled = false;
                alert('Terjadi kesalahan jaringan saat menghapus media.');
            }
        });
    });
}

/* -------------------------------------------------------------
 * 2b-3. Threaded Review Reply Form Toggles & @Mention Prefill
 * ------------------------------------------------------------- */
function initReplyToggles() {
    document.querySelectorAll('[data-reply-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const formId = btn.dataset.replyToggle;
            const form = document.getElementById(formId);
            if (!form) return;

            form.classList.remove('hidden');
            const parentInput = form.querySelector('input[name="parent_reply_id"]');
            const textarea = form.querySelector('textarea[name="comment"]');
            if (parentInput) {
                parentInput.value = btn.dataset.parentReplyId || '';
            }
            if (textarea) {
                const targetUser = btn.dataset.replyTargetUser || '';
                if (targetUser && !textarea.value.trim()) {
                    textarea.value = `@${targetUser} `;
                }
                textarea.focus();
            }
        });
    });

    document.querySelectorAll('[data-reply-cancel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const form = document.getElementById(btn.dataset.replyCancel);
            if (form) form.classList.add('hidden');
        });
    });
}

/* -------------------------------------------------------------
 * 5c. Photo Lightbox Modal & Featured Hero Carousel
 * ------------------------------------------------------------- */
function initPhotoLightbox() {
    const carousel = document.getElementById('photo-gallery-carousel');
    const slides = carousel ? Array.from(carousel.querySelectorAll('.gallery-carousel-slide')) : [];
    const thumbs = carousel ? Array.from(carousel.querySelectorAll('.gallery-thumb-btn')) : [];
    const prevBtn = document.getElementById('gallery-prev-btn');
    const nextBtn = document.getElementById('gallery-next-btn');
    const counterBadge = document.getElementById('gallery-counter-badge');
    const activeCaptionEl = document.getElementById('gallery-active-caption');
    const activeUploaderEl = document.getElementById('gallery-active-uploader');
    const galleryReportBtn = document.getElementById('gallery-report-btn');
    const viewport = document.getElementById('gallery-carousel-viewport');

    const dialog = document.getElementById('photo-lightbox');
    const img = document.getElementById('lightbox-img');
    const closeBtn = document.getElementById('btn-close-lightbox');
    const lbPrevBtn = document.getElementById('lightbox-prev-btn');
    const lbNextBtn = document.getElementById('lightbox-next-btn');
    const lbCounter = document.getElementById('lightbox-counter');
    const lbCaption = document.getElementById('lightbox-caption');
    const lbUploader = document.getElementById('lightbox-uploader');
    const lbReportBtn = document.getElementById('lightbox-report-btn');

    const reportDialog = document.getElementById('modal-report-media');
    const reportForm = document.getElementById('form-report-media');

    let currentIdx = 0;

    const getPhotoMeta = (idx) => {
        const s = slides[idx];
        if (!s) return null;
        return {
            mediaId: s.dataset.mediaId || '',
            src: s.dataset.src || '',
            caption: s.dataset.caption || '',
            uploader: s.dataset.uploader || '',
        };
    };

    const showSlide = (idx) => {
        if (slides.length === 0) return;
        currentIdx = (idx + slides.length) % slides.length;

        slides.forEach((s, i) => s.classList.toggle('hidden', i !== currentIdx));
        thumbs.forEach((t, i) => {
            t.classList.toggle('border-blue-600', i === currentIdx);
            t.classList.toggle('ring-2', i === currentIdx);
            t.classList.toggle('ring-blue-500/30', i === currentIdx);
            t.classList.toggle('border-slate-200', i !== currentIdx);
            t.classList.toggle('opacity-70', i !== currentIdx);
        });

        const meta = getPhotoMeta(currentIdx);
        if (!meta) return;

        if (counterBadge) {
            counterBadge.textContent = slides.length > 1 ? `${currentIdx + 1} / ${slides.length} foto` : '1 foto';
        }
        if (activeCaptionEl) {
            activeCaptionEl.textContent = meta.caption;
            activeCaptionEl.classList.toggle('hidden', meta.caption === '');
        }
        if (activeUploaderEl && meta.uploader) {
            activeUploaderEl.innerHTML = `Diunggah oleh <a href="/u/${encodeURIComponent(meta.uploader)}" class="font-semibold text-blue-600 hover:underline">@${escapeHtml(meta.uploader)}</a>`;
        }
        if (galleryReportBtn) {
            galleryReportBtn.dataset.mediaId = meta.mediaId;
        }
    };

    const syncLightbox = () => {
        if (!img) return;
        const meta = getPhotoMeta(currentIdx);
        if (!meta) return;

        img.src = meta.src;
        if (lbCounter) lbCounter.textContent = slides.length > 1 ? `${currentIdx + 1} / ${slides.length}` : '1 / 1';
        if (lbCaption) lbCaption.textContent = meta.caption;
        if (lbUploader) lbUploader.textContent = meta.uploader ? `(@${meta.uploader})` : '';
        if (lbReportBtn) lbReportBtn.dataset.mediaId = meta.mediaId;
        if (lbPrevBtn) lbPrevBtn.classList.toggle('hidden', slides.length <= 1);
        if (lbNextBtn) lbNextBtn.classList.toggle('hidden', slides.length <= 1);
    };

    const openReportModal = (mediaId) => {
        if (!reportDialog || !reportForm || !mediaId) return;
        reportForm.action = `/locations/media/${mediaId}/report`;
        if (dialog && dialog.open) dialog.close();
        reportDialog.showModal();
    };

    if (prevBtn) prevBtn.addEventListener('click', () => showSlide(currentIdx - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => showSlide(currentIdx + 1));
    thumbs.forEach((t, i) => t.addEventListener('click', () => showSlide(i)));

    // Touch swipe helper
    const attachSwipe = (el, onLeft, onRight) => {
        if (!el) return;
        let startX = 0;
        el.addEventListener('touchstart', (e) => {
            if (e.touches && e.touches[0]) startX = e.touches[0].clientX;
        }, { passive: true });
        el.addEventListener('touchend', (e) => {
            if (!e.changedTouches || !e.changedTouches[0]) return;
            const diff = e.changedTouches[0].clientX - startX;
            if (Math.abs(diff) > 40) {
                if (diff < 0) onLeft();
                else onRight();
            }
        }, { passive: true });
    };

    if (slides.length > 1) {
        attachSwipe(viewport, () => showSlide(currentIdx + 1), () => showSlide(currentIdx - 1));
    }

    if (galleryReportBtn) {
        galleryReportBtn.addEventListener('click', () => openReportModal(galleryReportBtn.dataset.mediaId));
    }
    if (lbReportBtn) {
        lbReportBtn.addEventListener('click', () => openReportModal(lbReportBtn.dataset.mediaId));
    }

    if (!dialog || !img) return;

    document.querySelectorAll('.btn-lightbox-photo').forEach(btn => {
        btn.addEventListener('click', () => {
            const idxAttr = btn.getAttribute('data-index');
            if (idxAttr !== null && slides.length > 0) {
                showSlide(parseInt(idxAttr, 10) || 0);
                syncLightbox();
            } else {
                img.src = btn.getAttribute('data-src') || '';
            }
            dialog.showModal();
        });
    });

    if (lbPrevBtn) {
        lbPrevBtn.addEventListener('click', () => {
            showSlide(currentIdx - 1);
            syncLightbox();
        });
    }
    if (lbNextBtn) {
        lbNextBtn.addEventListener('click', () => {
            showSlide(currentIdx + 1);
            syncLightbox();
        });
    }

    if (slides.length > 1) {
        attachSwipe(img, () => { showSlide(currentIdx + 1); syncLightbox(); }, () => { showSlide(currentIdx - 1); syncLightbox(); });
    }

    document.addEventListener('keydown', (e) => {
        if (!dialog.open || slides.length <= 1) return;
        if (e.key === 'ArrowLeft') {
            showSlide(currentIdx - 1);
            syncLightbox();
        } else if (e.key === 'ArrowRight') {
            showSlide(currentIdx + 1);
            syncLightbox();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', () => dialog.close());
    }
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close();
    });
}

function initFeaturedCarousel() {
    const container = document.getElementById('featured-hero-carousel');
    if (!container) return;
    const slides = Array.from(container.querySelectorAll('.featured-banner-slide'));
    const dots = Array.from(container.querySelectorAll('.banner-dot'));
    if (slides.length <= 1) return;

    let current = 0;
    const showSlide = (idx) => {
        current = (idx + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('hidden', i !== current));
        dots.forEach((d, i) => {
            d.classList.toggle('bg-white', i === current);
            d.classList.toggle('w-6', i === current);
            d.classList.toggle('bg-white/40', i !== current);
        });
    };

    const prevBtn = document.getElementById('banner-prev-btn');
    const nextBtn = document.getElementById('banner-next-btn');
    if (prevBtn) prevBtn.addEventListener('click', () => showSlide(current - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => showSlide(current + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => showSlide(i)));

    setInterval(() => showSlide(current + 1), 6000);
}

function initBannerCascadingSelect() {
    const catSelect = document.getElementById('banner_category_id');
    const locSelect = document.getElementById('location_id');
    if (!catSelect || !locSelect || !locSelect.dataset.locations) return;

    let allLocations = [];
    try {
        allLocations = JSON.parse(locSelect.dataset.locations) || [];
    } catch (e) {
        return;
    }

    const renderLocations = (categoryId) => {
        locSelect.innerHTML = '';
        if (!categoryId) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '-- Pilih Kategori Terlebih Dahulu --';
            locSelect.appendChild(opt);
            locSelect.disabled = true;
            return;
        }

        const filtered = allLocations.filter((item) => String(item.category_id) === String(categoryId));
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = filtered.length > 0
            ? `-- Pilih Tempat (${filtered.length} tersedia) --`
            : '-- Tidak ada tempat di kategori ini --';
        locSelect.appendChild(placeholder);

        filtered.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.title;
            locSelect.appendChild(opt);
        });

        locSelect.disabled = filtered.length === 0;
    };

    catSelect.addEventListener('change', () => {
        renderLocations(catSelect.value);
    });
}

function initCookieNotice() {
    const banner = document.getElementById('cookie-notice-banner');
    const acceptBtn = document.getElementById('btn-accept-cookies');
    if (!banner || !acceptBtn) return;

    const hasConsent = document.cookie.includes('jalanyuk_cookie_consent=1')
        || (window.localStorage && localStorage.getItem('jalanyuk_cookie_consent') === '1');

    if (!hasConsent) {
        banner.classList.remove('hidden');
    }

    acceptBtn.addEventListener('click', () => {
        try {
            localStorage.setItem('jalanyuk_cookie_consent', '1');
        } catch (_) {}
        document.cookie = 'jalanyuk_cookie_consent=1; max-age=' + (180 * 86400) + '; path=/; SameSite=Lax';
        banner.classList.add('hidden');
    });
}

/* -------------------------------------------------------------
 * 6. Progressive Web App (Service Worker Registration)
 * ------------------------------------------------------------- */
function registerServiceWorker() {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => {
                    console.log('Jalan Yuk! PWA Service Worker registered:', reg.scope);
                })
                .catch(err => {
                    console.warn('PWA Service Worker registration skipped:', err);
                });
        });
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
