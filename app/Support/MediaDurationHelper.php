<?php

namespace App\Support;

use App\Models\Rehat;
use Illuminate\Support\Facades\Http;

class MediaDurationHelper
{
    /**
     * Deteksi durasi file audio/video lokal (MP3, WAV, MP4/M4A/MOV) dalam detik.
     */
    public static function fromFile(string $filePath, ?string $extensionHint = null): ?int
    {
        if ($filePath === '' || ! is_file($filePath) || ! is_readable($filePath)) {
            return null;
        }

        $ext = strtolower($extensionHint ?: pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'mp4', 'm4v', 'm4a', 'mov' => self::parseMp4Duration($filePath),
            'wav' => self::parseWavDuration($filePath),
            'mp3' => self::parseMp3Duration($filePath),
            default => self::parseMp4Duration($filePath)
                ?? self::parseMp3Duration($filePath)
                ?? self::parseWavDuration($filePath),
        };
    }

    /**
     * Deteksi durasi video YouTube dalam detik dari halaman watch (tanpa API key).
     */
    public static function fromYoutubeUrl(?string $url): ?int
    {
        $videoId = Rehat::extractYoutubeId($url);
        if (! $videoId) {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get("https://www.youtube.com/watch?v={$videoId}");

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();

            if (preg_match('/"lengthSeconds":"(\d+)"/', $body, $m)) {
                $seconds = (int) $m[1];

                return $seconds > 0 ? $seconds : null;
            }

            if (preg_match('/itemprop="duration"\s+content="PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?"/i', $body, $m)) {
                $hours = (int) ($m[1] ?? 0);
                $minutes = (int) ($m[2] ?? 0);
                $secs = (int) ($m[3] ?? 0);
                $total = ($hours * 3600) + ($minutes * 60) + $secs;

                return $total > 0 ? $total : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Format detik ke string durasi (MM:SS atau HH:MM:SS).
     */
    public static function formatSeconds(?int $seconds): string
    {
        if ($seconds === null || $seconds <= 0) {
            return '-';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
        }

        return sprintf('%02d:%02d', $minutes, $secs);
    }

    private static function parseMp4Duration(string $filePath): ?int
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return null;
        }

        try {
            $fileSize = filesize($filePath);
            if ($fileSize === false || $fileSize < 16) {
                return null;
            }

            $duration = self::scanMp4Container($handle, 0, $fileSize);

            return $duration !== null && $duration > 0 ? (int) round($duration) : null;
        } finally {
            fclose($handle);
        }
    }

    private static function scanMp4Container($handle, int $start, int $end): ?float
    {
        $offset = $start;
        while ($offset + 8 <= $end) {
            fseek($handle, $offset);
            $header = fread($handle, 8);
            if ($header === false || strlen($header) < 8) {
                break;
            }

            $size = unpack('N', substr($header, 0, 4))[1];
            $type = substr($header, 4, 4);
            $headerSize = 8;

            if ($size === 1) {
                $ext = fread($handle, 8);
                if ($ext === false || strlen($ext) < 8) {
                    break;
                }
                $size = unpack('J', $ext)[1];
                $headerSize = 16;
            } elseif ($size === 0) {
                $size = $end - $offset;
            }

            if ($size < $headerSize || $offset + $size > $end) {
                break;
            }

            $payloadStart = $offset + $headerSize;
            $boxEnd = $offset + $size;

            if ($type === 'mvhd') {
                fseek($handle, $payloadStart);
                $data = fread($handle, min(36, $boxEnd - $payloadStart));
                if ($data !== false && strlen($data) >= 20) {
                    $version = ord($data[0]);
                    if ($version === 1 && strlen($data) >= 32) {
                        $timescale = unpack('N', substr($data, 20, 4))[1];
                        $duration = unpack('J', substr($data, 24, 8))[1];

                        return $timescale > 0 ? ($duration / $timescale) : null;
                    }
                    if ($version === 0 && strlen($data) >= 20) {
                        $timescale = unpack('N', substr($data, 12, 4))[1];
                        $duration = unpack('N', substr($data, 16, 4))[1];

                        return $timescale > 0 ? ($duration / $timescale) : null;
                    }
                }
            }

            if ($type === 'moov') {
                $nested = self::scanMp4Container($handle, $payloadStart, $boxEnd);
                if ($nested !== null) {
                    return $nested;
                }
            }

            $offset = $boxEnd;
        }

        return null;
    }

    private static function parseWavDuration(string $filePath): ?int
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return null;
        }

