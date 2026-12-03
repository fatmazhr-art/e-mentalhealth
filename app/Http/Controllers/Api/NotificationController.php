<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $data = Notifikasi::where('id_user', $request->user()->id_user)
            ->orderByDesc('id_notifikasi')
            ->paginate(20);

        return $this->success($data, 'Berhasil mengambil notifikasi');
    }

    public function read(Request $request, int $id)
    {
        $notif = Notifikasi::where('id_user', $request->user()->id_user)->find($id);

        if (! $notif) {
            return $this->error('Notifikasi tidak ditemukan.', null, 404);
        }

        $notif->update(['sudah_dibaca' => true, 'waktu_baca' => now()]);

        return $this->success($notif, 'Notifikasi ditandai sudah dibaca');
    }

    public function readAll(Request $request)
    {
        $jumlah = Notifikasi::where('id_user', $request->user()->id_user)
            ->where('sudah_dibaca', false)
            ->update(['sudah_dibaca' => true, 'waktu_baca' => now()]);

        return $this->success(['diperbarui' => $jumlah], 'Semua notifikasi ditandai sudah dibaca');
    }

    public function destroy(Request $request, int $id)
    {
        $notif = Notifikasi::where('id_user', $request->user()->id_user)->find($id);

        if (! $notif) {
            return $this->error('Notifikasi tidak ditemukan.', null, 404);
        }

        $notif->delete();

        return $this->success(null, 'Notifikasi dihapus');
    }
}
