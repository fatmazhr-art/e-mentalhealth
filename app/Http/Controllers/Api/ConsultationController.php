<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\KonsultasiException;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\SesiKonsultasi;
use App\Services\KonsultasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConsultationController extends Controller
{
    use ApiResponse;

    public function __construct(private KonsultasiService $konsultasi) {}

    public function index(Request $request)
    {
        $id = $request->user()->id_user;

        $sesi = SesiKonsultasi::with([
            'jadwal',
            'templateSesi',
            'konselor:id_user,nama,foto_profil',
            'user:id_user,nama_anonim',
        ])
            ->where(fn ($q) => $q->where('id_user', $id)
                ->orWhere('id_konselor', $id))
            ->orderByDesc('id_sesi_konsultasi')
            ->paginate(20);

        return $this->success($sesi, 'Berhasil mengambil sesi konsultasi');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
            ],
            'id_template_sesi' => [
                'required',
                'integer',
                'exists:template_sesi,id_template_sesi',
            ],
        ], [
            'tanggal.required' => 'Tanggal konsultasi wajib dipilih.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'id_template_sesi.required' => 'Sesi konsultasi wajib dipilih.',
            'id_template_sesi.exists' => 'Template sesi tidak ditemukan.',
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
                $data['tanggal'],
                $data['id_template_sesi']
            );
        } catch (KonsultasiException $e) {
            return $this->error(
                $e->getMessage(),
                null,
                $e->getCode() ?: 422
            );
        }

        return $this->success(
            $sesi->load(['templateSesi', 'konselor']),
            'Sesi berhasil dipesan',
            201
        );
    }

    public function cancel(Request $request, int $id)
    {
        try {
            $sesi = $this->konsultasi->batalkan(
                $id,
                $request->user()->id_user
            );
        } catch (KonsultasiException $e) {
            return $this->error(
                $e->getMessage(),
                null,
                $e->getCode() ?: 422
            );
        }

        return $this->success($sesi, 'Sesi berhasil dibatalkan');
    }
}
