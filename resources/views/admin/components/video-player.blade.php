@props([
    'mediaId' => 'video-' . uniqid(),
    'mediaUrl' => '',
    'thumbnail' => '',
    'title' => 'Video',
    'duration' => '',
    'durationSeconds' => 0,
])

@php
    $source = trim((string) $mediaUrl);
    $host = strtolower((string) parse_url($source, PHP_URL_HOST));
    $path = (string) parse_url($source, PHP_URL_PATH);
    $query = [];
    parse_str((string) parse_url($source, PHP_URL_QUERY), $query);

    $scheme = strtolower((string) parse_url($source, PHP_URL_SCHEME));
    $safeUrl = in_array($scheme, ['http', 'https'], true);

    $provider = 'external';
    $embedUrl = null;

    // YOUTUBE
    $youtubeHosts = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    if ($safeUrl && in_array($host, $youtubeHosts, true)) {
        $youtubeId = $query['v'] ?? null;

        if ($host === 'youtu.be') {
            $youtubeId = trim($path, '/');
        } elseif (preg_match('~^/(?:embed|shorts|live)/([^/?]+)~', $path, $match)) {
            $youtubeId = $match[1];
        }

        if ($youtubeId && preg_match('/^[A-Za-z0-9_-]{6,}$/', $youtubeId)) {
            $provider = 'youtube';
            $embedUrl = 'https://www.youtube-nocookie.com/embed/'
                . $youtubeId . '?autoplay=1&rel=0';
        }
    }

    // VIMEO
    if (
        $safeUrl
        && $provider === 'external'
        && in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
    ) {
        if (preg_match('~/(?:video/)?([0-9]{6,})(?:$|/)~', $path, $match)) {
            $provider = 'vimeo';
            $embedUrl = 'https://player.vimeo.com/video/'
                . $match[1] . '?autoplay=1';
        }
    }

    // GOOGLE DRIVE
    if (
        $safeUrl
        && $provider === 'external'
        && in_array($host, ['drive.google.com', 'www.drive.google.com'], true)
    ) {
        $driveId = null;

        if (preg_match('~/file/d/([^/]+)~', $path, $match)) {
            $driveId = $match[1];
        } else {
            $driveId = $query['id'] ?? null;
        }

        if ($driveId && preg_match('/^[A-Za-z0-9_-]+$/', $driveId)) {
            $provider = 'google_drive';
            $embedUrl = 'https://drive.google.com/file/d/'
                . $driveId . '/preview';
        }
    }

    $isEmbed = !empty($embedUrl);
    $canOpenExternal = $safeUrl && !empty($source);
@endphp

<div class="rehat-video-wrapper"
     id="videoWrapper-{{ $mediaId }}"
     data-media-id="{{ $mediaId }}"
     data-provider="{{ $provider }}">

    {{-- THUMBNAIL --}}
    <div class="rehat-video-poster" id="videoPoster-{{ $mediaId }}">

        @if(!empty($thumbnail))
            <img src="{{ $thumbnail }}"
                 alt="{{ $title }}"
                 class="rehat-card__thumb">
        @else
            <div class="rehat-card__thumb-placeholder"></div>
        @endif

        <div class="rehat-video-poster__overlay"></div>

        @if($isEmbed)
            <button type="button"
                    class="rehat-play-pause-btn media-play-btn rehat-video-poster__play-btn"
                    id="btnPosterPlay-{{ $mediaId }}"
                    data-media-id="{{ $mediaId }}"
                    data-media-type="video"
                    aria-label="Putar video {{ $title }}"
                    title="Putar">
                <span class="media-icon-play" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </span>
            </button>

        @elseif($canOpenExternal)
            <a href="{{ $source }}"
               target="_blank"
               rel="noopener noreferrer"
               class="rehat-play-pause-btn media-play-btn rehat-video-poster__play-btn"
               aria-label="Buka video {{ $title }}"
               title="Buka video">
                <span class="media-icon-play" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </span>
            </a>

        @else
            <div class="rehat-video-unavailable">
                URL video tidak tersedia
            </div>
        @endif

    </div>

    {{-- EMBED PLAYER --}}
    @if($isEmbed)
        <div class="rehat-video-player rehat-video-embed-player"
             id="videoPlayer-{{ $mediaId }}"
             style="display: none;">

            <iframe
                data-embed-url="{{ $embedUrl }}"
                title="{{ $title }}"
                allow="autoplay; encrypted-media; fullscreen; picture-in-picture"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen>
            </iframe>

        </div>
    @endif

</div>
