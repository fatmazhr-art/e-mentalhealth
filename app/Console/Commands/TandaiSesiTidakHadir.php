<?php

namespace App\Console\Commands;

use App\Events\StatusSesiBerubah;
use App\Models\SesiKonsultasi;
use App\Models\TemplateSesi;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:tandai-sesi-tidak-hadir')]
#[Description('Menandai sesi konsultasi yang tidak dihadiri mahasiswa')]
class TandaiSesiTidakHadir extends Command
{
    public function handle(): int
    {
        $jumlahDiproses = 0;

        $idSesiList = SesiKonsultasi::query()
            ->where('status', 'menunggu')
            ->whereNotNull('id_template_sesi')
            ->orderBy('id_sesi_konsultasi')
            ->pluck('id_sesi_konsultasi');

        foreach ($idSesiList as $idSesi) {
            $sesi = DB::transaction(function () use ($idSesi) {
                $sesi = SesiKonsultasi::lockForUpdate()
                    ->find($idSesi);

                if (! $sesi || $sesi->status !== 'menunggu') {
                    return null;
                }

                $template = TemplateSesi::find(
                    $sesi->id_template_sesi
                );

                if (! $template) {
                    return null;
                }

                $waktuSelesai = Carbon::parse(
                    $sesi->tanggal . ' ' . $template->jam_selesai
                );

                if ($waktuSelesai->gt(now())) {
                    return null;
                }

                $sesi->update([
                    'status' => 'tidak_hadir',
                ]);

                return $sesi;
            });

            if ($sesi) {
                StatusSesiBerubah::dispatch(
                    $sesi,
                    'menunggu',
                    null
                );

                $jumlahDiproses++;
            }
        }

        $this->info(
            "Berhasil menandai {$jumlahDiproses} sesi sebagai tidak_hadir."
        );

        return self::SUCCESS;
    }
}
