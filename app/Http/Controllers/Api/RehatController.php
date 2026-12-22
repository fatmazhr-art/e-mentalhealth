<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KategoriRehat;
use App\Models\Rehat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RehatController extends Controller
{
    /**
     * Daftar konten Rehat yang berstatus dipublikasi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Rehat::with('kategoris')
            ->where('status', 'dipublikasi')
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id_rehat');

        if ($request->filled('kategori')) {
            $kategori = strtolower(trim($request->query('kategori')));
            if ($kategori === 'musik') {
                $kategori = 'audio';
            }

            if (in_array($kategori, ['artikel', 'audio', 'video'], true)) {
                $query->where('jenis_konten', $kategori);
            } else {
                $query->whereHas('kategoris', function ($q) use ($kategori) {
                    $q->whereRaw('LOWER(nama) = ?', [$kategori]);
                });
            }
        }

        if ($request->filled('topik')) {
            $topik = strtolower(trim($request->query('topik')));
            $query->whereHas('kategoris', function ($q) use ($topik) {
                $q->whereRaw('LOWER(nama) = ?', [$topik]);
            });
        }

        if ($request->filled('q')) {
            $search = trim($request->query('q'));
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        $items = $query->get()->map(fn (Rehat $item) => $this->formatRehat($item));

        return response()->json([
            'status' => 'success',
            'data'   => $items,
        ]);
    }

    /**
     * Daftar master kategori topik Rehat.
     */
    public function kategori(): JsonResponse
    {
        $daftar = KategoriRehat::orderBy('nama')->get(['id_kategori', 'nama']);

        return response()->json([
            'status' => 'success',
            'data'   => $daftar,
        ]);
    }

    /**
     * Detail satu konten Rehat dipublikasi sekaligus mencatat jumlah dilihat.
     */
    public function show(int $id): JsonResponse
    {
        $item = Rehat::with('kategoris')
            ->where('status', 'dipublikasi')
            ->find($id);

        if (! $item) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Konten Rehat tidak ditemukan',
            ], 404);
        }

        $item->increment('jumlah_dilihat');

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatRehat($item),
        ]);
    }

    private function formatRehat(Rehat $item): array
    {
        $rawMedia = $item->jenis_konten === 'artikel'
            ? ($item->url_sumber ?: $item->media_url)
            : ($item->media_url ?: $item->url_sumber);
        $mediaUrl = Rehat::resolveUrl($rawMedia);

        $thumbnail = Rehat::resolveUrl($item->gambar, 'images/admin/rehat');
        if (! $thumbnail && $item->jenis_konten === 'video') {
            $thumbnail = Rehat::youtubeThumbnailUrl($mediaUrl);
        }

        return [
            'id'             => $item->id_rehat,
            'judul'          => $item->judul,
            'kategori'       => $item->jenis_konten,
            'artis'          => $item->kreator,
            'thumbnail'      => $thumbnail,
            'media_url'      => $mediaUrl,
            'deskripsi'      => $item->deskripsi ?: $item->isi,
            'durasi_detik'   => $item->durasi_detik,
            'warna'          => $item->warna,
            'jumlah_dilihat' => $item->jumlah_dilihat,
            'kategoris'      => $item->kategoris->pluck('nama')->values(),
        ];
    }
}
