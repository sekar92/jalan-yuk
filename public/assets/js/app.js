/**
 * Jalan Yuk! - Core Frontend Script
 * Handling: Maps Extractor, Leaflet Maps, Dynamic Filters, PWA Service Worker
 */

document.addEventListener('DOMContentLoaded', () => {
    initNavbarDropdowns();
    initCoordinateExtractor();
    initDynamicMediaInputs();
    initSocialThumbnailFetcher();
    initShareAndLike();
    initFormSubmitFeedback();
    initSingleSpotMap();
    initMasterMap();
    initImagePreview();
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
                if (gRatingInput && data.google_rating !== null && data.google_rating !== undefined) {
                    gRatingInput.value = data.google_rating;
                }
                if (gReviewsInput && data.google_reviews_count !== null && data.google_reviews_count !== undefined) {
                    gReviewsInput.value = data.google_reviews_count;
                }

                if (hint) {
                    const gInfo = data.google_rating ? ` | Google Maps: ⭐ ${data.google_rating}` : '';
                    hint.textContent = `✓ Koordinat berhasil terdeteksi: ${data.latitude}, ${data.longitude}${gInfo}`;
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
                    window.location.href = '/login';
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
    let markerInstances = {};

    const categorySelect = document.getElementById('map-filter-category');
    const statusSelect = document.getElementById('map-filter-status');
    const searchInput = document.getElementById('map-search-query');
    const sidebarList = document.getElementById('map-spots-sidebar-list');
    const countIndicator = document.getElementById('spots-count-indicator');

    async function loadMapData() {
        const params = new URLSearchParams();
        if (categorySelect && categorySelect.value) params.set('category', categorySelect.value);
        if (statusSelect && statusSelect.value) params.set('status', statusSelect.value);
        if (searchInput && searchInput.value.trim()) params.set('q', searchInput.value.trim());

        if (countIndicator) countIndicator.textContent = 'Memuat lokasi...';

        try {
            const res = await fetch(`/api/map-locations?${params.toString()}`, { cache: 'no-store' });
            const data = await res.json();
            const locations = data.locations || [];

            renderMapMarkers(locations);
            renderSidebarList(locations);
            setTimeout(() => { map.invalidateSize(); }, 200);
        } catch (err) {
            console.error('Failed to load map data:', err);
            if (countIndicator) countIndicator.textContent = 'Gagal memuat lokasi.';
        }
    }

    function renderMapMarkers(locations) {
        markersLayer.clearLayers();
        markerInstances = {};

        if (locations.length === 0) {
            if (countIndicator) countIndicator.textContent = '0 tempat ditemukan di peta';
            return;
        }

        if (countIndicator) countIndicator.textContent = `${locations.length} tempat ditemukan di peta`;

        const bounds = [];

        locations.forEach(loc => {
            const lat = loc.latitude;
            const lng = loc.longitude;
            bounds.push([lat, lng]);

            const marker = L.marker([lat, lng]);

            const statusBadge = loc.visit_status === 'Favorite' ? '⭐ Favorite' : (loc.visit_status === 'Visited' ? '✅ Visited' : '📌 Wishlist');

            const popupContent = `
                <div class="map-popup-card">
                    <span class="badge badge-category" style="margin-bottom: 4px;">${escapeHtml(loc.category_name)}</span>
                    <h4 class="popup-title">${escapeHtml(loc.title)}</h4>
                    <span class="badge badge-status-${loc.visit_status.toLowerCase()}">${statusBadge}</span>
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

        if (bounds.length > 0) {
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
            sidebarList.innerHTML = '<div style="padding: 1.5rem; color: var(--slate-500); text-align: center;">Tidak ada tempat yang sesuai dengan filter.</div>';
            return;
        }

        locations.forEach(loc => {
            const item = document.createElement('div');
            item.className = 'spot-sidebar-item';
            item.dataset.id = loc.id;

            const statusBadge = loc.visit_status === 'Favorite' ? '⭐' : (loc.visit_status === 'Visited' ? '✅' : '📌');

            item.innerHTML = `
                <div class="spot-item-title">${escapeHtml(loc.title)}</div>
                <div class="spot-item-meta">
                    <span class="badge badge-category">${escapeHtml(loc.category_name)}</span>
                    <span class="badge badge-status-${loc.visit_status.toLowerCase()}">${statusBadge} ${loc.visit_status}</span>
                </div>
            `;

            item.addEventListener('click', () => {
                setActiveSpot(loc.id);

                const marker = markerInstances[loc.id];
                if (marker) {
                    map.setView([loc.latitude, loc.longitude], 15);
                    marker.openPopup();
                }
            });

            sidebarList.appendChild(item);
        });
    }

    // Event listeners
    if (categorySelect) categorySelect.addEventListener('change', loadMapData);
    if (statusSelect) statusSelect.addEventListener('change', loadMapData);

    let debounceTimer;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(loadMapData, 350);
        });
    }

    // Initial load
    loadMapData();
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
