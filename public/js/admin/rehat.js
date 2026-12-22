document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('searchRehat');
    const btnUnggah = document.getElementById('btnUnggahKonten');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.rehat-card');

            cards.forEach(card => {
                const title = card.querySelector('.rehat-card__title')?.textContent.toLowerCase() || '';
                if (title.includes(query)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    const modal = document.getElementById('modalUnggahMedia');
    const modalTitle = document.getElementById('modalUnggahTitle');
    const btnTutup = document.getElementById('btnTutupModal');
    const formRehatModal = document.getElementById('formRehatModal');
    const inputFormMethod = document.getElementById('inputFormMethod');
    const inputJenisKonten = document.getElementById('inputJenisKonten');
    const inputStatusRehat = document.getElementById('inputStatusRehat');
    const kategoriInputsContainer = document.getElementById('rehatKategoriInputs');

    const btnFormatAudio = document.getElementById('btnFormatAudio');
    const btnFormatVideo = document.getElementById('btnFormatVideo');
    const btnFormatArtikel = document.getElementById('btnFormatArtikel');
    const formSectionAudio = document.getElementById('formSectionAudio');
    const formSectionVideo = document.getElementById('formSectionVideo');
    const formSectionArtikel = document.getElementById('formSectionArtikel');

    const audioFileInput = document.getElementById('inputAudioFile');
    const audioDropzone = document.getElementById('audioDropzone');
    const audioDropzoneText = document.getElementById('audioDropzoneText');
    const defaultAudioDropzoneHtml = audioDropzoneText ? audioDropzoneText.innerHTML : '';

    function openModal() {
        if (modal) {
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal() {
        if (modal) {
            modal.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    }

    function slugToTitle(segment) {
        const cleaned = decodeURIComponent(segment || '')
            .replace(/\.[a-z0-9]{1,5}$/i, '')
            .replace(/[-_]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (!cleaned || cleaned.length < 3 || /^\d+$/.test(cleaned)) {
            return '';
        }
        return cleaned.replace(/\b\w/g, ch => ch.toUpperCase());
    }

    function parseUrlMeta(rawUrl, fallbackDomain) {
        const cleaned = (rawUrl || '').trim();
        if (!cleaned) {
            return { href: '#', domain: fallbackDomain, youtubeId: null, suggestedTitle: '' };
        }

        const candidate = /^[a-z]+:\/\//i.test(cleaned) ? cleaned : `https://${cleaned}`;
        try {
            const parsed = new URL(candidate);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                return { href: '#', domain: fallbackDomain, youtubeId: null, suggestedTitle: '' };
            }

            const host = parsed.hostname.replace(/^www\./i, '');
            let youtubeId = null;
            if (host === 'youtu.be') {
                youtubeId = parsed.pathname.replace(/^\/+/, '').split('/')[0] || null;
            } else if (host.endsWith('youtube.com')) {
                youtubeId = parsed.searchParams.get('v');
                if (!youtubeId) {
                    const parts = parsed.pathname.split('/').filter(Boolean);
                    if (parts[0] === 'shorts' || parts[0] === 'embed' || parts[0] === 'live') {
                        youtubeId = parts[1] || null;
                    }
                }
            }

            const showPath = parsed.pathname && parsed.pathname !== '/' && !(youtubeId && parsed.pathname === '/watch');
            const pathPreview = showPath
                ? parsed.pathname.slice(0, 28) + (parsed.pathname.length > 28 ? '...' : '')
                : '';

            const pathSegments = parsed.pathname.split('/').filter(Boolean);
            const lastSegment = pathSegments.length > 0 ? pathSegments[pathSegments.length - 1] : '';
            const suggestedTitle = youtubeId ? '' : slugToTitle(lastSegment);

            return {
                href: parsed.toString(),
                domain: `${host}${pathPreview}`,
                youtubeId: youtubeId,
                suggestedTitle: suggestedTitle,
            };
        } catch (err) {
            return { href: '#', domain: cleaned || fallbackDomain, youtubeId: null, suggestedTitle: '' };
        }
    }

    function bindModalPreviewSync(config) {
        const urlInput = document.getElementById(config.urlInputId);
        const titleInput = document.getElementById(config.titleInputId);
        const descInput = document.getElementById(config.descInputId);
        const previewDomain = document.getElementById(config.previewDomainId);
        const previewTitle = document.getElementById(config.previewTitleId);
        const previewDesc = document.getElementById(config.previewDescId);
        const previewThumb = document.getElementById(config.previewThumbId);
        const previewPlaceholder = document.getElementById(config.previewPlaceholderId);

        if (!urlInput && !titleInput && !descInput) return function () {};

        const defaultDomain = previewDomain?.getAttribute('data-default-domain') || '';
        const defaultTitle = previewTitle?.getAttribute('data-default-title') || '';
        const defaultDesc = previewDesc?.getAttribute('data-default-desc') || '';
        const defaultThumb = previewThumb?.getAttribute('data-default-thumb') || previewThumb?.getAttribute('src') || '';

        let manualTitleEdited = false;
        let lastUrlValue = (urlInput ? urlInput.value : '').trim();
        let oembedSeq = 0;

        function setThumbVisible(src) {
            if (!previewThumb) return;
            if (src) {
                if (previewThumb.getAttribute('src') !== src) {
                    previewThumb.setAttribute('src', src);
                }
                previewThumb.style.display = 'block';
                if (previewPlaceholder) previewPlaceholder.style.display = 'none';
            } else {
                previewThumb.style.display = 'none';
                if (previewPlaceholder) previewPlaceholder.style.display = 'block';
            }
        }

        if (previewThumb) {
            previewThumb.addEventListener('error', function () {
                if (defaultThumb && previewThumb.getAttribute('src') !== defaultThumb) {
                    setThumbVisible(defaultThumb);
                } else {
                    setThumbVisible('');
                }
            });
        }

        function updateTitleAndPreview(newTitle) {
            if (titleInput) {
                titleInput.value = newTitle;
            }
            if (previewTitle) {
                previewTitle.textContent = newTitle || defaultTitle;
            }
        }

        function sync(fromUrlChange = false, customThumbOverride = '') {
            const rawUrl = urlInput ? urlInput.value.trim() : '';
            const urlChanged = fromUrlChange && rawUrl !== lastUrlValue;
            lastUrlValue = rawUrl;

            const meta = parseUrlMeta(rawUrl, defaultDomain);

            if (previewDomain) {
                previewDomain.textContent = meta.domain || defaultDomain;
                previewDomain.setAttribute('href', meta.href);
            }

            if (urlChanged && !manualTitleEdited) {
                if (!config.isVideo && meta.suggestedTitle) {
                    updateTitleAndPreview(meta.suggestedTitle);
                } else if (config.isVideo && meta.youtubeId && typeof window.fetch === 'function') {
                    const currentSeq = ++oembedSeq;
                    const oembedUrl = `https://www.youtube.com/oembed?url=${encodeURIComponent(meta.href)}&format=json`;
                    fetch(oembedUrl)
                        .then(res => (res.ok ? res.json() : null))
                        .then(data => {
                            if (currentSeq !== oembedSeq || manualTitleEdited) return;
                            if (data && typeof data.title === 'string' && data.title.trim() !== '') {
                                updateTitleAndPreview(data.title.trim());
                            }
                        })
                        .catch(() => {});
                }
            }

            if (previewTitle && titleInput) {
                const titleVal = titleInput.value.trim();
                previewTitle.textContent = titleVal || defaultTitle;
            }
            if (previewDesc && descInput) {
                const descVal = descInput.value.trim();
                previewDesc.textContent = descVal || defaultDesc;
            }
            if (previewThumb) {
                if (customThumbOverride) {
                    setThumbVisible(customThumbOverride);
                } else if (config.isVideo) {
                    const nextSrc = meta.youtubeId
                        ? `https://img.youtube.com/vi/${encodeURIComponent(meta.youtubeId)}/hqdefault.jpg`
                        : defaultThumb;
                    setThumbVisible(nextSrc);
                } else {
                    setThumbVisible(defaultThumb);
                }
            }
        }

        if (urlInput) {
            urlInput.addEventListener('input', () => sync(true));
            urlInput.addEventListener('change', () => sync(true));
        }
        if (titleInput) {
            titleInput.addEventListener('input', () => {
                manualTitleEdited = titleInput.value.trim() !== '';
                sync(false);
            });
        }
        if (descInput) {
            descInput.addEventListener('input', () => sync(false));
        }

        sync(false);
        return function (options = {}) {
            if (typeof options.manualTitleEdited === 'boolean') {
                manualTitleEdited = options.manualTitleEdited;
            }
            lastUrlValue = (urlInput ? urlInput.value : '').trim();
            sync(false, options.thumbOverride || '');
        };
    }

    const syncVideoPreview = bindModalPreviewSync({
        urlInputId: 'inputUrlVideo',
        titleInputId: 'inputJudulVideo',
        descInputId: 'inputDeskripsiVideo',
        previewDomainId: 'previewDomainVideo',
        previewTitleId: 'previewTitleVideo',
        previewDescId: 'previewDescVideo',
        previewThumbId: 'previewThumbVideo',
        previewPlaceholderId: 'previewThumbVideoPlaceholder',
        isVideo: true,
    });

    const syncArtikelPreview = bindModalPreviewSync({
        urlInputId: 'inputUrlArtikel',
        titleInputId: 'inputJudulArtikel',
        descInputId: 'inputDeskripsiArtikel',
        previewDomainId: 'previewDomainArtikel',
        previewTitleId: 'previewTitleArtikel',
        previewDescId: 'previewDescArtikel',
        previewThumbId: 'previewThumbArtikel',
        previewPlaceholderId: 'previewThumbArtikelPlaceholder',
        isVideo: false,
    });

    function toggleSectionInputs(sectionEl, enabled) {
        if (!sectionEl) return;
        sectionEl.querySelectorAll('input, textarea, select').forEach(el => {
            el.disabled = !enabled;
        });
    }

    function setActiveFormat(format) {
        if (btnFormatAudio) btnFormatAudio.classList.remove('is-active');
        if (btnFormatVideo) btnFormatVideo.classList.remove('is-active');
        if (btnFormatArtikel) btnFormatArtikel.classList.remove('is-active');

        if (formSectionAudio) formSectionAudio.style.display = 'none';
        if (formSectionVideo) formSectionVideo.style.display = 'none';
        if (formSectionArtikel) formSectionArtikel.style.display = 'none';

        toggleSectionInputs(formSectionAudio, false);
        toggleSectionInputs(formSectionVideo, false);
        toggleSectionInputs(formSectionArtikel, false);

        if (inputJenisKonten) {
            inputJenisKonten.value = format;
        }

        if (format === 'video') {
            if (btnFormatVideo) btnFormatVideo.classList.add('is-active');
            if (formSectionVideo) formSectionVideo.style.display = 'block';
            toggleSectionInputs(formSectionVideo, true);
            syncVideoPreview();
        } else if (format === 'audio') {
            if (btnFormatAudio) btnFormatAudio.classList.add('is-active');
            if (formSectionAudio) formSectionAudio.style.display = 'block';
            toggleSectionInputs(formSectionAudio, true);
        } else {
            if (btnFormatArtikel) btnFormatArtikel.classList.add('is-active');
            if (formSectionArtikel) formSectionArtikel.style.display = 'block';
            toggleSectionInputs(formSectionArtikel, true);
            syncArtikelPreview();
        }
    }

    function getActiveTagsRow(format) {
        if (format === 'video') return document.getElementById('rehatTagsRowVideo');
        if (format === 'audio') return document.getElementById('rehatTagsRowAudio');
        return document.getElementById('rehatTagsRow');
    }

    function applyTagsToRow(row, selectedTags) {
        if (!row) return;
        const normalized = (selectedTags || []).map(t => String(t).trim().toLowerCase());
        const pills = row.querySelectorAll('.rehat-tag-pill:not(.rehat-tag-pill--add)');
        const existingLower = new Set();

        pills.forEach(pill => {
            const text = pill.querySelector('.rehat-tag-pill__text')?.textContent.trim() || '';
            const lower = text.toLowerCase();
            existingLower.add(lower);
            if (normalized.includes(lower)) {
                pill.classList.remove('is-inactive');
            } else {
                pill.classList.add('is-inactive');
            }
        });

        const addBtn = row.querySelector('.rehat-tag-pill--add');
        (selectedTags || []).forEach(tag => {
            const name = String(tag).trim();
            if (!name || existingLower.has(name.toLowerCase())) return;
            const tagEl = document.createElement('div');
            tagEl.className = 'rehat-tag-pill';
            tagEl.setAttribute('role', 'button');
            tagEl.setAttribute('tabindex', '0');
            tagEl.title = 'Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks';
            tagEl.innerHTML = `<span class="rehat-tag-pill__text"></span><button type="button" class="rehat-tag-pill__remove" aria-label="Hapus tag">&times;</button>`;
            tagEl.querySelector('.rehat-tag-pill__text').textContent = name;
            row.insertBefore(tagEl, addBtn);
            initTagPill(tagEl);
        });
    }

    function resetCreateForm() {
        if (!formRehatModal) return;
        const storeUrl = formRehatModal.getAttribute('data-store-url');
        const defaultTab = formRehatModal.getAttribute('data-default-tab') || 'artikel';

        formRehatModal.action = storeUrl;
        if (inputFormMethod) inputFormMethod.value = 'POST';
        if (modalTitle) modalTitle.textContent = 'Unggah Media Baru';

        formRehatModal.querySelectorAll('input[type="text"], input[type="hidden"][name="durasi"], textarea').forEach(el => {
            el.value = el.id === 'inputWarnaAudio' ? '#4F4F4F' : '';
        });
        formRehatModal.querySelectorAll('input[type="file"]').forEach(el => {
            el.value = '';
        });
        if (audioDropzoneText) {
            audioDropzoneText.innerHTML = defaultAudioDropzoneHtml;
        }

        ['rehatTagsRow', 'rehatTagsRowVideo', 'rehatTagsRowAudio'].forEach(id => {
            const row = document.getElementById(id);
            if (!row) return;
            row.querySelectorAll('.rehat-tag-pill:not(.rehat-tag-pill--add)').forEach((pill, idx) => {
                if (idx <= 2) {
                    pill.classList.remove('is-inactive');
                } else {
                    pill.classList.add('is-inactive');
                }
            });
        });

        setActiveFormat(defaultTab);
        syncVideoPreview({ manualTitleEdited: false });
        syncArtikelPreview({ manualTitleEdited: false });
    }

    function openEditModal(item) {
        if (!formRehatModal || !item) return;
        const updateBase = formRehatModal.getAttribute('data-update-base');
        const jenis = item.jenis_konten || 'artikel';

        formRehatModal.action = `${updateBase}/${item.id}`;
        if (inputFormMethod) inputFormMethod.value = 'PUT';
        if (modalTitle) modalTitle.textContent = 'Edit Konten Rehat';

        formRehatModal.querySelectorAll('input[type="file"]').forEach(el => {
            el.value = '';
        });
        if (audioDropzoneText) {
            audioDropzoneText.innerHTML = item.media_url
                ? `Berkas saat ini tersedia (unggah baru untuk mengganti)`
                : defaultAudioDropzoneHtml;
        }

        setActiveFormat(jenis);

        if (jenis === 'video') {
            document.getElementById('inputUrlVideo').value = item.url_sumber || item.media_url || '';
            document.getElementById('inputJudulVideo').value = item.judul || '';
            document.getElementById('inputKreatorVideo').value = item.kreator || '';
            document.getElementById('inputDurasiVideo').value = item.durasi_input || '';
            document.getElementById('inputDeskripsiVideo').value = item.deskripsi || '';
            syncVideoPreview({ manualTitleEdited: true, thumbOverride: item.thumbnail_url || '' });
        } else if (jenis === 'audio') {
            document.getElementById('inputJudulAudio').value = item.judul || '';
            document.getElementById('inputDeskripsiAudio').value = item.deskripsi || '';
            document.getElementById('inputPengisiSuara').value = item.kreator || '';
            document.getElementById('inputDurasiAudio').value = item.durasi_input || '';
            document.getElementById('inputWarnaAudio').value = item.warna || '#4F4F4F';
        } else {
            document.getElementById('inputUrlArtikel').value = item.url_sumber || item.media_url || '';
            document.getElementById('inputJudulArtikel').value = item.judul || '';
            document.getElementById('inputKreatorArtikel').value = item.kreator || '';
            document.getElementById('inputDeskripsiArtikel').value = item.deskripsi || '';
            syncArtikelPreview({ manualTitleEdited: true, thumbOverride: item.thumbnail_url || '' });
        }

        applyTagsToRow(getActiveTagsRow(jenis), item.kategori || []);
        openModal();
    }

    if (btnUnggah) {
        btnUnggah.addEventListener('click', function () {
            resetCreateForm();
            openModal();
        });
    }

    document.querySelectorAll('.rehat-btn--edit[data-rehat]').forEach(btn => {
        btn.addEventListener('click', function () {
            try {
                const payload = JSON.parse(this.getAttribute('data-rehat') || '{}');
                openEditModal(payload);
            } catch (e) {
                console.error('Gagal membaca data konten rehat:', e);
            }
        });
    });

    if (btnTutup) {
        btnTutup.addEventListener('click', closeModal);
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    }

    function bindFormatSelector(btn, format) {
        if (!btn) return;
        btn.addEventListener('click', function () {
            setActiveFormat(format);
        });
        btn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setActiveFormat(format);
            }
        });
    }

    bindFormatSelector(btnFormatVideo, 'video');
    bindFormatSelector(btnFormatAudio, 'audio');
    bindFormatSelector(btnFormatArtikel, 'artikel');

    const inputJudulAudio = document.getElementById('inputJudulAudio');
    const inputDurasiAudio = document.getElementById('inputDurasiAudio');
    const inputVideoFile = document.getElementById('inputVideoFile');
    const inputDurasiVideo = document.getElementById('inputDurasiVideo');

    function formatFileSize(bytes) {
        if (!bytes || bytes <= 0) return '0 KB';
        if (bytes >= 1024 * 1024) {
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        }
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    function detectMediaFileDuration(file, tagName, onDetected) {
        if (!file || typeof URL === 'undefined' || typeof URL.createObjectURL !== 'function') {
            return;
        }
        const objectUrl = URL.createObjectURL(file);
        const media = document.createElement(tagName);
        media.preload = 'metadata';

        const cleanup = () => {
            media.removeAttribute('src');
            URL.revokeObjectURL(objectUrl);
        };

        media.addEventListener('loadedmetadata', function () {
            const secs = Number.isFinite(media.duration) && media.duration > 0
                ? Math.round(media.duration)
                : null;
            cleanup();
            if (secs !== null) {
                onDetected(secs);
            }
        }, { once: true });

        media.addEventListener('error', cleanup, { once: true });
        media.src = objectUrl;
    }

    function renderAudioDropzoneFile(file, durationText) {
        if (!audioDropzoneText) return;
        audioDropzoneText.textContent = '';
        const label = document.createTextNode('Berkas terpilih: ');
        const strong = document.createElement('strong');
        const detail = durationText
            ? `${file.name} (${formatFileSize(file.size)} · ${durationText})`
            : `${file.name} (${formatFileSize(file.size)})`;
        strong.textContent = detail;
        const sep = document.createTextNode(' · ');
        const changeLink = document.createElement('a');
        changeLink.href = 'javascript:void(0)';
        changeLink.className = 'rehat-dropzone__link';
        changeLink.textContent = 'Ganti berkas';
        audioDropzoneText.append(label, strong, sep, changeLink);
    }

    function handleAudioFileSelected(file) {
        if (!file) {
            if (audioDropzoneText) {
                audioDropzoneText.innerHTML = defaultAudioDropzoneHtml;
            }
            if (inputDurasiAudio) {
                inputDurasiAudio.value = '';
            }
            return;
        }
        renderAudioDropzoneFile(file, '');
        if (inputJudulAudio && inputJudulAudio.value.trim() === '') {
            const suggested = slugToTitle(file.name);
            if (suggested) {
                inputJudulAudio.value = suggested;
            }
        }
        detectMediaFileDuration(file, 'audio', function (seconds) {
            if (inputDurasiAudio) {
                inputDurasiAudio.value = String(seconds);
            }
            renderAudioDropzoneFile(file, RehatMediaManager.formatTime(seconds));
        });
    }

    if (inputVideoFile) {
        inputVideoFile.addEventListener('change', function () {
            const selected = this.files && this.files.length > 0 ? this.files[0] : null;
            if (!selected) {
                if (inputDurasiVideo) inputDurasiVideo.value = '';
                return;
            }
            detectMediaFileDuration(selected, 'video', function (seconds) {
                if (inputDurasiVideo) {
                    inputDurasiVideo.value = String(seconds);
                }
            });
        });
    }

    if (audioFileInput) {
        audioFileInput.addEventListener('click', function (e) {
            e.stopPropagation();
        });
        audioFileInput.addEventListener('change', function () {
            const selected = this.files && this.files.length > 0 ? this.files[0] : null;
            handleAudioFileSelected(selected);
        });
    }

    if (audioDropzone && audioFileInput) {
        audioDropzone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                audioFileInput.click();
            }
        });
        audioDropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            audioDropzone.style.borderColor = '#76061C';
        });
        audioDropzone.addEventListener('dragleave', function () {
            audioDropzone.style.borderColor = '';
        });
        audioDropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            audioDropzone.style.borderColor = '';
            const files = e.dataTransfer ? e.dataTransfer.files : null;
            if (files && files.length > 0) {
                try {
                    audioFileInput.files = files;
                } catch (_) {}
                handleAudioFileSelected(files[0]);
            }
        });
    }

    document.querySelectorAll('[data-submit-status]').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!formRehatModal) return;

            const status = this.getAttribute('data-submit-status') || 'dipublikasi';
            if (inputStatusRehat) {
                inputStatusRehat.value = status;
            }

            const activeFormat = inputJenisKonten ? inputJenisKonten.value : 'artikel';
            const activeRow = getActiveTagsRow(activeFormat);
            if (kategoriInputsContainer) {
                kategoriInputsContainer.innerHTML = '';
                if (activeRow) {
                    activeRow.querySelectorAll('.rehat-tag-pill:not(.rehat-tag-pill--add):not(.is-inactive)').forEach(pill => {
                        const text = pill.querySelector('.rehat-tag-pill__text')?.textContent.trim() || '';
                        if (text !== '') {
                            const hidden = document.createElement('input');
                            hidden.type = 'hidden';
                            hidden.name = 'kategori[]';
                            hidden.value = text;
                            kategoriInputsContainer.appendChild(hidden);
                        }
                    });
                }
            }

            formRehatModal.submit();
        });
    });

    setActiveFormat(inputJenisKonten ? inputJenisKonten.value : 'artikel');

    function initTagPill(tagEl) {
        if (!tagEl || tagEl.classList.contains('rehat-tag-pill--add')) return;

        tagEl.addEventListener('click', function (e) {
            if (e.target.closest('.rehat-tag-pill__remove')) return;
            tagEl.classList.toggle('is-inactive');
        });

        const textSpan = tagEl.querySelector('span, .rehat-tag-pill__text');
        if (textSpan) {
            textSpan.setAttribute('title', 'Klik untuk pilih/batal, klik dua kali untuk ubah teks');
            textSpan.addEventListener('dblclick', function (e) {
                e.stopPropagation();
                const currentText = textSpan.textContent.trim();
                const newText = prompt('Ubah nama topik atau kategori masalah:', currentText);
                if (newText && newText.trim() !== '') {
                    textSpan.textContent = newText.trim();
                }
            });
        }

        const removeBtn = tagEl.querySelector('.rehat-tag-pill__remove');
        if (removeBtn) {
            removeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                tagEl.remove();
            });
        }
    }

    document.querySelectorAll('.rehat-tags-row .rehat-tag-pill:not(.rehat-tag-pill--add)').forEach(initTagPill);

    window.tambahTagInline = function (btn) {
        if (!btn) return;
        const row = btn.parentElement;
        if (!row) return;

        let existingInput = row.querySelector('.rehat-tag-input-inline');
        if (existingInput) {
            existingInput.focus();
            return;
        }

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'rehat-tag-input-inline';
        input.placeholder = 'Ketik topik...';
        row.insertBefore(input, btn);
        input.focus();

        let isCommitted = false;
        function commitTag() {
            if (isCommitted) return;
            isCommitted = true;
            const val = input.value.trim();
            input.remove();

            if (val !== '') {
                const tagEl = document.createElement('div');
                tagEl.className = 'rehat-tag-pill';
                tagEl.title = 'Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks';
                tagEl.setAttribute('role', 'button');
                tagEl.setAttribute('tabindex', '0');
                tagEl.innerHTML = `<span class="rehat-tag-pill__text"></span><button type="button" class="rehat-tag-pill__remove" aria-label="Hapus tag">&times;</button>`;
                tagEl.querySelector('.rehat-tag-pill__text').textContent = val;
                row.insertBefore(tagEl, btn);
                initTagPill(tagEl);
            }
        }

        input.addEventListener('keydown', function (evt) {
            if (evt.key === 'Enter') {
                evt.preventDefault();
                commitTag();
            } else if (evt.key === 'Escape') {
                isCommitted = true;
                input.remove();
            }
        });

        input.addEventListener('blur', function () {
            commitTag();
        });
    };

    function setupTagAddition(btnId, rowId) {
        const btn = document.getElementById(btnId);
        if (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                window.tambahTagInline(btn);
            });
        }
    }

    setupTagAddition('btnTambahTag', 'rehatTagsRow');
    setupTagAddition('btnTambahTagVideo', 'rehatTagsRowVideo');
    setupTagAddition('btnTambahTagAudio', 'rehatTagsRowAudio');

    const RehatMediaManager = {
        currentMedia: null,

        formatTime: function (seconds) {
            if (isNaN(seconds) || seconds < 0) return '00:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m < 10 ? '0' : ''}${m}:${s < 10 ? '0' : ''}${s}`;
        },

        updateSliderFill: function (slider, currentVal, maxVal) {
            if (!slider) return;
            const max = maxVal || parseFloat(slider.max) || 100;
            const pct = max > 0 ? (currentVal / max) * 100 : 0;
            const boundedPct = Math.min(100, Math.max(0, pct));
            slider.style.background = `linear-gradient(to right, #80001E 0%, #80001E ${boundedPct}%, #D9D4D0 ${boundedPct}%, #D9D4D0 100%)`;
        },

        pauseCurrentMedia: function () {
            if (!this.currentMedia) return;

            const oldId = this.currentMedia.id;
            const oldType = this.currentMedia.type;

            if (this.currentMedia.isYoutube && this.currentMedia.iframe) {
                this.currentMedia.iframe.removeAttribute('src');
                const posterWrap = document.getElementById(`videoPoster-${oldId}`);
                const videoPlayerWrap = document.getElementById(`videoPlayer-${oldId}`);
                if (videoPlayerWrap) videoPlayerWrap.style.display = 'none';
                if (posterWrap) posterWrap.style.display = '';
                this.setMediaUiStopped(oldId, oldType);
                this.currentMedia = null;
                return;
            }

            if (this.currentMedia.element) {
                try {
                    this.currentMedia.element.pause();
                } catch (e) {
                    console.warn('Error pausing media:', e);
                }
                this.setMediaUiPaused(oldId, oldType);
                this.currentMedia = null;
            }
        },

        setMediaUiPaused: function (id, type) {
            const card = document.getElementById(`rehatCard-${id}`);
            if (card) {
                card.classList.remove('is-playing');
                card.classList.add('is-paused');
            }

            const playButtons = document.querySelectorAll(`[data-media-id="${id}"]`);
            playButtons.forEach(btn => {
                const playIcon = btn.querySelector('.media-icon-play, .ctrl-icon-play');
                const pauseIcon = btn.querySelector('.media-icon-pause, .ctrl-icon-pause');
                if (playIcon) playIcon.style.display = '';
                if (pauseIcon) pauseIcon.style.display = 'none';
                btn.setAttribute('aria-label', 'Putar');
                btn.setAttribute('title', 'Putar');
            });
        },

        setMediaUiPlaying: function (id, type) {
            const card = document.getElementById(`rehatCard-${id}`);
            if (card) {
                card.classList.add('is-active-media');
                card.classList.add('is-playing');
                card.classList.remove('is-paused');
            }

            const playButtons = document.querySelectorAll(`[data-media-id="${id}"]`);
            playButtons.forEach(btn => {
                const playIcon = btn.querySelector('.media-icon-play, .ctrl-icon-play');
                const pauseIcon = btn.querySelector('.media-icon-pause, .ctrl-icon-pause');
                if (playIcon) playIcon.style.display = 'none';
                if (pauseIcon) pauseIcon.style.display = '';
                btn.setAttribute('aria-label', 'Jeda');
                btn.setAttribute('title', 'Jeda');
            });

            const statusBadge = document.getElementById(`playingStatus-${id}`);
            if (statusBadge) {
                statusBadge.style.display = 'inline-flex';
            }
        },

        setMediaUiStopped: function (id, type) {
            const card = document.getElementById(`rehatCard-${id}`);
            if (card) {
                card.classList.remove('is-active-media', 'is-playing', 'is-paused');
            }

            const playButtons = document.querySelectorAll(`[data-media-id="${id}"]`);
            playButtons.forEach(btn => {
                const playIcon = btn.querySelector('.media-icon-play, .ctrl-icon-play');
                const pauseIcon = btn.querySelector('.media-icon-pause, .ctrl-icon-pause');
                if (playIcon) playIcon.style.display = '';
                if (pauseIcon) pauseIcon.style.display = 'none';
                btn.setAttribute('aria-label', 'Putar');
                btn.setAttribute('title', 'Putar');
            });

            const statusBadge = document.getElementById(`playingStatus-${id}`);
            if (statusBadge) {
                statusBadge.style.display = 'none';
            }

            if (type === 'audio') {
                const audioBar = document.getElementById(`audioPlayerBar-${id}`);
                if (audioBar) audioBar.style.display = 'none';
            }
        },

        handleMediaError: function (id, type) {
            console.error(`Media gagal dimuat untuk ID: ${id} (${type})`);

            const errEl = document.getElementById(type === 'audio' ? `audioError-${id}` : `videoError-${id}`);
            if (errEl) {
                errEl.style.display = 'flex';
            }

            const playButtons = document.querySelectorAll(`[data-media-id="${id}"]`);
            playButtons.forEach(btn => {
                btn.disabled = true;
                btn.classList.add('is-disabled');
                btn.setAttribute('title', 'Media tidak dapat diputar');
            });

            this.setMediaUiStopped(id, type);
        }
    };

    const audioCards = document.querySelectorAll('.rehat-card[data-tipe="audio"]');

    audioCards.forEach(card => {
        const mediaId = card.getAttribute('data-media-id');
        const audioElement = document.getElementById(`audioElement-${mediaId}`);
        const playBtn = card.querySelector(`.rehat-play-pause-btn[data-media-id="${mediaId}"]`);
        const audioBar = document.getElementById(`audioPlayerBar-${mediaId}`);
        const progressSlider = document.getElementById(`audioProgress-${mediaId}`);
        const curTimeText = document.getElementById(`audioCurrentTime-${mediaId}`);
        const totalDurationText = document.getElementById(`audioTotalDuration-${mediaId}`);
        const volumeBtn = document.getElementById(`audioVolumeBtn-${mediaId}`);

        const audioThumb = card.querySelector('.rehat-card__audio-thumb');
        const cardDurationLabel = card.querySelector('.rehat-card__duration');

        if (!audioElement) return;

        function syncAudioDurationMetadata() {
            if (audioElement.duration && !isNaN(audioElement.duration) && isFinite(audioElement.duration)) {
                const formatted = RehatMediaManager.formatTime(audioElement.duration);
                if (progressSlider) {
                    progressSlider.max = audioElement.duration;
                }
                if (totalDurationText) {
                    totalDurationText.textContent = formatted;
                }
                if (cardDurationLabel) {
                    cardDurationLabel.textContent = `Durasi ${formatted}`;
                }
            }
        }

        function toggleAudioPlayback(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            if (playBtn && playBtn.disabled) return;

            if (!audioElement.paused) {
                audioElement.pause();
                RehatMediaManager.setMediaUiPaused(mediaId, 'audio');
                RehatMediaManager.currentMedia = null;
            } else {
                RehatMediaManager.pauseCurrentMedia();

                if (audioBar) {
                    audioBar.style.display = 'flex';
                }

                audioElement.play().then(() => {
                    RehatMediaManager.currentMedia = {
                        type: 'audio',
                        id: mediaId,
                        element: audioElement
                    };
                    RehatMediaManager.setMediaUiPlaying(mediaId, 'audio');
                }).catch(() => {
                    RehatMediaManager.handleMediaError(mediaId, 'audio');
                });
            }
        }

        if (audioThumb) {
            audioThumb.style.cursor = 'pointer';
            audioThumb.addEventListener('click', function (e) {
                if (e.target.closest('.rehat-play-pause-btn')) return;
                toggleAudioPlayback(e);
            });
        }

        RehatMediaManager.updateSliderFill(progressSlider, 0, progressSlider?.max || 100);

        audioElement.addEventListener('loadedmetadata', syncAudioDurationMetadata);
        if (audioElement.readyState >= 1) {
            syncAudioDurationMetadata();
        }

        audioElement.addEventListener('timeupdate', function () {
            if (curTimeText) {
                curTimeText.textContent = RehatMediaManager.formatTime(audioElement.currentTime);
            }
            if (progressSlider && !progressSlider.matches(':active')) {
                progressSlider.value = audioElement.currentTime;
                RehatMediaManager.updateSliderFill(progressSlider, audioElement.currentTime, progressSlider.max);
            }
        });

        if (progressSlider) {
            progressSlider.addEventListener('input', function () {
                const targetTime = parseFloat(this.value);
                if (curTimeText) {
                    curTimeText.textContent = RehatMediaManager.formatTime(targetTime);
                }
                RehatMediaManager.updateSliderFill(this, targetTime, this.max);
            });

            progressSlider.addEventListener('change', function () {
                audioElement.currentTime = parseFloat(this.value);
            });
        }

        audioElement.addEventListener('ended', function () {
            RehatMediaManager.setMediaUiStopped(mediaId, 'audio');
            if (progressSlider) {
                progressSlider.value = 0;
                RehatMediaManager.updateSliderFill(progressSlider, 0, progressSlider.max);
            }
            if (curTimeText) {
                curTimeText.textContent = '00:00';
            }
            RehatMediaManager.currentMedia = null;
        });

        audioElement.addEventListener('error', function () {
            RehatMediaManager.handleMediaError(mediaId, 'audio');
        });

        if (volumeBtn) {
            volumeBtn.addEventListener('click', function () {
                audioElement.muted = !audioElement.muted;
                const icon = volumeBtn.querySelector('.material-icons-round');
                if (icon) {
                    icon.textContent = audioElement.muted ? 'volume_off' : 'volume_up';
                }
            });
        }

        if (playBtn) {
            playBtn.addEventListener('click', toggleAudioPlayback);
        }
    });

    const videoCards = document.querySelectorAll('.rehat-card[data-tipe="video"]');

    videoCards.forEach(card => {
        const mediaId = card.getAttribute('data-media-id');
        const videoElement = document.getElementById(`videoElement-${mediaId}`);
        const videoIframe = document.getElementById(`videoIframe-${mediaId}`);
        const posterWrap = document.getElementById(`videoPoster-${mediaId}`);
        const videoPlayerWrap = document.getElementById(`videoPlayer-${mediaId}`);
        const posterPlayBtn = document.getElementById(`btnPosterPlay-${mediaId}`);
        const ctrlPlayBtn = document.getElementById(`videoPlayBtn-${mediaId}`);
        const progressSlider = document.getElementById(`videoProgress-${mediaId}`);
        const curTimeText = document.getElementById(`videoCurTime-${mediaId}`);
        const durTimeText = document.getElementById(`videoDurTime-${mediaId}`);
        const volBtn = document.getElementById(`videoVolBtn-${mediaId}`);
        const fullscreenBtn = document.getElementById(`videoFullscreenBtn-${mediaId}`);
        const cardDurationLabel = card.querySelector('.rehat-card__duration');

        if (videoIframe && !videoElement) {
            if (posterPlayBtn) {
                posterPlayBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();

                    RehatMediaManager.pauseCurrentMedia();

                    const embedSrc = videoIframe.getAttribute('data-embed-src') || '';
                    if (!embedSrc) {
                        RehatMediaManager.handleMediaError(mediaId, 'video');
                        return;
                    }

                    videoIframe.setAttribute('src', embedSrc);
                    if (posterWrap) posterWrap.style.display = 'none';
                    if (videoPlayerWrap) videoPlayerWrap.style.display = 'flex';

                    RehatMediaManager.currentMedia = {
                        type: 'video',
                        id: mediaId,
                        isYoutube: true,
                        iframe: videoIframe
                    };
                    RehatMediaManager.setMediaUiPlaying(mediaId, 'video');
                });
            }

            if (fullscreenBtn && videoPlayerWrap) {
                fullscreenBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (!document.fullscreenElement) {
                        if (videoPlayerWrap.requestFullscreen) {
                            videoPlayerWrap.requestFullscreen();
                        } else if (videoPlayerWrap.webkitRequestFullscreen) {
                            videoPlayerWrap.webkitRequestFullscreen();
                        } else if (videoIframe.requestFullscreen) {
                            videoIframe.requestFullscreen();
                        }
                    } else if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                });

                document.addEventListener('fullscreenchange', function () {
                    const icon = fullscreenBtn.querySelector('.material-icons-round');
                    if (!icon) return;
                    const isThisFullscreen = document.fullscreenElement === videoPlayerWrap ||
                        document.fullscreenElement === videoIframe;
                    icon.textContent = isThisFullscreen ? 'fullscreen_exit' : 'fullscreen';
                });
            }
            return;
        }

        if (!videoElement) return;

        RehatMediaManager.updateSliderFill(progressSlider, 0, progressSlider?.max || 100);

        function syncVideoDurationMetadata() {
            if (videoElement.duration && !isNaN(videoElement.duration) && isFinite(videoElement.duration)) {
                const formatted = RehatMediaManager.formatTime(videoElement.duration);
                if (progressSlider) {
                    progressSlider.max = videoElement.duration;
                }
                if (durTimeText) {
                    durTimeText.textContent = formatted;
                }
                if (cardDurationLabel) {
                    cardDurationLabel.textContent = `Durasi ${formatted}`;
                }
            }
        }

        videoElement.addEventListener('loadedmetadata', syncVideoDurationMetadata);
        if (videoElement.readyState >= 1) {
            syncVideoDurationMetadata();
        }

        videoElement.addEventListener('timeupdate', function () {
            if (curTimeText) {
                curTimeText.textContent = RehatMediaManager.formatTime(videoElement.currentTime);
            }
            if (progressSlider && !progressSlider.matches(':active')) {
                progressSlider.value = videoElement.currentTime;
                RehatMediaManager.updateSliderFill(progressSlider, videoElement.currentTime, progressSlider.max);
            }
        });

        if (progressSlider) {
            progressSlider.addEventListener('input', function () {
                const targetTime = parseFloat(this.value);
                if (curTimeText) {
                    curTimeText.textContent = RehatMediaManager.formatTime(targetTime);
                }
                RehatMediaManager.updateSliderFill(this, targetTime, this.max);
            });

            progressSlider.addEventListener('change', function () {
                videoElement.currentTime = parseFloat(this.value);
            });
        }

        videoElement.addEventListener('ended', function () {
            RehatMediaManager.setMediaUiPaused(mediaId, 'video');
            RehatMediaManager.currentMedia = null;
        });

        videoElement.addEventListener('error', function () {
            RehatMediaManager.handleMediaError(mediaId, 'video');
        });

        function toggleVideoPlay() {
            if (posterPlayBtn && posterPlayBtn.disabled) return;

            if (!videoElement.paused) {

                videoElement.pause();
                RehatMediaManager.setMediaUiPaused(mediaId, 'video');
                RehatMediaManager.currentMedia = null;
            } else {

                RehatMediaManager.pauseCurrentMedia();

                if (posterWrap) posterWrap.style.display = 'none';
                if (videoPlayerWrap) videoPlayerWrap.style.display = 'flex';

                videoElement.play().then(() => {
                    RehatMediaManager.currentMedia = {
                        type: 'video',
                        id: mediaId,
                        element: videoElement
                    };
                    RehatMediaManager.setMediaUiPlaying(mediaId, 'video');
                }).catch(err => {
                    RehatMediaManager.handleMediaError(mediaId, 'video');
                });
            }
        }

        if (posterPlayBtn) {
            posterPlayBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                toggleVideoPlay();
            });
        }

        if (ctrlPlayBtn) {
            ctrlPlayBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                toggleVideoPlay();
            });
        }

        videoElement.addEventListener('click', function (e) {
            e.preventDefault();
            toggleVideoPlay();
        });

        if (volBtn) {
            volBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                videoElement.muted = !videoElement.muted;
                const icon = volBtn.querySelector('.material-icons-round');
                if (icon) {
                    icon.textContent = videoElement.muted ? 'volume_off' : 'volume_up';
                }
            });
        }

        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (!document.fullscreenElement) {
                    if (videoPlayerWrap.requestFullscreen) {
                        videoPlayerWrap.requestFullscreen();
                    } else if (videoElement.requestFullscreen) {
                        videoElement.requestFullscreen();
                    } else if (videoElement.webkitEnterFullscreen) {
                        videoElement.webkitEnterFullscreen();
                    }
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                }
            });
        }
    });

    const rehatTabs = document.querySelectorAll('.rehat-tab');
    rehatTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            RehatMediaManager.pauseCurrentMedia();
        });
    });

    const sidebarLinks = document.querySelectorAll('.sidebar-nav__item');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function () {
            RehatMediaManager.pauseCurrentMedia();
        });
    });

     window.addEventListener('beforeunload', function () {
        RehatMediaManager.pauseCurrentMedia();
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            RehatMediaManager.pauseCurrentMedia();
        }
    });
});