        try {
            $riff = fread($handle, 12);
            if ($riff === false || strlen($riff) < 12 || substr($riff, 0, 4) !== 'RIFF' || substr($riff, 8, 4) !== 'WAVE') {
                return null;
            }

            $byteRate = null;
            $dataSize = null;
            $fileSize = filesize($filePath) ?: 0;
            $offset = 12;

            while ($offset + 8 <= $fileSize) {
                fseek($handle, $offset);
                $chunkHeader = fread($handle, 8);
                if ($chunkHeader === false || strlen($chunkHeader) < 8) {
                    break;
                }
                $chunkId = substr($chunkHeader, 0, 4);
                $chunkSize = unpack('V', substr($chunkHeader, 4, 4))[1];

                if ($chunkId === 'fmt ' && $chunkSize >= 16) {
                    $fmt = fread($handle, 16);
                    if ($fmt !== false && strlen($fmt) >= 12) {
                        $byteRate = unpack('V', substr($fmt, 8, 4))[1];
                    }
                } elseif ($chunkId === 'data') {
                    $dataSize = $chunkSize;
                }

                if ($byteRate && $dataSize !== null) {
                    return (int) round($dataSize / $byteRate);
                }

                $offset += 8 + $chunkSize + ($chunkSize % 2);
            }

            return null;
        } finally {
            fclose($handle);
        }
    }

    private static function parseMp3Duration(string $filePath): ?int
    {
        $handle = @fopen($filePath, 'rb');
        if (! $handle) {
            return null;
        }

        try {
            $fileSize = filesize($filePath);
            if ($fileSize === false || $fileSize < 128) {
                return null;
            }

            $audioOffset = 0;
            $head = fread($handle, 10);
            if ($head !== false && strlen($head) === 10 && substr($head, 0, 3) === 'ID3') {
                $id3Size = ((ord($head[6]) & 0x7F) << 21)
                    | ((ord($head[7]) & 0x7F) << 14)
                    | ((ord($head[8]) & 0x7F) << 7)
                    | (ord($head[9]) & 0x7F);
                $audioOffset = 10 + $id3Size;
            }

            // Cek tag ID3v1 di akhir file
            $audioEnd = $fileSize;
            if ($fileSize >= 128) {
                fseek($handle, $fileSize - 128);
                if (fread($handle, 3) === 'TAG') {
                    $audioEnd -= 128;
                }
            }

            fseek($handle, $audioOffset);
            $buffer = fread($handle, min(65536, max(0, $audioEnd - $audioOffset)));
            if ($buffer === false || strlen($buffer) < 4) {
                return null;
            }

            $len = strlen($buffer);
            for ($i = 0; $i < $len - 4; $i++) {
                $b0 = ord($buffer[$i]);
                $b1 = ord($buffer[$i + 1]);
                if ($b0 !== 0xFF || ($b1 & 0xE0) !== 0xE0) {
                    continue;
                }

                $versionBits = ($b1 >> 3) & 0x03;
                $layerBits = ($b1 >> 1) & 0x03;
                if ($versionBits === 1 || $layerBits === 0) {
                    continue;
                }

                $b2 = ord($buffer[$i + 2]);
                $b3 = ord($buffer[$i + 3]);
                $bitrateIdx = ($b2 >> 4) & 0x0F;
                $sampleRateIdx = ($b2 >> 2) & 0x03;
                if ($bitrateIdx === 0 || $bitrateIdx === 15 || $sampleRateIdx === 3) {
                    continue;
                }

                $sampleRates = match ($versionBits) {
                    3 => [44100, 48000, 32000],
                    2 => [22050, 24000, 16000],
                    0 => [11025, 12000, 8000],
                    default => null,
                };
                if (! $sampleRates) {
                    continue;
                }
                $sampleRate = $sampleRates[$sampleRateIdx];

                $bitrate = self::mp3Bitrate($versionBits, $layerBits, $bitrateIdx);
                if (! $bitrate) {
                    continue;
                }

                // Cek VBR Xing / Info header di dalam frame pertama
                $isMpeg1 = $versionBits === 3;
                $isMono = (($b3 >> 6) & 0x03) === 3;
                $sideInfoSize = $isMpeg1 ? ($isMono ? 17 : 32) : ($isMono ? 9 : 17);
                $xingOffset = $i + 4 + $sideInfoSize;

                if ($xingOffset + 12 <= $len) {
                    $tag = substr($buffer, $xingOffset, 4);
                    if ($tag === 'Xing' || $tag === 'Info') {
                        $flags = unpack('N', substr($buffer, $xingOffset + 4, 4))[1];
                        if (($flags & 0x01) !== 0 && $xingOffset + 12 <= $len) {
                            $frames = unpack('N', substr($buffer, $xingOffset + 8, 4))[1];
                            $samplesPerFrame = $layerBits === 3 ? 384 : ($isMpeg1 || $layerBits === 2 ? 1152 : 576);

                            return (int) round(($frames * $samplesPerFrame) / $sampleRate);
                        }
                    }
                }

                // Cek VBRI header
                $vbriOffset = $i + 4 + 32;
                if ($vbriOffset + 18 <= $len && substr($buffer, $vbriOffset, 4) === 'VBRI') {
                    $frames = unpack('N', substr($buffer, $vbriOffset + 14, 4))[1];
                    $samplesPerFrame = $isMpeg1 ? 1152 : 576;

                    return (int) round(($frames * $samplesPerFrame) / $sampleRate);
                }

                // CBR fallback
                $audioBytes = max(0, $audioEnd - ($audioOffset + $i));

                return (int) round(($audioBytes * 8) / ($bitrate * 1000));
            }

            return null;
        } finally {
            fclose($handle);
        }
    }

    private static function mp3Bitrate(int $versionBits, int $layerBits, int $idx): ?int
    {
        $v1L1 = [0, 32, 64, 96, 128, 160, 192, 224, 256, 288, 320, 352, 384, 416, 448];
        $v1L2 = [0, 32, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 384];
        $v1L3 = [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320];
        $v2L1 = [0, 32, 48, 56, 64, 80, 96, 112, 128, 144, 160, 176, 192, 224, 256];
        $v2L23 = [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160];

        if ($versionBits === 3) {
            return match ($layerBits) {
                3 => $v1L1[$idx] ?? null,
                2 => $v1L2[$idx] ?? null,
                1 => $v1L3[$idx] ?? null,
                default => null,
            };
        }

        return match ($layerBits) {
            3 => $v2L1[$idx] ?? null,
            2, 1 => $v2L23[$idx] ?? null,
            default => null,
        };
    }
}
