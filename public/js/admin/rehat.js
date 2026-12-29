document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('searchRehat');
    const btnUnggah = document.getElementById('btnUnggahKonten');

    // ================================
    // PENCARIAN KONTEN
    // ================================

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.rehat-card');

            cards.forEach(card => {
                const title = card.querySelector('.rehat-card__title')?.textContent.toLowerCase() || '';
                card.style.display = title.includes(query) ? 'flex' : 'none';
            });
        });
    }

    // ================================
    // MODAL UNGGAH
    // ================================

    const modal = document.getElementById('modalUnggahMedia');
    const btnTutup = document.getElementById('btnTutupModal');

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

    if (btnUnggah) {
        btnUnggah.addEventListener('click', openModal);
    }

    if (btnTutup) {
        btnTutup.addEventListener('click', closeModal);
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    }

    // ================================
    // PILIH FORMAT KONTEN
    // ================================

    const btnFormatAudio = document.getElementById('btnFormatAudio');
    const btnFormatVideo = document.getElementById('btnFormatVideo');
    const btnFormatArtikel = document.getElementById('btnFormatArtikel');

    const formSectionAudio = document.getElementById('formSectionAudio');
    const formSectionVideo = document.getElementById('formSectionVideo');
    const formSectionArtikel = document.getElementById('formSectionArtikel');

    const jenisKontenInput = document.getElementById('jenisKontenInput');

    const formatSections = {
        audio: formSectionAudio,
        video: formSectionVideo,
        artikel: formSectionArtikel
    };

    function setActiveFormat(format) {
        if (!formatSections[format]) return;

        [btnFormatAudio, btnFormatVideo, btnFormatArtikel].forEach(btn => {
            if (btn) btn.classList.remove('is-active');
        });

        Object.entries(formatSections).forEach(([key, section]) => {
            if (!section) return;

            const aktif = key === format;

            section.style.display = aktif ? 'block' : 'none';

            section.querySelectorAll('input, textarea, select').forEach(field => {
                field.disabled = !aktif;
            });
        });

        const activeButton = {
            audio: btnFormatAudio,
            video: btnFormatVideo,
            artikel: btnFormatArtikel
        }[format];

        if (activeButton) {
            activeButton.classList.add('is-active');
        }

        if (jenisKontenInput) {
            jenisKontenInput.value = format;
        }
    }

    if (btnFormatVideo) {
        btnFormatVideo.addEventListener('click', function () {
            setActiveFormat('video');
        });
    }

    if (btnFormatAudio) {
        btnFormatAudio.addEventListener('click', function () {
            setActiveFormat('audio');
        });
    }

    if (btnFormatArtikel) {
        btnFormatArtikel.addEventListener('click', function () {
            setActiveFormat('artikel');
        });
    }

    const formatAwal =
        btnFormatAudio?.classList.contains('is-active') ? 'audio' :
        btnFormatVideo?.classList.contains('is-active') ? 'video' :
        'artikel';

    setActiveFormat(formatAwal);

    // ================================
    // TAG / KATEGORI
    // ================================

    function initTagPill(tagEl) {
        if (!tagEl || tagEl.classList.contains('rehat-tag-pill--add')) return;

        tagEl.removeAttribute('onclick');

        const textSpan = tagEl.querySelector('.rehat-tag-pill__text, span');

        if (textSpan) {
            textSpan.removeAttribute('ondblclick');

            textSpan.setAttribute(
                'title',
                'Klik untuk pilih/batal, klik dua kali untuk ubah teks'
            );

            textSpan.addEventListener('dblclick', function (e) {
                e.stopPropagation();

                const currentText = textSpan.textContent.trim();

                const newText = prompt(
                    'Ubah nama topik atau kategori masalah:',
                    currentText
                );

                if (newText && newText.trim() !== '') {
                    textSpan.textContent = newText.trim();
                }
            });
        }

        const removeBtn = tagEl.querySelector('.rehat-tag-pill__remove');

        if (removeBtn) {
            removeBtn.removeAttribute('onclick');

            removeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                tagEl.remove();
            });
        }

        tagEl.addEventListener('click', function (e) {
            if (e.target.closest('.rehat-tag-pill__remove')) return;

            tagEl.classList.toggle('is-inactive');
        });
    }

    document.querySelectorAll(
        '.rehat-tags-row .rehat-tag-pill:not(.rehat-tag-pill--add)'
    ).forEach(initTagPill);

    // ================================
    // TAMBAH TAG BARU
    // ================================

    window.tambahTagInline = function (btn) {
        if (!btn) return;

        const row = btn.parentElement;
        if (!row) return;

        const existingInput = row.querySelector('.rehat-tag-input-inline');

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

            if (!val) return;

            const tagEl = document.createElement('div');

            tagEl.className = 'rehat-tag-pill';
            tagEl.title = 'Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks';
            tagEl.setAttribute('role', 'button');
            tagEl.setAttribute('tabindex', '0');

            const span = document.createElement('span');
            span.className = 'rehat-tag-pill__text';
            span.textContent = val;

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'rehat-tag-pill__remove';
            removeBtn.setAttribute('aria-label', 'Hapus tag');
            removeBtn.textContent = '×';

            tagEl.append(span, removeBtn);

            row.insertBefore(tagEl, btn);

            initTagPill(tagEl);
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

        input.addEventListener('blur', commitTag);
    };

    function setupTagAddition(btnId) {
        const btn = document.getElementById(btnId);

        if (!btn) return;

        btn.removeAttribute('onclick');

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            window.tambahTagInline(btn);
        });
    }

    setupTagAddition('btnTambahTag');
    setupTagAddition('btnTambahTagVideo');

    // ================================
    // SUBMIT FORM REHAT
    // ================================

    const formRehat = document.getElementById('formRehat');
    const statusRehatInput = document.getElementById('statusRehatInput');

    if (formRehat) {
        formRehat.addEventListener('submit', function (e) {
            const format = jenisKontenInput?.value;
            const section = formatSections[format];

            if (!section) {
                e.preventDefault();
                alert('Format konten tidak valid.');
                return;
            }

            const submitter = e.submitter;

            if (submitter?.dataset.status && statusRehatInput) {
                statusRehatInput.value = submitter.dataset.status;
            }

            formRehat.querySelectorAll('.kategori-generated').forEach(input => {
                input.remove();
            });

            const tagRow = section.querySelector('.rehat-tags-row');

            if (tagRow) {
                tagRow.querySelectorAll(
                    '.rehat-tag-pill:not(.rehat-tag-pill--add)'
                ).forEach(tag => {
                    if (tag.classList.contains('is-inactive')) return;

                    const text = tag.querySelector(
                        '.rehat-tag-pill__text, span'
                    )?.textContent.trim();

                    if (!text) return;

                    const input = document.createElement('input');

                    input.type = 'hidden';
                    input.name = 'kategori[]';
                    input.value = text;
                    input.className = 'kategori-generated';

                    formRehat.appendChild(input);
                });
            }
        });
    }


    // ================================
    // EDIT KONTEN REHAT
    // ================================

    const methodRehatInput = document.getElementById('methodRehatInput');
    const modalTitle = document.getElementById('modalUnggahTitle');

    function isiTagEdit(rowId, tags) {
        const row = document.getElementById(rowId);
        if (!row) return;

        const addButton = row.querySelector('.rehat-tag-pill--add');
        if (!addButton) return;

        row.querySelectorAll('.rehat-tag-pill:not(.rehat-tag-pill--add)')
            .forEach(tag => tag.remove());

        (tags || []).forEach(nama => {
            const tag = document.createElement('div');
            tag.className = 'rehat-tag-pill';

            const span = document.createElement('span');
            span.className = 'rehat-tag-pill__text';
            span.textContent = nama;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'rehat-tag-pill__remove';
            remove.setAttribute('aria-label', 'Hapus tag');
            remove.textContent = '×';

            tag.append(span, remove);
            row.insertBefore(tag, addButton);

            initTagPill(tag);
        });
    }

    function openEditModal(item) {
        if (!formRehat || !item) return;

        const updateBase = formRehat.dataset.updateBase;
        if (!updateBase || !item.id) return;

        formRehat.action = `${updateBase}/${item.id}`;

        if (methodRehatInput) {
            methodRehatInput.disabled = false;
            methodRehatInput.value = 'PUT';
        }

        if (modalTitle) {
            modalTitle.textContent = 'Edit Konten Rehat';
        }

        if (statusRehatInput) {
            statusRehatInput.value =
                item.status === 'dipublikasi' ? 'dipublikasi' : 'draf';
        }

        const jenis = item.jenis_konten || 'artikel';

        setActiveFormat(jenis);

        // Kosongkan file input. File lama tetap dipertahankan
        // oleh controller jika tidak ada file pengganti.
        formRehat.querySelectorAll('input[type="file"]').forEach(input => {
            input.value = '';
        });

        // Thumbnail tidak dapat diisi kembali ke input file.
        // Thumbnail lama tetap dipertahankan oleh controller.

        if (jenis === 'artikel') {
            document.getElementById('inputUrlArtikel').value =
                item.url_sumber || '';

            document.getElementById('inputJudulArtikel').value =
                item.judul || '';

            document.getElementById('inputDeskripsiArtikel').value =
                item.deskripsi || '';

            isiTagEdit('rehatTagsRow', item.kategori || []);

        } else if (jenis === 'video') {
            document.getElementById('inputUrlVideo').value =
                item.url_sumber || '';

            document.getElementById('inputJudulVideo').value =
                item.judul || '';

            document.getElementById('inputDeskripsiVideo').value =
                item.deskripsi || '';

            isiTagEdit('rehatTagsRowVideo', item.kategori || []);

        } else if (jenis === 'audio') {
            document.getElementById('inputJudulAudio').value =
                item.judul || '';

            document.getElementById('inputUrlAudio').value = item.url_sumber || '';

            document.getElementById('inputDeskripsiAudio').value =
                item.deskripsi || '';

            document.getElementById('inputPengisiSuara').value =
                item.kreator || '';

            document.getElementById('inputDurasiAudio').value =
                item.durasi_input || '';
        }

        openModal();
    }

    document.querySelectorAll('.rehat-btn--edit[data-rehat]').forEach(btn => {
        btn.addEventListener('click', function () {
            try {
                const item = JSON.parse(this.dataset.rehat || '{}');
                openEditModal(item);
            } catch (error) {
                console.error('Gagal membuka data edit Rehat:', error);
                alert('Data konten gagal dibaca.');
            }
        });
    });

    // Kembalikan form ke mode unggah ketika modal ditutup
    function resetModeEdit() {
        if (!formRehat) return;

        formRehat.action = formRehat.dataset.storeUrl;

        if (methodRehatInput) {
            methodRehatInput.disabled = true;
            methodRehatInput.value = 'PUT';
        }

        if (modalTitle) {
            modalTitle.textContent = 'Unggah Media Baru';
        }
    }

    if (btnUnggah) {
        btnUnggah.addEventListener('click', resetModeEdit);
    }

    if (btnTutup) {
        btnTutup.addEventListener('click', resetModeEdit);
    }

    // ================================
    // MEDIA MANAGER
    // ================================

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
            if (this.currentMedia && this.currentMedia.element) {
                try {
                    this.currentMedia.element.pause();
                } catch (e) {
                    console.warn('Error pausing media:', e);
                }

                const oldId = this.currentMedia.id;
                const oldType = this.currentMedia.type;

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

            const errEl = document.getElementById(
                type === 'audio' ? `audioError-${id}` : `videoError-${id}`
            );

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

    // ================================
    // AUDIO PLAYER
    // ================================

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

        if (!audioElement) return;

        RehatMediaManager.updateSliderFill(progressSlider, 0, progressSlider?.max || 100);

        audioElement.addEventListener('loadedmetadata', function () {
            if (audioElement.duration && !isNaN(audioElement.duration) && isFinite(audioElement.duration)) {
                if (progressSlider) progressSlider.max = audioElement.duration;

                if (totalDurationText) {
                    totalDurationText.textContent = RehatMediaManager.formatTime(audioElement.duration);
                }
            }
        });

        audioElement.addEventListener('timeupdate', function () {
            if (curTimeText) {
                curTimeText.textContent = RehatMediaManager.formatTime(audioElement.currentTime);
            }

            if (progressSlider && !progressSlider.matches(':active')) {
                progressSlider.value = audioElement.currentTime;

                RehatMediaManager.updateSliderFill(
                    progressSlider,
                    audioElement.currentTime,
                    progressSlider.max
                );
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
            playBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();

                if (playBtn.disabled) return;

                if (!audioElement.paused) {
                    audioElement.pause();
                    RehatMediaManager.setMediaUiPaused(mediaId, 'audio');
                    RehatMediaManager.currentMedia = null;
                } else {
                    RehatMediaManager.pauseCurrentMedia();

                    if (audioBar) audioBar.style.display = 'flex';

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
            });
        }
    });

    // ================================
    // VIDEO PLAYER
    // ================================

    const videoCards = document.querySelectorAll('.rehat-card[data-tipe="video"]');

    videoCards.forEach(card => {
        const mediaId = card.getAttribute('data-media-id');
        const videoElement = document.getElementById(`videoElement-${mediaId}`);
        const posterWrap = document.getElementById(`videoPoster-${mediaId}`);
        const videoPlayerWrap = document.getElementById(`videoPlayer-${mediaId}`);
        const posterPlayBtn = document.getElementById(`btnPosterPlay-${mediaId}`);
        const ctrlPlayBtn = document.getElementById(`videoPlayBtn-${mediaId}`);
        const progressSlider = document.getElementById(`videoProgress-${mediaId}`);
        const curTimeText = document.getElementById(`videoCurTime-${mediaId}`);
        const durTimeText = document.getElementById(`videoDurTime-${mediaId}`);
        const volBtn = document.getElementById(`videoVolBtn-${mediaId}`);
        const fullscreenBtn = document.getElementById(`videoFullscreenBtn-${mediaId}`);


        if (!videoElement) {
            const embedFrame = videoPlayerWrap?.querySelector('iframe');

            if (embedFrame && posterPlayBtn) {
                posterPlayBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();

                    // Hentikan media sebelumnya.
                    RehatMediaManager.pauseCurrentMedia();

                    if (posterWrap) posterWrap.style.display = 'none';
                    if (videoPlayerWrap) videoPlayerWrap.style.display = 'flex';

                    const embedUrl = embedFrame.dataset.embedUrl;

                    if (embedUrl && !embedFrame.getAttribute('src')) {
                        embedFrame.src = embedUrl;
                    }

                    // Daftarkan iframe sebagai media yang sedang aktif.
                    RehatMediaManager.currentMedia = {
                        type: 'video',
                        id: mediaId,

                        element: {
                            pause: function () {
                                // Hentikan pemutaran iframe.
                                embedFrame.removeAttribute('src');

                                // Kembalikan tampilan ke thumbnail.
                                if (videoPlayerWrap) {
                                    videoPlayerWrap.style.display = 'none';
                                }

                                if (posterWrap) {
                                    posterWrap.style.display = 'block';
                                }
                            }
                        }
                    };

                    RehatMediaManager.setMediaUiPlaying(mediaId, 'video');
                });
            }

            return;
        }

        RehatMediaManager.updateSliderFill(progressSlider, 0, progressSlider?.max || 100);

        videoElement.addEventListener('loadedmetadata', function () {
            if (videoElement.duration && !isNaN(videoElement.duration) && isFinite(videoElement.duration)) {
                if (progressSlider) progressSlider.max = videoElement.duration;

                if (durTimeText) {
                    durTimeText.textContent = RehatMediaManager.formatTime(videoElement.duration);
                }
            }
        });

        videoElement.addEventListener('timeupdate', function () {
            if (curTimeText) {
                curTimeText.textContent = RehatMediaManager.formatTime(videoElement.currentTime);
            }

            if (progressSlider && !progressSlider.matches(':active')) {
                progressSlider.value = videoElement.currentTime;

                RehatMediaManager.updateSliderFill(
                    progressSlider,
                    videoElement.currentTime,
                    progressSlider.max
                );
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
                }).catch(() => {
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
                    if (videoPlayerWrap?.requestFullscreen) {
                        videoPlayerWrap.requestFullscreen();
                    } else if (videoElement.requestFullscreen) {
                        videoElement.requestFullscreen();
                    } else if (videoElement.webkitEnterFullscreen) {
                        videoElement.webkitEnterFullscreen();
                    }
                } else if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            });
        }
    });

    // ================================
    // PAUSE MEDIA SAAT PINDAH HALAMAN
    // ================================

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
