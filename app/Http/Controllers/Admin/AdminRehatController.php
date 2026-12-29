<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriRehat;
use App\Models\Pengguna;
use App\Models\Rehat;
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
            'media_file'   => 'nullable|file|mimes:mp3,wav,aac|max:51200',
            'gambar_file'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'durasi'       => 'nullable|string|max:20',
            'warna'        => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'kategori'     => 'nullable|array',
            'kategori.*'   => 'nullable|string|max:50',
        ], [
            'judul.required'   => 'Judul konten wajib diisi.',
            'url_sumber.url'   => 'Format URL sumber tidak valid.',
            'media_file.mimes' => 'Format audio harus mp3, wav, atau aac.',
            'media_file.max'   => 'Ukuran berkas media maksimal 50 MB.',
            'gambar_file.image'=> 'Thumbnail harus berupa file gambar (jpg, png, webp).',
        ]);

        $jenis = $validated['jenis_konten'];
        $sourceUrl = $validated['url_sumber'] ?? $existing?->url_sumber;

        // ARTIKEL: wajib memiliki URL sumber.
        if ($jenis === 'artikel' && empty($sourceUrl)) {
            throw ValidationException::withMessages([
                'url_sumber' => 'URL tautan artikel wajib diisi.',
            ]);
        }

        // AUDIO: boleh upload file atau menggunakan URL.
        if (
            $jenis === 'audio'
            && ! $request->hasFile('media_file')
            && empty($sourceUrl)
            && empty($existing?->media_url)
        ) {
            throw ValidationException::withMessages([
                'url_sumber' => 'Upload audio atau masukkan URL audio.',
            ]);
        }

        // VIDEO: wajib menggunakan URL sumber.
        if ($jenis === 'video') {
            if (empty($sourceUrl)) {
                throw ValidationException::withMessages([
                    'url_sumber' => 'URL video wajib diisi.',
                ]);
            }
        }

        $oldMedia = $existing?->media_url;
        $oldGambar = $existing?->gambar;

        $mediaPath = null;
        $urlSumber = $sourceUrl;

        // AUDIO
        if ($jenis === 'audio') {
            if ($request->hasFile('media_file')) {
                $mediaPath = $request->file('media_file')
                    ->store('rehat/media', 'public');

                $urlSumber = null;
            } elseif (! empty($sourceUrl)) {
                $mediaPath = null;
            } else {
                $mediaPath = $existing?->media_url;
                $urlSumber = $existing?->url_sumber;
            }
        }

        // VIDEO
        elseif ($jenis === 'video') {
            // Semua video menggunakan URL eksternal.
            $mediaPath = null;
            $urlSumber = $sourceUrl;
        }

        // THUMBNAIL
        $gambarPath = $existing?->gambar;

        if ($request->hasFile('gambar_file')) {
            $gambarPath = $request->file('gambar_file')
                ->store('rehat/thumbnails', 'public');
        }

        $adminId = Session::get('admin_id')
            ?: Pengguna::where('role', 'admin')->value('id_user');

        $durasiDetik = $this->parseDurasiToSeconds($validated['durasi'] ?? null);

        if ($durasiDetik === null && $existing) {
            $durasiDetik = $existing->durasi_detik;
        }

        $rehat = DB::transaction(function () use (
            $existing,
            $validated,
            $jenis,
            $mediaPath,
            $gambarPath,
            $urlSumber,
            $adminId,
            $durasiDetik
        ) {
            $payload = [
                'jenis_konten' => $jenis,
                'status' => $validated['status'],
                'judul' => trim($validated['judul']),
                'deskripsi' => $validated['deskripsi'] ?? null,
                'kreator' => $validated['kreator']
                    ?? ($existing?->kreator ?: Session::get('admin_nama', 'Tim Curhatin')),
                'url_sumber' => $urlSumber,
                'media_url' => $mediaPath,
                'gambar' => $gambarPath,
                'durasi_detik' => $durasiDetik,
                'warna' => $validated['warna']
                    ?? ($existing?->warna ?: ($jenis === 'audio' ? '#4F4F4F' : null)),
            ];

            if ($existing) {
                $existing->update($payload);
                $rehat = $existing;
            } else {
                $rehat = Rehat::create($payload + [
                    'id_user' => $adminId,
                    'isi' => $validated['deskripsi'] ?? '',
                ]);
            }

            $this->syncKategori($rehat, $validated['kategori'] ?? []);

            return $rehat;
        });

        // Hapus file lama hanya setelah transaksi berhasil.
        if ($oldMedia && $oldMedia !== $mediaPath) {
            $this->deleteManagedStorageFile($oldMedia);
        }

        if ($oldGambar && $oldGambar !== $gambarPath) {
            $this->deleteManagedStorageFile($oldGambar);
        }

        return $rehat;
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
            'thumbnail_url' => Rehat::resolveUrl($rehat->gambar, 'images/admin/rehat') ?? '',
            'url_sumber'    => $rehat->url_sumber ?? '',
            'media_url'     => Rehat::resolveUrl($rawMedia) ?? '',
            'durasi_detik'  => $durasiDetik,
            'durasi_input'  => $durasiDetik > 0 ? sprintf('%02d:%02d', intdiv($durasiDetik, 60), $durasiDetik % 60) : '',
            'kategori'      => $rehat->kategoris->pluck('nama')->values()->all(),
        ];

        if ($rehat->jenis_konten === 'artikel') {
            $data['penulis'] = $rehat->kreator ?: 'Tim Curhatin';
            $data['baca'] = number_format((int) $rehat->jumlah_dilihat, 0, ',', '.') . ' baca';
        } else {
            $data['diputar'] = ((int) $rehat->jumlah_dilihat) . ' X Diputar';
            $menit = $durasiDetik > 0 ? max(1, (int) round($durasiDetik / 60)) : 0;
            $data['durasi'] = $menit > 0 ? 'Durasi ' . $menit . ' min' : 'Durasi -';
        }

        return $data;
    }
}
