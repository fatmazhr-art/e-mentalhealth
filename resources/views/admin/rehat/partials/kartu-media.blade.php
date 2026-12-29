@php
    $tipe = $tipe ?? 'artikel';
    $mediaId = $item['id'] ?? ($tipe . '-' . md5($item['judul'] ?? uniqid()));

    $durasiClean = isset($item['durasi'])
        ? trim(str_replace(['Durasi', 'min', 'Min'], '', $item['durasi']))
        : '35';

    if (!str_contains($durasiClean, ':')) {
        $durasiFormatted = sprintf('%02d:00', (int) $durasiClean);
    } else {
        $durasiFormatted = $durasiClean;
    }

    $durasiSeconds = $item['durasi_detik'] ?? 2100;

    // Deteksi sumber audio
    $audioSourceUrl = trim((string) ($item['url_sumber'] ?? ''));
    $audioHost = strtolower((string) parse_url($audioSourceUrl, PHP_URL_HOST));
    $audioPath = (string) parse_url($audioSourceUrl, PHP_URL_PATH);
    $audioPathLower = strtolower($audioPath);

    $isSpotify = $audioHost === 'open.spotify.com';

    $isSoundCloud = in_array($audioHost, [
        'soundcloud.com',
        'www.soundcloud.com',
        'm.soundcloud.com',
    ], true);

    $isDirectAudioUrl = $audioSourceUrl !== ''
        && (bool) preg_match('/\.(mp3|wav|aac|m4a|ogg)$/i', $audioPathLower);

    $isUploadedAudio = $audioSourceUrl === ''
        && !empty($item['media_url']);

    $isNativeAudio = $isDirectAudioUrl || $isUploadedAudio;
    $isProviderEmbed = $isSpotify || $isSoundCloud;

    $spotifyEmbedUrl = $isSpotify
        ? 'https://open.spotify.com/embed' . $audioPath
        : '';

    $soundcloudEmbedUrl = $isSoundCloud
        ? 'https://w.soundcloud.com/player/?url=' . urlencode($audioSourceUrl)
        : '';
@endphp

<div class="rehat-card {{ $isProviderEmbed ? 'rehat-card--provider-embed' : '' }}"
     id="rehatCard-{{ $mediaId }}"
     data-tipe="{{ $tipe }}"
     data-media-id="{{ $mediaId }}"
     data-media-url="{{ $item['media_url'] ?? '' }}">

    <div class="rehat-card__thumb-wrapper {{ $tipe === 'video' ? 'rehat-card__thumb-wrapper--video' : '' }}">

        @if($tipe === 'audio')

            <div class="rehat-card__audio-thumb"
                style="
                    background-color: {{ $item['warna'] ?? '#4F4F4F' }};
                    @if(!empty($item['thumbnail_url']))
                        background-image: url('{{ $item['thumbnail_url'] }}');
                        background-size: cover;
                        background-position: center;
                    @endif
                ">

                <div class="rehat-card__audio-wave" id="audioWave-{{ $mediaId }}" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                    <span></span>
                </div>

                @if($isNativeAudio)
                    @include('admin.components.play-pause-button', [
                        'mediaId' => $mediaId,
                        'mediaType' => 'audio',
                        'title' => $item['judul'] ?? 'Audio',
                    ])
                @endif

            </div>

        @elseif($tipe === 'video')

            @include('admin.components.video-player', [
                'mediaId' => $mediaId,
                'mediaUrl' => $item['media_url'] ?? '',
                'thumbnail' => $item['thumbnail_url'] ?? '',
                'title' => $item['judul'] ?? 'Video',
                'duration' => $durasiFormatted,
                'durationSeconds' => $durasiSeconds,
            ])

        @else

            @if(!empty($item['thumbnail_url']))
                <img src="{{ $item['thumbnail_url'] }}"
                     alt="{{ $item['judul'] }}"
                     class="rehat-card__thumb"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">

                <div class="rehat-card__thumb-placeholder" style="display: none;"></div>
            @else
                <div class="rehat-card__thumb-placeholder"></div>
            @endif

        @endif
    </div>

    <div class="rehat-card__content">

        <h3 class="rehat-card__title"
            title="{{ $item['judul'] }}">
            {{ $item['judul'] }}
        </h3>

        <p class="rehat-card__desc">
            {{ $item['deskripsi'] }}
        </p>

        @if($tipe === 'audio')

            <div class="rehat-media-error"
                 id="audioError-{{ $mediaId }}"
                 style="display: none;">
                <span class="material-icons-round">error_outline</span>
                <span>Media tidak dapat diputar</span>
            </div>

            {{-- AUDIO UPLOAD / URL AUDIO LANGSUNG --}}
            @if($isNativeAudio)

                @include('admin.components.audio-player-bar', [
                    'mediaId' => $mediaId,
                    'mediaUrl' => $item['media_url'] ?? '',
                    'duration' => $durasiFormatted,
                    'durationSeconds' => $durasiSeconds,
                ])

            {{-- SPOTIFY --}}
            @elseif($isSpotify)

                <div class="rehat-audio-embed">
                    <iframe
                        src="{{ $spotifyEmbedUrl }}"
                        width="100%"
                        height="152"
                        frameborder="0"
                        allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
                        loading="lazy"
                        title="Spotify player">
                    </iframe>
                </div>

            {{-- SOUNDCLOUD --}}
            @elseif($isSoundCloud)

                <div class="rehat-audio-embed">
                    <iframe
                        src="{{ $soundcloudEmbedUrl }}"
                        width="100%"
                        height="166"
                        frameborder="0"
                        allow="autoplay"
                        loading="lazy"
                        title="SoundCloud player">
                    </iframe>
                </div>

            {{-- SUMBER EKSTERNAL LAINNYA --}}
            @elseif(!empty($item['url_sumber']))

                <a href="{{ $item['url_sumber'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="rehat-audio-external-link">
                    Buka sumber audio
                </a>

            @endif

        @endif

        <div class="rehat-card__meta">

            @if(isset($item['penulis']))
                <span class="rehat-card__author">
                    {{ $item['penulis'] }}
                </span>
            @endif

            @if(isset($item['baca']))
                <span class="rehat-card__views">
                    {{ $item['baca'] }}
                </span>
            @endif

            @if(isset($item['diputar']))
                <span class="rehat-card__views">
                    {{ $item['diputar'] }}
                </span>
            @endif

            @if(isset($item['durasi']))
                <span class="rehat-card__duration">
                    {{ $item['durasi'] }}
                </span>
            @endif

            @if(in_array($tipe, ['audio', 'video']))
                <span class="rehat-card__playing-status"
                      id="playingStatus-{{ $mediaId }}"
                      style="display: none;">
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
            <form method="POST"
                  action="{{ route('admin.rehat.terbitkan', $item['id']) }}"
                  style="display: inline;">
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
