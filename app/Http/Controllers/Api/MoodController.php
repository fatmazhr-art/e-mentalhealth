<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\MoodTracker;
use App\Models\Perasaan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MoodController extends Controller
{
    use ApiResponse;

    private function journalColumn(): string
    {
        static $column = null;
        if ($column === null) {
            $column = Schema::hasColumn('moodtracker', 'journal_cipher')
                ? 'journal_cipher'
                : 'journal';
        }
        return $column;
    }

    /**
     * Daftar master perasaan untuk pilihan mood harian.
     */
    public function perasaan(): JsonResponse
    {
        $daftar = Perasaan::orderBy('id_perasaan')->get();

        return $this->success($daftar, 'Daftar perasaan berhasil dimuat');
    }

    /**
     * Riwayat mood milik pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MoodTracker::with('perasaan')
            ->where('id_user', $request->user()->id_user)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_mt');

        if ($request->filled('tanggal')) {
            $query->where('tanggal', $request->query('tanggal'));
        }

        if ($request->filled('bulan')) {
            $bulan = $request->query('bulan'); // format YYYY-MM
            if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
                $query->where('tanggal', 'like', $bulan . '-%');
            }
        }

        $items = $query->get()->map(fn (MoodTracker $item) => $this->formatMood($item));

        return $this->success($items, 'Riwayat mood berhasil dimuat');
    }

    /**
     * Simpan catatan mood harian baru (jurnal otomatis terenkripsi oleh cast model).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_perasaan' => 'required|integer|exists:perasaan,id_perasaan',
            'jurnal'      => 'nullable|string|max:5000',
            'tanggal'     => 'nullable|date',
        ]);

        $journalCol = $this->journalColumn();

        $mood = MoodTracker::create([
            'id_user'     => $request->user()->id_user,
            'id_perasaan' => $validated['id_perasaan'],
            $journalCol   => $validated['jurnal'] ?? null,
            'tanggal'     => $validated['tanggal'] ?? now()->toDateString(),
        ]);

        $mood->load('perasaan');

        return $this->success($this->formatMood($mood), 'Catatan mood berhasil disimpan', 201);
    }

    /**
     * Detail satu catatan mood milik pengguna.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $mood = MoodTracker::with('perasaan')
            ->where('id_user', $request->user()->id_user)
            ->find($id);

        if (! $mood) {
            return $this->error('Catatan mood tidak ditemukan', null, 404);
        }

        return $this->success($this->formatMood($mood));
    }

    /**
     * Perbarui catatan mood milik pengguna.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $mood = MoodTracker::where('id_user', $request->user()->id_user)->find($id);

        if (! $mood) {
            return $this->error('Catatan mood tidak ditemukan', null, 404);
        }

        $validated = $request->validate([
            'id_perasaan' => 'sometimes|required|integer|exists:perasaan,id_perasaan',
            'jurnal'      => 'nullable|string|max:5000',
            'tanggal'     => 'sometimes|required|date',
        ]);

        $journalCol = $this->journalColumn();

        if (array_key_exists('id_perasaan', $validated)) {
            $mood->id_perasaan = $validated['id_perasaan'];
        }
        if (array_key_exists('jurnal', $validated)) {
            $mood->{$journalCol} = $validated['jurnal'];
        }
        if (array_key_exists('tanggal', $validated)) {
            $mood->tanggal = $validated['tanggal'];
        }
        $mood->save();
        $mood->load('perasaan');

        return $this->success($this->formatMood($mood), 'Catatan mood berhasil diperbarui');
    }

    /**
     * Hapus catatan mood milik pengguna.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $mood = MoodTracker::where('id_user', $request->user()->id_user)->find($id);

        if (! $mood) {
            return $this->error('Catatan mood tidak ditemukan', null, 404);
        }

        $mood->delete();

        return $this->success(null, 'Catatan mood berhasil dihapus');
    }

    private function formatMood(MoodTracker $item): array
    {
        $journalCol = $this->journalColumn();

        return [
            'id_mt'       => $item->id_mt,
            'id_perasaan' => $item->id_perasaan,
            'perasaan'    => $item->perasaan ? [
                'id_perasaan' => $item->perasaan->id_perasaan,
                'nama'        => $item->perasaan->nama,
                'kategori'    => $item->perasaan->kategori,
            ] : null,
            'jurnal'      => $item->{$journalCol},
            'tanggal'     => $item->tanggal,
        ];
    }
}
