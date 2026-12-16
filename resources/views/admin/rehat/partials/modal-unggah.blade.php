@php
    $daftarKategori = !empty($kategoriList)
        ? $kategoriList
        : ['Healing', 'Tugas Akhir', 'Kecemasan Karir', 'Relaksasi', 'Tidur'];
    $videoThumbDefault = file_exists(public_path('images/admin/rehat/video-1.jpg'))
        ? asset('images/admin/rehat/video-1.jpg') . '?v=' . filemtime(public_path('images/admin/rehat/video-1.jpg'))
        : '';
    $artikelThumbDefault = file_exists(public_path('images/admin/rehat/artikel-1.jpg'))
        ? asset('images/admin/rehat/artikel-1.jpg') . '?v=' . filemtime(public_path('images/admin/rehat/artikel-1.jpg'))
        : '';
@endphp

<div class="rehat-modal-backdrop {{ request()->query('modal') === 'unggah' || $errors->any() ? 'is-open' : '' }}" id="modalUnggahMedia" role="dialog" aria-modal="true" aria-labelledby="modalUnggahTitle">
    <div class="rehat-modal">

        <div class="rehat-modal__header">
            <h2 class="rehat-modal__title" id="modalUnggahTitle">Unggah Media Baru</h2>
            <button type="button" class="rehat-modal__close" id="btnTutupModal" aria-label="Tutup Modal">&times;</button>
        </div>
        <hr class="rehat-modal__divider">

        <form method="POST"
              action="{{ route('admin.rehat.store') }}"
              enctype="multipart/form-data"
              id="formRehatModal"
              data-store-url="{{ route('admin.rehat.store') }}"
              data-update-base="{{ url('/admin/rehat') }}"
              data-default-tab="{{ $tab }}">
            @csrf
            <input type="hidden" name="_method" id="inputFormMethod" value="POST">
            <input type="hidden" name="jenis_konten" id="inputJenisKonten" value="{{ old('jenis_konten', $tab) }}">
            <input type="hidden" name="status" id="inputStatusRehat" value="{{ old('status', 'dipublikasi') }}">
            <div id="rehatKategoriInputs"></div>

            <div class="rehat-modal__body">

                <div class="rehat-form-group">
                    <h3 class="rehat-format-title">Format Media</h3>
                    <div class="rehat-format-grid">

                        <div class="rehat-format-card rehat-format-card--audio {{ old('jenis_konten', $tab) === 'audio' ? 'is-active' : '' }}" id="btnFormatAudio" role="button" tabindex="0">
                            <div class="rehat-format-card__header">
                                <span class="material-icons-round rehat-format-card__icon">graphic_eq</span>
                                <span class="rehat-format-card__name">Musik/Audio</span>
                            </div>
                            <p class="rehat-format-card__sub">.mp3, WAV, aac (Maks 50MB)</p>
                        </div>

                        <div class="rehat-format-card rehat-format-card--video {{ old('jenis_konten', $tab) === 'video' ? 'is-active' : '' }}" id="btnFormatVideo" role="button" tabindex="0">
                            <div class="rehat-format-card__header">
                                <span class="material-icons-round rehat-format-card__icon">smart_display</span>
                                <span class="rehat-format-card__name">Video</span>
                            </div>
                            <p class="rehat-format-card__sub">Unggah video / tautan YouTube</p>
                        </div>

                        <div class="rehat-format-card rehat-format-card--article {{ old('jenis_konten', $tab) === 'artikel' || empty($tab) ? 'is-active' : '' }}" id="btnFormatArtikel" role="button" tabindex="0">
                            <div class="rehat-format-card__header">
                                <span class="material-icons-round rehat-format-card__icon">post_add</span>
                                <span class="rehat-format-card__name">Artikel & Tips</span>
                            </div>
                            <p class="rehat-format-card__sub">Tautkan artikel & tips</p>
                        </div>
                    </div>
                </div>

                {{-- SECTION: VIDEO --}}
                <div class="rehat-form-section" id="formSectionVideo" style="{{ old('jenis_konten', $tab) === 'video' ? 'display: block;' : 'display: none;' }}">

                    <div class="rehat-form-group">
                        <label for="inputUrlVideo" class="rehat-form-label">URL TAUTAN YOUTUBE / VIDEO</label>
                        <input type="text"
                               id="inputUrlVideo"
                               name="url_sumber"
                               class="rehat-form-input"
                               placeholder="https://www.youtube.com/watch?v=..."
                               value="{{ old('jenis_konten') === 'video' ? old('url_sumber', '') : '' }}">
                    </div>

                    <div class="rehat-preview-box" id="previewBoxVideo">
                        <span class="rehat-preview-box__label">PRATINJAU</span>
                        <div class="rehat-preview-box__content">
                            <div class="rehat-preview-box__thumb-wrapper">
                                <img id="previewThumbVideo"
                                     src="{{ $videoThumbDefault }}"
                                     data-default-thumb="{{ $videoThumbDefault }}"
                                     alt="Pratinjau Video"
                                     class="rehat-preview-box__thumb"
                                     @if($videoThumbDefault === '') style="display: none;" @endif>
                                <div class="rehat-preview-box__thumb-placeholder" id="previewThumbVideoPlaceholder" @if($videoThumbDefault !== '') style="display: none;" @endif></div>
                            </div>
                            <div class="rehat-preview-box__meta">
                                <a href="#"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   id="previewDomainVideo"
                                   data-default-domain="youtube.com"
                                   class="rehat-preview-box__domain">youtube.com</a>
                                <h4 id="previewTitleVideo"
                                    data-default-title="Judul video akan tampil di sini"
                                    class="rehat-preview-box__title">Judul video akan tampil di sini</h4>
                                <p id="previewDescVideo"
                                   data-default-desc="Deskripsi video akan tampil di sini"
                                   class="rehat-preview-box__desc">Deskripsi video akan tampil di sini</p>
                            </div>
                        </div>
                    </div>

                    <div class="rehat-form-row-2col">
                        <div class="rehat-form-group">
                            <label for="inputVideoFile" class="rehat-form-label">UNGGAH BERKAS VIDEO (OPSIONAL)</label>
                            <input type="file"
                                   id="inputVideoFile"
                                   name="media_file"
                                   accept=".mp4,.webm"
                                   class="rehat-form-input">
                        </div>
                        <div class="rehat-form-group">
                            <label for="inputVideoThumbFile" class="rehat-form-label">THUMBNAIL VIDEO (OPSIONAL)</label>
                            <input type="file"
                                   id="inputVideoThumbFile"
                                   name="gambar_file"
                                   accept=".jpg,.jpeg,.png,.webp"
                                   class="rehat-form-input">
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputJudulVideo" class="rehat-form-label">JUDUL VIDEO</label>
                        <input type="text"
                               id="inputJudulVideo"
                               name="judul"
                               class="rehat-form-input"
                               placeholder="Masukkan judul video"
                               value="{{ old('jenis_konten') === 'video' ? old('judul', '') : '' }}">
                    </div>

                    <div class="rehat-form-row-2col">
                        <div class="rehat-form-group">
                            <label for="inputKreatorVideo" class="rehat-form-label">PEMBUAT / KREATOR</label>
                            <input type="text"
                                   id="inputKreatorVideo"
                                   name="kreator"
                                   class="rehat-form-input"
                                   placeholder="Nama pemateri/kreator"
                                   value="{{ old('jenis_konten') === 'video' ? old('kreator', '') : '' }}">
                        </div>
                        <div class="rehat-form-group">
                            <label for="inputDurasiVideo" class="rehat-form-label">DURASI (MM:SS)</label>
                            <input type="text"
                                   id="inputDurasiVideo"
                                   name="durasi"
                                   class="rehat-form-input"
                                   placeholder="10:00"
                                   value="{{ old('jenis_konten') === 'video' ? old('durasi', '') : '' }}">
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label class="rehat-form-label rehat-form-label--case">Kategori & Topik masalah</label>
                        <div class="rehat-tags-row" id="rehatTagsRowVideo">
                            @foreach($daftarKategori as $idx => $tag)
                                <div class="rehat-tag-pill {{ $idx > 2 ? 'is-inactive' : '' }}"
                                     role="button"
                                     tabindex="0"
                                     title="Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks">
                                    <span class="rehat-tag-pill__text">{{ $tag }}</span>
                                    <button type="button" class="rehat-tag-pill__remove" aria-label="Hapus tag">&times;</button>
                                </div>
                            @endforeach
                            <button type="button" class="rehat-tag-pill rehat-tag-pill--add" id="btnTambahTagVideo">
                                <span>Tambah +</span>
                            </button>
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputDeskripsiVideo" class="rehat-form-label">DESKRIPSI</label>
                        <textarea id="inputDeskripsiVideo"
                                  name="deskripsi"
                                  rows="3"
                                  class="rehat-form-textarea"
                                  placeholder="Tulis deskripsi singkat video...">{{ old('jenis_konten') === 'video' ? old('deskripsi', '') : '' }}</textarea>
                    </div>

                    <div class="rehat-modal__actions">
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--draf" data-submit-status="draf">
                            DRAF
                        </button>
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--terbitkan" data-submit-status="dipublikasi">
                            TERBITKAN
                        </button>
                    </div>
                </div>

                {{-- SECTION: AUDIO --}}
                <div class="rehat-form-section" id="formSectionAudio" style="{{ old('jenis_konten', $tab) === 'audio' ? 'display: block;' : 'display: none;' }}">

                    <div class="rehat-dropzone" id="audioDropzone" role="button" tabindex="0" onclick="document.getElementById('inputAudioFile').click()">
                        <input type="file" id="inputAudioFile" name="media_file" accept=".mp3,.wav,.aac,audio/*" style="display: none;">
                        <div class="rehat-dropzone__icon-wrap">
                            <span class="material-icons-round rehat-dropzone__icon">upload</span>
                        </div>
                        <p class="rehat-dropzone__text" id="audioDropzoneText">
                            Tarik & lepas berkas audio di sini, atau <a href="javascript:void(0)" class="rehat-dropzone__link">Jelajahi berkas</a>
                        </p>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputJudulAudio" class="rehat-form-label">JUDUL MUSIK/AUDIO</label>
                        <input type="text"
                               id="inputJudulAudio"
                               name="judul"
                               class="rehat-form-input"
                               placeholder="Masukkan judul audio"
                               value="{{ old('jenis_konten') === 'audio' ? old('judul', '') : '' }}">
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputDeskripsiAudio" class="rehat-form-label">DESKRIPSI</label>
                        <textarea id="inputDeskripsiAudio"
                                  name="deskripsi"
                                  rows="3"
                                  class="rehat-form-textarea"
                                  placeholder="Deskripsi musik atau audio relaksasi...">{{ old('jenis_konten') === 'audio' ? old('deskripsi', '') : '' }}</textarea>
                    </div>

                    <div class="rehat-form-row-2col">
                        <div class="rehat-form-group">
                            <label for="inputPengisiSuara" class="rehat-form-label">PENGISI SUARA</label>
                            <input type="text"
                                   id="inputPengisiSuara"
                                   name="kreator"
                                   class="rehat-form-input"
                                   placeholder="Tim Rehat / Narator"
                                   value="{{ old('jenis_konten') === 'audio' ? old('kreator', '') : '' }}">
                        </div>
                        <div class="rehat-form-group">
                            <label for="inputDurasiAudio" class="rehat-form-label">DURASI (MM:SS)</label>
                            <input type="text"
                                   id="inputDurasiAudio"
                                   name="durasi"
                                   class="rehat-form-input"
                                   placeholder="03:33"
                                   value="{{ old('jenis_konten') === 'audio' ? old('durasi', '') : '' }}">
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputWarnaAudio" class="rehat-form-label">WARNA KARTU AUDIO (HEX)</label>
                        <input type="text"
                               id="inputWarnaAudio"
                               name="warna"
                               class="rehat-form-input"
                               placeholder="#4F4F4F"
                               value="{{ old('jenis_konten') === 'audio' ? old('warna', '#4F4F4F') : '#4F4F4F' }}">
                    </div>

                    <div class="rehat-form-group">
                        <label class="rehat-form-label rehat-form-label--case">Kategori & Topik masalah</label>
                        <div class="rehat-tags-row" id="rehatTagsRowAudio">
                            @foreach($daftarKategori as $idx => $tag)
                                <div class="rehat-tag-pill {{ $idx > 2 ? 'is-inactive' : '' }}"
                                     role="button"
                                     tabindex="0"
                                     title="Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks">
                                    <span class="rehat-tag-pill__text">{{ $tag }}</span>
                                    <button type="button" class="rehat-tag-pill__remove" aria-label="Hapus tag">&times;</button>
                                </div>
                            @endforeach
                            <button type="button" class="rehat-tag-pill rehat-tag-pill--add" id="btnTambahTagAudio">
                                <span>Tambah +</span>
                            </button>
                        </div>
                    </div>

                    <div class="rehat-modal__actions">
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--draf" data-submit-status="draf">
                            DRAF
                        </button>
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--terbitkan" data-submit-status="dipublikasi">
                            TERBITKAN
                        </button>
                    </div>
                </div>

                {{-- SECTION: ARTIKEL --}}
                <div class="rehat-form-section" id="formSectionArtikel" style="{{ old('jenis_konten', $tab) === 'artikel' || empty($tab) ? 'display: block;' : 'display: none;' }}">

                    <div class="rehat-form-group">
                        <label for="inputUrlArtikel" class="rehat-form-label">URL TAUTAN ARTIKEL (GOOGLE/SUMBER LUAR)</label>
                        <input type="text"
                               id="inputUrlArtikel"
                               name="url_sumber"
                               class="rehat-form-input"
                               placeholder="https://ayosehat.kemkes.go.id/..."
                               value="{{ old('jenis_konten', $tab) === 'artikel' ? old('url_sumber', '') : '' }}">
                    </div>

                    <div class="rehat-preview-box" id="previewBoxArtikel">
                        <span class="rehat-preview-box__label">PRATINJAU</span>
                        <div class="rehat-preview-box__content">
                            <div class="rehat-preview-box__thumb-wrapper">
                                <img id="previewThumbArtikel"
                                     src="{{ $artikelThumbDefault }}"
                                     data-default-thumb="{{ $artikelThumbDefault }}"
                                     alt="Pratinjau Artikel"
                                     class="rehat-preview-box__thumb"
                                     @if($artikelThumbDefault === '') style="display: none;" @endif>
                                <div class="rehat-preview-box__thumb-placeholder" id="previewThumbArtikelPlaceholder" @if($artikelThumbDefault !== '') style="display: none;" @endif></div>
                            </div>
                            <div class="rehat-preview-box__meta">
                                <a href="#"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   id="previewDomainArtikel"
                                   data-default-domain="ayosehat.kemkes.go.id"
                                   class="rehat-preview-box__domain">ayosehat.kemkes.go.id</a>
                                <h4 id="previewTitleArtikel"
                                    data-default-title="Judul artikel akan tampil di sini"
                                    class="rehat-preview-box__title">Judul artikel akan tampil di sini</h4>
                                <p id="previewDescArtikel"
                                   data-default-desc="Deskripsi artikel akan tampil di sini"
                                   class="rehat-preview-box__desc">Deskripsi artikel akan tampil di sini</p>
                            </div>
                        </div>
                    </div>

                    <div class="rehat-form-row-2col">
                        <div class="rehat-form-group">
                            <label for="inputJudulArtikel" class="rehat-form-label">JUDUL ARTIKEL</label>
                            <input type="text"
                                   id="inputJudulArtikel"
                                   name="judul"
                                   class="rehat-form-input"
                                   placeholder="Masukkan judul artikel"
                                   value="{{ old('jenis_konten', $tab) === 'artikel' ? old('judul', '') : '' }}">
                        </div>
                        <div class="rehat-form-group">
                            <label for="inputKreatorArtikel" class="rehat-form-label">PENULIS / SUMBER</label>
                            <input type="text"
                                   id="inputKreatorArtikel"
                                   name="kreator"
                                   class="rehat-form-input"
                                   placeholder="Nama penulis"
                                   value="{{ old('jenis_konten', $tab) === 'artikel' ? old('kreator', '') : '' }}">
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputArtikelThumbFile" class="rehat-form-label">UNGGAH THUMBNAIL ARTIKEL (OPSIONAL)</label>
                        <input type="file"
                               id="inputArtikelThumbFile"
                               name="gambar_file"
                               accept=".jpg,.jpeg,.png,.webp"
                               class="rehat-form-input">
                    </div>

                    <div class="rehat-form-group">
                        <label class="rehat-form-label rehat-form-label--case">Kategori & Topik masalah</label>
                        <div class="rehat-tags-row" id="rehatTagsRow">
                            @foreach($daftarKategori as $idx => $tag)
                                <div class="rehat-tag-pill {{ $idx > 2 ? 'is-inactive' : '' }}"
                                     role="button"
                                     tabindex="0"
                                     title="Klik untuk memilih/membatalkan, klik dua kali untuk ubah teks">
                                    <span class="rehat-tag-pill__text">{{ $tag }}</span>
                                    <button type="button" class="rehat-tag-pill__remove" aria-label="Hapus tag">&times;</button>
                                </div>
                            @endforeach
                            <button type="button" class="rehat-tag-pill rehat-tag-pill--add" id="btnTambahTag">
                                <span>Tambah +</span>
                            </button>
                        </div>
                    </div>

                    <div class="rehat-form-group">
                        <label for="inputDeskripsiArtikel" class="rehat-form-label">DESKRIPSI</label>
                        <textarea id="inputDeskripsiArtikel"
                                  name="deskripsi"
                                  rows="3"
                                  class="rehat-form-textarea"
                                  placeholder="Tulis ringkasan singkat artikel...">{{ old('jenis_konten', $tab) === 'artikel' ? old('deskripsi', '') : '' }}</textarea>
                    </div>

                    <div class="rehat-modal__actions">
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--draf" data-submit-status="draf">
                            DRAF
                        </button>
                        <button type="button" class="rehat-btn-submit rehat-btn-submit--terbitkan" data-submit-status="dipublikasi">
                            TERBITKAN
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>
