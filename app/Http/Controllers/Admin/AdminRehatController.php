<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriRehat;
use App\Models\Pengguna;
use App\Models\Rehat;
use App\Support\MediaDurationHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminRehatController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'artikel');
        if (! in_array($tab, ['artikel', 'audio', 'video'], true)) {
            $tab = 'artikel';
        }

        $grouped = Rehat::with('kategoris')
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id_rehat')
            ->get()
            ->groupBy('jenis_konten');

        $artikel = ($grouped->get('artikel') ?? collect())
            ->map(fn (Rehat $item) => $this->formatCardData($item))
            ->values()
            ->all();

        $audio = ($grouped->get('audio') ?? collect())
            ->map(fn (Rehat $item) => $this->formatCardData($item))
            ->values()
            ->all();

        $video = ($grouped->get('video') ?? collect())
            ->map(fn (Rehat $item) => $this->formatCardData($item))
            ->values()
            ->all();

        $kategoriList = KategoriRehat::orderBy('nama')->pluck('nama')->values()->all();

        return view('admin.rehat.index', [
            'tab'          => $tab,
            'artikel'      => $artikel,
            'audio'        => $audio,
            'video'        => $video,
            'kategoriList' => $kategoriList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rehat = $this->validateAndSaveRehat($request);

        return redirect()
            ->route('admin.rehat.index', ['tab' => $rehat->jenis_konten])
            ->with('success', 'Konten Rehat berhasil disimpan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $existing = Rehat::findOrFail($id);
        $rehat = $this->validateAndSaveRehat($request, $existing);

        return redirect()
            ->route('admin.rehat.index', ['tab' => $rehat->jenis_konten])
            ->with('success', 'Konten Rehat berhasil diperbarui.');
    }

    public function terbitkan(int $id): RedirectResponse
    {
        $rehat = Rehat::findOrFail($id);
        $rehat->status = 'dipublikasi';
        $rehat->save();

        return redirect()
            ->route('admin.rehat.index', ['tab' => $rehat->jenis_konten])
            ->with('success', 'Konten Rehat berhasil diterbitkan.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $rehat = Rehat::findOrFail($id);
        $tab = $rehat->jenis_konten;

        DB::transaction(function () use ($rehat) {
            $this->deleteManagedStorageFile($rehat->media_url);
            $this->deleteManagedStorageFile($rehat->gambar);
            $rehat->kategoris()->detach();
            $rehat->delete();
        });

        return redirect()
            ->route('admin.rehat.index', ['tab' => $tab])
            ->with('success', 'Konten Rehat berhasil dihapus.');
    }

    private function validateAndSaveRehat(Request $request, ?Rehat $existing = null): Rehat
    {
        $validated = $request->validate([
            'jenis_konten' => 'required|in:artikel,audio,video',
            'status'       => 'required|in:draf,dipublikasi',
            'judul'        => 'required|string|max:200',
            'deskripsi'    => 'nullable|string',
            'kreator'      => 'nullable|string|max:100',
            'url_sumber'   => 'nullable|url|max:500',
            'media_url'    => 'nullable|string|max:500',
            'media_file'   => 'nullable|file|mimes:mp3,wav,aac,mp4,webm|max:51200',
            'gambar_file'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'durasi'       => 'nullable|string|max:20',
            'warna'        => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'kategori'     => 'nullable|array',
            'kategori.*'   => 'nullable|string|max:50',
        ], [
            'judul.required'   => 'Judul konten wajib diisi.',
            'url_sumber.url'   => 'Format URL sumber tidak valid.',
            'media_file.mimes' => 'Format media harus mp3, wav, aac, mp4, atau webm.',
            'media_file.max'   => 'Ukuran berkas media maksimal 50 MB.',
            'gambar_file.image'=> 'Thumbnail harus berupa file gambar (jpg, png, webp).',
        ]);

        $jenis = $validated['jenis_konten'];

        if ($jenis === 'artikel' && empty($validated['url_sumber']) && empty($existing?->url_sumber)) {
            throw ValidationException::withMessages([
                'url_sumber' => 'URL tautan artikel wajib diisi.',
            ]);
        }

        if ($jenis === 'audio' && ! $request->hasFile('media_file') && empty($validated['media_url']) && empty($existing?->media_url)) {
            throw ValidationException::withMessages([
                'media_file' => 'Pilih berkas audio untuk diunggah.',
            ]);
        }

        if ($jenis === 'video' && ! $request->hasFile('media_file') && empty($validated['url_sumber']) && empty($validated['media_url']) && empty($existing?->url_sumber) && empty($existing?->media_url)) {
            throw ValidationException::withMessages([
                'url_sumber' => 'Isi URL YouTube/video atau unggah berkas video.',
            ]);
        }

        $mediaPath = $existing?->media_url;
        $uploadedFileDuration = null;
        if ($request->hasFile('media_file')) {
            $uploadedFile = $request->file('media_file');
            $uploadedFileDuration = MediaDurationHelper::fromFile(
                $uploadedFile->getRealPath(),
                $uploadedFile->getClientOriginalExtension()
            );
            $newMedia = $uploadedFile->store('rehat/media', 'public');
            if ($existing) {
                $this->deleteManagedStorageFile($existing->media_url);
            }
            $mediaPath = $newMedia;
        } elseif (! empty($validated['media_url'])) {
            $mediaPath = $validated['media_url'];
        } elseif ($jenis === 'video' && ! empty($validated['url_sumber']) && Rehat::extractYoutubeId($validated['url_sumber'])) {
            $mediaPath = null;
        }

        $gambarPath = $existing?->gambar;
        if ($request->hasFile('gambar_file')) {
            $newGambar = $request->file('gambar_file')->store('rehat/thumbnails', 'public');
            if ($existing) {
                $this->deleteManagedStorageFile($existing->gambar);
            }
            $gambarPath = $newGambar;
        }

        $adminId = Session::get('admin_id')
            ?: Pengguna::where('role', 'admin')->value('id_user');

        $durasiDetik = $this->resolveMediaDurationSeconds(
            $jenis,
            $uploadedFileDuration,
            $mediaPath,
            $validated['url_sumber'] ?? $existing?->url_sumber,
            $validated['durasi'] ?? null,
            $existing?->durasi_detik
        );

        return DB::transaction(function () use ($existing, $validated, $jenis, $mediaPath, $gambarPath, $adminId, $durasiDetik) {
            $payload = [
                'jenis_konten' => $jenis,
                'status'       => $validated['status'],
                'judul'        => trim($validated['judul']),
                'deskripsi'    => $validated['deskripsi'] ?? null,
                'kreator'      => $validated['kreator'] ?? ($existing?->kreator ?: Session::get('admin_nama', 'Tim Curhatin')),
                'url_sumber'   => $validated['url_sumber'] ?? $existing?->url_sumber,
                'media_url'    => $mediaPath,
                'gambar'       => $gambarPath,
                'durasi_detik' => $durasiDetik,
                'warna'        => $validated['warna'] ?? ($existing?->warna ?: ($jenis === 'audio' ? '#4F4F4F' : null)),
            ];

            if ($existing) {
                $existing->update($payload);
                $rehat = $existing;
            } else {
                $rehat = Rehat::create($payload + [
                    'id_user' => $adminId,
                    'isi'     => $validated['deskripsi'] ?? '',
                ]);
            }

            $this->syncKategori($rehat, $validated['kategori'] ?? []);

            return $rehat;
        });
    }

    private function syncKategori(Rehat $rehat, array $rawNames): void
    {
        $ids = [];
        foreach ($rawNames as $raw) {
            $nama = trim((string) $raw);
            if ($nama === '') {
                continue;
            }

            $existing = KategoriRehat::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
            $kategori = $existing ?: KategoriRehat::create(['nama' => $nama]);
            $ids[] = $kategori->id_kategori;
        }

        $rehat->kategoris()->sync(array_values(array_unique($ids)));
    }

    private function resolveMediaDurationSeconds(
        string $jenis,
        ?int $uploadedFileDuration,
        ?string $mediaPath,
        ?string $urlSumber,
        ?string $browserDetectedDurasi,
        ?int $existingDurasi
    ): ?int {
        if (! in_array($jenis, ['audio', 'video'], true)) {
            return null;
        }

        if ($uploadedFileDuration !== null && $uploadedFileDuration > 0) {
            return $uploadedFileDuration;
        }

        if ($mediaPath && ! str_starts_with($mediaPath, 'http://') && ! str_starts_with($mediaPath, 'https://')) {
            $clean = ltrim($mediaPath, '/');
            $candidates = [
                storage_path('app/public/' . $clean),
                public_path($clean),
            ];
            foreach ($candidates as $candidate) {
                $detected = MediaDurationHelper::fromFile($candidate);
                if ($detected !== null && $detected > 0) {
                    return $detected;
                }
            }
        }

        if ($jenis === 'video') {
            $ytUrl = $urlSumber ?: $mediaPath;
            $ytDuration = MediaDurationHelper::fromYoutubeUrl($ytUrl);
            if ($ytDuration !== null && $ytDuration > 0) {
                return $ytDuration;
            }
        }

        $fromClient = $this->parseDurasiToSeconds($browserDetectedDurasi);
        if ($fromClient !== null && $fromClient > 0) {
            return $fromClient;
        }

        return $existingDurasi;
    }

    private function parseDurasiToSeconds(?string $durasi): ?int
    {
        if ($durasi === null) {
            return null;
        }
        $clean = trim($durasi);
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^(\d+)[:.](\d{1,2})$/', $clean, $m)) {
            return ((int) $m[1] * 60) + (int) $m[2];
        }

        if (ctype_digit($clean)) {
            return (int) $clean;
        }

        return null;
    }

    private function deleteManagedStorageFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'rehat/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function formatCardData(Rehat $rehat): array
    {
        $durasiDetik = (int) ($rehat->durasi_detik ?? 0);
        $rawMedia = $rehat->jenis_konten === 'artikel'
            ? ($rehat->url_sumber ?: $rehat->media_url)
            : ($rehat->media_url ?: $rehat->url_sumber);
        $resolvedMedia = Rehat::resolveUrl($rawMedia) ?? '';
        $thumbnailUrl = Rehat::resolveUrl($rehat->gambar, 'images/admin/rehat') ?? '';
        if ($thumbnailUrl === '' && $rehat->jenis_konten === 'video') {
            $thumbnailUrl = Rehat::youtubeThumbnailUrl($resolvedMedia) ?? '';
        }

        $data = [
            'id'            => $rehat->id_rehat,
            'jenis_konten'  => $rehat->jenis_konten,
            'judul'         => $rehat->judul,
            'deskripsi'     => $rehat->deskripsi ?: ($rehat->isi ?? ''),
            'kreator'       => $rehat->kreator ?? '',
            'status'        => $rehat->status === 'dipublikasi' ? 'Dipublikasi' : 'Draf',
            'status_raw'    => $rehat->status,
            'warna'         => $rehat->warna ?? '#4F4F4F',
            'gambar'        => $rehat->gambar ?? '',
            'thumbnail_url' => $thumbnailUrl,
            'url_sumber'    => $rehat->url_sumber ?? '',
            'media_url'     => $resolvedMedia,
            'durasi_detik'  => $durasiDetik,
            'durasi_input'  => $durasiDetik > 0 ? sprintf('%02d:%02d', intdiv($durasiDetik, 60), $durasiDetik % 60) : '',
            'kategori'      => $rehat->kategoris->pluck('nama')->values()->all(),
        ];

        if ($rehat->jenis_konten === 'artikel') {
            $data['penulis'] = $rehat->kreator ?: 'Tim Curhatin';
            $data['baca'] = number_format((int) $rehat->jumlah_dilihat, 0, ',', '.') . ' baca';
        } else {
            $data['diputar'] = ((int) $rehat->jumlah_dilihat) . ' X Diputar';
            $data['durasi'] = $durasiDetik > 0
                ? 'Durasi ' . MediaDurationHelper::formatSeconds($durasiDetik)
                : 'Durasi -';
        }

        return $data;
    }
}
