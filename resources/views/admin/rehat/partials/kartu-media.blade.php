@php
    $tipe = $tipe ?? 'artikel';
    $mediaId = $item['id'] ?? ($tipe . '-' . md5($item['judul'] ?? uniqid()));
    $durasiSeconds = (int) ($item['durasi_detik'] ?? 0);
    $durasiFormatted = $durasiSeconds > 0
        ? sprintf('%02d:%02d', intdiv($durasiSeconds, 60), $durasiSeconds % 60)
        : '00:00';
    $thumbnailUrl = $item['thumbnail_url'] ?? '';
    $kategoriTags = $item['kategori'] ?? [];
@endphp

<div class="rehat-card"
     id="rehatCard-{{ $mediaId }}"
     data-tipe="{{ $tipe }}"
     data-media-id="{{ $mediaId }}"
     data-media-url="{{ $item['media_url'] ?? '' }}">

    <div class="rehat-card__thumb-wrapper {{ $tipe === 'video' ? 'rehat-card__thumb-wrapper--video' : '' }}">
        @if($tipe === 'audio')

            <div class="rehat-card__audio-thumb" style="background-color: {{ $item['warna'] ?? '#4F4F4F' }};">
                <div class="rehat-card__audio-wave" id="audioWave-{{ $mediaId }}" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                @include('admin.components.play-pause-button', [
                    'mediaId' => $mediaId,
                    'mediaType' => 'audio',
                    'title' => $item['judul'] ?? 'Audio',
                ])
            </div>

        @elseif($tipe === 'video')

            @include('admin.components.video-player', [
                'mediaId' => $mediaId,
                'mediaUrl' => $item['media_url'] ?? '',
                'thumbnail' => $thumbnailUrl,
                'title' => $item['judul'] ?? 'Video',
                'duration' => $durasiFormatted,
                'durationSeconds' => $durasiSeconds > 0 ? $durasiSeconds : 60,
            ])

        @else
            @php $artikelUrl = $item['media_url'] ?? ($item['url_sumber'] ?? ''); @endphp
            @if($artikelUrl !== '')
                <a href="{{ $artikelUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="Buka artikel: {{ $item['judul'] }}"
                   style="display: block; width: 100%; height: 100%;">
            @endif
            @if($thumbnailUrl !== '')
                <img src="{{ $thumbnailUrl }}"
                     alt="{{ $item['judul'] }}"
                     class="rehat-card__thumb"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="rehat-card__thumb-placeholder" style="display: none;"></div>
            @else
                <div class="rehat-card__thumb-placeholder"></div>
            @endif
            @if($artikelUrl !== '')
                </a>
            @endif
        @endif
    </div>

    <div class="rehat-card__content">
        @if($tipe === 'artikel' && !empty($item['media_url'] ?? ($item['url_sumber'] ?? '')))
            <h3 class="rehat-card__title" title="{{ $item['judul'] }}">
                <a href="{{ $item['media_url'] ?? $item['url_sumber'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   style="color: inherit; text-decoration: none;">
                    {{ $item['judul'] }}
                </a>
            </h3>
        @else
            <h3 class="rehat-card__title" title="{{ $item['judul'] }}">{{ $item['judul'] }}</h3>
        @endif
        <p class="rehat-card__desc">{{ $item['deskripsi'] }}</p>

        @if(!empty($kategoriTags))
            <div class="rehat-card__tags" style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px;">
                @foreach($kategoriTags as $tag)
                    <span style="font-size: 11px; padding: 2px 8px; border-radius: 999px; background: #F3EAE0; color: #6B1D2F; font-weight: 600;">{{ $tag }}</span>
                @endforeach
            </div>
        @endif

        @if($tipe === 'audio')
            <div class="rehat-media-error" id="audioError-{{ $mediaId }}" style="display: none;">
                <span class="material-icons-round">error_outline</span>
                <span>Media tidak dapat diputar</span>
            </div>

            @include('admin.components.audio-player-bar', [
                'mediaId' => $mediaId,
                'mediaUrl' => $item['media_url'] ?? '',
                'duration' => $durasiFormatted,
                'durationSeconds' => $durasiSeconds > 0 ? $durasiSeconds : 60,
            ])
        @endif

        <div class="rehat-card__meta">
            @if(isset($item['penulis']))
                <span class="rehat-card__author">{{ $item['penulis'] }}</span>
            @endif
            @if(isset($item['baca']))
                <span class="rehat-card__views">{{ $item['baca'] }}</span>
            @endif
            @if($tipe === 'artikel' && !empty($item['media_url'] ?? ($item['url_sumber'] ?? '')))
                <a href="{{ $item['media_url'] ?? $item['url_sumber'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   style="display: inline-flex; align-items: center; gap: 4px; color: #76061C; font-weight: 700; text-decoration: none;">
                    <span class="material-icons-round" style="font-size: 14px;">open_in_new</span>
                    <span>Buka Artikel</span>
                </a>
            @endif
            @if(isset($item['diputar']))
                <span class="rehat-card__views">{{ $item['diputar'] }}</span>
            @endif
            @if(isset($item['durasi']))
                <span class="rehat-card__duration">{{ $item['durasi'] }}</span>
            @endif

            @if(in_array($tipe, ['audio', 'video']))
                <span class="rehat-card__playing-status" id="playingStatus-{{ $mediaId }}" style="display: none;">
                    <span class="rehat-pulse-dot"></span>
                    <span class="playing-status-text">Sedang diputar</span>
                </span>
            @endif
        </div>
    </div>

    <div class="rehat-card__badge rehat-card__badge--{{ strtolower($item['status']) === 'dipublikasi' ? 'published' : 'draft' }}">
        {{ $item['status'] }}
    </div>

    <div class="rehat-card__actions">
        @if(strtolower($item['status']) === 'draf')
            <form method="POST" action="{{ route('admin.rehat.terbitkan', $item['id']) }}" style="display: inline;">
                @csrf
                @method('PATCH')
                <button type="submit" class="rehat-btn rehat-btn--terbitkan">
                    TERBITKAN
                </button>
            </form>
        @endif
        <button type="button"
                class="rehat-btn rehat-btn--edit"
                data-rehat='@json($item)'>
            EDIT
        </button>
        <form method="POST"
              action="{{ route('admin.rehat.destroy', $item['id']) }}"
              style="display: inline;"
              onsubmit="return confirm('Apakah Anda yakin ingin menghapus konten ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rehat-btn rehat-btn--hapus">
                HAPUS
            </button>
        </form>
    </div>
</div>
