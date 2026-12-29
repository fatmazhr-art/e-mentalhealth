<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\KonsultasiException;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\SesiKonsultasi;
use App\Services\KonsultasiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class ConsultationController extends Controller
{
    use ApiResponse;

    public function __construct(private KonsultasiService $konsultasi) {}

    public function index(Request $request)
    {
        $id = $request->user()->id_user;

        $sesi = SesiKonsultasi::with(['jadwal', 'konselor:id_user,nama', 'user:id_user,nama_anonim'])
            ->where(fn($q) => $q->where('id_user', $id)->orWhere('id_konselor', $id))
            ->orderByDesc('id_sesi_konsultasi')
            ->paginate(20);

        return $this->success($sesi, 'Berhasil mengambil sesi konsultasi');
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_jadwal' => [
                'required',
                'integer',
                'exists:jadwal_sesi,id_jadwal',
            ],
            'id_konselor' => [
                'required',
                'integer',
                Rule::exists('pengguna', 'id_user')
                    ->where('role', 'konselor'),
            ],
        ], [

            'id_jadwal.required' => 'Jadwal wajib dipilih.',
            'id_jadwal.exists'   => 'Jadwal tidak ditemukan.',
            'id_konselor.required' => 'Konselor wajib dipilih.',
            'id_konselor.exists'   => 'Konselor tidak ditemukan.',
        ]);

        if ($validator->fails()) {
            return $this->error(
                $validator->errors()->first(),
                $validator->errors(),
                422
            );
        }

        $data = $validator->validated();

        try {
            $sesi = $this->konsultasi->pesan(
                $request->user()->id_user,
                $data['id_jadwal'],
                $data['id_konselor']
            );
        } catch (KonsultasiException $e) {
            return $this->error(
                $e->getMessage(),
                null,
                $e->getCode() ?: 422
            );
        }

        return $this->success(
            $sesi->load(['jadwal', 'konselor']),
            'Sesi berhasil dipesan',
            201
        );
    }

    public function cancel(Request $request, int $id)
    {
        try {
            $sesi = $this->konsultasi->batalkan($id, $request->user()->id_user);
        } catch (KonsultasiException $e) {
            return $this->error($e->getMessage(), null, $e->getCode() ?: 422);
        }

        return $this->success($sesi, 'Sesi berhasil dibatalkan');
    }
}
