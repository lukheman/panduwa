<?php

use Database\Seeders\RekeningBelanjaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pastikan master rekening belanja Permendagri 20/2018 tersedia dan
     * selaraskan kode lama pada data belanja kegiatan yang sudah ada.
     */
    public function up(): void
    {
        (new RekeningBelanjaSeeder)->run();

        $this->remapLegacyKegiatanBelanja();
    }

    private function remapLegacyKegiatanBelanja(): void
    {
        $mappings = [
            ['5.2.5.01', '%Alat Tulis Kantor%', '5.2.1.01', null],
            ['5.2.1.01', '%Bahan/Material%', '5.2.1.07', null],
            ['5.3.1.01', '%Peralatan dan Mesin%', '5.3.2.04', '%Operasional Pemerintahan%'],
            ['5.3.1.01', '%Peralatan dan Mesin%', '5.3.2.03', '%Sarana dan Prasarana%'],
            ['5.3.1.01', '%Peralatan dan Mesin%', '5.3.2.90', null],
            ['5.3.2.01', '%Gedung dan Bangunan%', '5.3.4.03', null],
            ['5.3.3.01', '%Modal Jalan%', '5.3.5.03', null],
        ];

        foreach ($mappings as [$oldCode, $uraianPattern, $newCode, $kegiatanPattern]) {
            $newId = DB::table('rekening_anggaran')->where('kode', $newCode)->value('id');

            if (! $newId) {
                continue;
            }

            $query = DB::table('kegiatan_belanja')
                ->where('kode_rekening', $oldCode)
                ->where('uraian', 'like', $uraianPattern);

            if ($kegiatanPattern !== null) {
                $kegiatanIds = DB::table('kegiatan')
                    ->where('nama_kegiatan', 'like', $kegiatanPattern)
                    ->pluck('id');

                if ($kegiatanIds->isEmpty()) {
                    continue;
                }

                $query->whereIn('kegiatan_id', $kegiatanIds);
            }

            $detailIds = $query->pluck('id');

            if ($detailIds->isEmpty()) {
                continue;
            }

            DB::table('kegiatan_belanja')
                ->whereIn('id', $detailIds)
                ->update([
                    'rekening_anggaran_id' => $newId,
                    'kode_rekening' => $newCode,
                ]);

            DB::table('pengeluaran')
                ->whereIn('kegiatan_belanja_id', $detailIds)
                ->update(['rekening_anggaran_id' => $newId]);
        }
    }

    public function down(): void
    {
        // Master data tetap dipertahankan saat migrasi dibatalkan.
    }
};
