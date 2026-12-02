<?php

use App\Livewire\Admin\KegiatanManagement;
use App\Models\Kegiatan;
use App\Models\Pemasukan;
use App\Models\Pengeluaran;
use App\Models\RekeningAnggaran;
use App\Models\SumberDana;
use Livewire\Livewire;

beforeEach(function () {
    $this->sumberDana = SumberDana::firstOrCreate(
        ['kode' => SumberDana::KODE_ALOKASI_DANA_DESA],
        ['nama' => 'Alokasi Dana Desa']
    );

    $this->rekening = RekeningAnggaran::firstOrCreate(
        ['kode' => '5.2.2.03'],
        [
            'nama' => 'Belanja Jasa Honorarium',
            'jenis' => 'belanja',
            'level' => 3,
            'urutan' => 52203,
            'aktif' => true,
        ]
    );

    Pemasukan::create([
        'sumber_dana' => 'Alokasi Dana Desa',
        'sumber_dana_id' => $this->sumberDana->id,
        'jumlah' => 100000000,
        'tanggal' => '2026-11-25',
    ]);
});

it('menyimpan kegiatan meski total detail berbeda dengan rencana anggaran', function () {
    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Penyelenggaraan Operasional Desa')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '20000000')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Pembelian Barang dan Jasa')
        ->set('detailBelanja.0.anggaran', '13000000')
        ->call('save')
        ->assertHasNoErrors();

    $kegiatan = Kegiatan::where('nama_kegiatan', 'Penyelenggaraan Operasional Desa')->firstOrFail();

    expect((float) $kegiatan->rencana_anggaran)->toBe(20000000.0)
        ->and((float) $kegiatan->belanjaDetails()->first()->anggaran)->toBe(13000000.0);
});

it('menampilkan realisasi per obyek detail di modal detail kegiatan', function () {
    $kegiatan = Kegiatan::create([
        'nama_kegiatan' => 'Penyelenggaraan Operasional Desa',
        'lokasi' => 'Kantor Desa',
        'rencana_anggaran' => 20000000,
        'status' => 'berjalan',
        'sumber_dana_id' => $this->sumberDana->id,
    ]);

    $detail = $kegiatan->belanjaDetails()->create([
        'rekening_anggaran_id' => $this->rekening->id,
        'kode_rekening' => $this->rekening->kode,
        'uraian' => 'Pembelian Barang dan Jasa',
        'anggaran' => 13000000,
    ]);

    Pengeluaran::create([
        'jumlah' => 5000000,
        'tanggal' => '2026-11-25',
        'keterangan' => 'Pembelian barang',
        'id_kegiatan' => $kegiatan->id,
        'kegiatan_belanja_id' => $detail->id,
        'sumber_dana_id' => $this->sumberDana->id,
        'rekening_anggaran_id' => $this->rekening->id,
    ]);

    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->call('openDetailModal', $kegiatan->id)
        ->assertSee('Rp 5.000.000')
        ->assertSee('Rp 13.000.000')
        ->assertSee('Rp 8.000.000');
});

it('mempertahankan tautan pengeluaran ketika detail kegiatan diedit', function () {
    $kegiatan = Kegiatan::create([
        'nama_kegiatan' => 'Penyelenggaraan Operasional Desa',
        'lokasi' => 'Kantor Desa',
        'rencana_anggaran' => 20000000,
        'status' => 'perencanaan',
        'sumber_dana_id' => $this->sumberDana->id,
    ]);

    $detail = $kegiatan->belanjaDetails()->create([
        'rekening_anggaran_id' => $this->rekening->id,
        'kode_rekening' => $this->rekening->kode,
        'uraian' => 'Pembelian Barang dan Jasa',
        'anggaran' => 13000000,
    ]);

    $pengeluaran = Pengeluaran::create([
        'jumlah' => 5000000,
        'tanggal' => '2026-11-25',
        'keterangan' => 'Pembelian barang',
        'id_kegiatan' => $kegiatan->id,
        'kegiatan_belanja_id' => $detail->id,
        'sumber_dana_id' => $this->sumberDana->id,
        'rekening_anggaran_id' => $this->rekening->id,
    ]);

    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->call('openEditModal', $kegiatan->id)
        ->set('detailBelanja.0.anggaran', '14000000')
        ->call('save')
        ->assertHasNoErrors();

    expect($pengeluaran->fresh()->kegiatan_belanja_id)->toBe($detail->id)
        ->and((float) $detail->fresh()->anggaran)->toBe(14000000.0);
});

it('mencatat otomatis maksimal total detail ketika rencana anggaran lebih besar', function () {
    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Selesai')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '20000000')
        ->set('status', 'selesai')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Pembelian Barang dan Jasa')
        ->set('detailBelanja.0.anggaran', '13000000')
        ->call('save')
        ->assertHasNoErrors();

    $kegiatan = Kegiatan::where('nama_kegiatan', 'Kegiatan Selesai')->firstOrFail();

    expect((float) $kegiatan->pengeluarans()->sum('jumlah'))->toBe(13000000.0);
});

it('menerima pembaruan detailBelanja sebagai satu array tanpa error', function () {
    $rekening = RekeningAnggaran::firstOrCreate(
        ['kode' => '5.2.1.05'],
        [
            'nama' => 'Belanja Barang Cetak dan Penggandaan',
            'jenis' => 'belanja',
            'level' => 4,
        ]
    );

    Livewire::test(KegiatanManagement::class)
        ->set('detailBelanja', [
            ['rekening_id' => $rekening->id, 'uraian' => '', 'anggaran' => 100000],
        ])
        ->assertSet('detailBelanja.0.uraian', '');
});

it('mengisi otomatis uraian saat rekening pada detail dipilih', function () {
    $rekening = RekeningAnggaran::firstOrCreate(
        ['kode' => '5.2.1.06'],
        [
            'nama' => 'Belanja Barang Konsumsi (Makan/Minum)',
            'jenis' => 'belanja',
            'level' => 4,
        ]
    );

    Livewire::test(KegiatanManagement::class)
        ->set('detailBelanja', [
            ['rekening_id' => '', 'uraian' => '', 'anggaran' => 100000],
        ])
        ->set('detailBelanja.0.rekening_id', $rekening->id)
        ->assertSet('detailBelanja.0.uraian', 'Belanja Barang Konsumsi (Makan/Minum)');
});

it('menghitung sisa anggaran dari kolom anggaran pemasukan', function () {
    Pemasukan::query()->delete();

    Pemasukan::create([
        'sumber_dana' => 'Alokasi Dana Desa',
        'sumber_dana_id' => $this->sumberDana->id,
        'jumlah' => 360000000,
        'anggaran' => 450000000,
        'tanggal' => '2026-11-25',
    ]);

    foreach ([180000000, 100000000, 100000000, 50000000] as $rencana) {
        Kegiatan::create([
            'nama_kegiatan' => 'Kegiatan Existing '.$rencana,
            'lokasi' => 'Kantor Desa',
            'rencana_anggaran' => $rencana,
            'status' => 'perencanaan',
            'sumber_dana_id' => $this->sumberDana->id,
        ]);
    }

    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Sisa Anggaran')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '333333')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Belanja Jasa Honorarium')
        ->set('detailBelanja.0.anggaran', '333333')
        ->call('save')
        ->assertHasNoErrors();

    expect(Kegiatan::where('nama_kegiatan', 'Kegiatan Sisa Anggaran')->exists())->toBeTrue();
});

it('mengizinkan rencana anggaran melebihi sisa anggaran karena masih perencanaan', function () {
    Pemasukan::query()->delete();

    Pemasukan::create([
        'sumber_dana' => 'Alokasi Dana Desa',
        'sumber_dana_id' => $this->sumberDana->id,
        'jumlah' => 360000000,
        'anggaran' => 450000000,
        'tanggal' => '2026-11-25',
    ]);

    foreach ([180000000, 100000000, 100000000, 50000000] as $rencana) {
        Kegiatan::create([
            'nama_kegiatan' => 'Kegiatan Existing '.$rencana,
            'lokasi' => 'Kantor Desa',
            'rencana_anggaran' => $rencana,
            'status' => 'perencanaan',
            'sumber_dana_id' => $this->sumberDana->id,
        ]);
    }

    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Melebihi Sisa')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '21000000')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Belanja Jasa Honorarium')
        ->set('detailBelanja.0.anggaran', '21000000')
        ->call('save')
        ->assertHasNoErrors();

    expect(Kegiatan::where('nama_kegiatan', 'Kegiatan Melebihi Sisa')->exists())->toBeTrue();
});

it('menampilkan realisasi otomatis di form edit dan menyimpan perubahan manual', function () {
    $kegiatan = Kegiatan::create([
        'nama_kegiatan' => 'Kegiatan Realisasi Otomatis',
        'lokasi' => 'Kantor Desa',
        'rencana_anggaran' => 20000000,
        'status' => 'berjalan',
        'sumber_dana_id' => $this->sumberDana->id,
    ]);

    $detail = $kegiatan->belanjaDetails()->create([
        'rekening_anggaran_id' => $this->rekening->id,
        'kode_rekening' => $this->rekening->kode,
        'uraian' => 'Belanja Jasa Honorarium',
        'anggaran' => 13000000,
    ]);

    Pengeluaran::create([
        'jumlah' => 5000000,
        'tanggal' => '2026-11-25',
        'keterangan' => 'Realisasi Anggaran Kegiatan: Kegiatan Realisasi Otomatis',
        'id_kegiatan' => $kegiatan->id,
        'kegiatan_belanja_id' => $detail->id,
        'sumber_dana_id' => $this->sumberDana->id,
        'rekening_anggaran_id' => $this->rekening->id,
    ]);

    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->call('openEditModal', $kegiatan->id)
        ->assertSet('detailBelanja.0.realisasi', 5000000.0)
        ->set('detailBelanja.0.realisasi', '7000000')
        ->call('save')
        ->assertHasNoErrors();

    expect((float) $detail->fresh()->pengeluarans()->sum('jumlah'))->toBe(7000000.0)
        ->and($detail->fresh()->pengeluarans()->first()->keterangan)->toContain('Realisasi Manual Kegiatan');
});

it('menyimpan realisasi manual yang diisi saat membuat kegiatan', function () {
    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Realisasi Manual')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '20000000')
        ->set('status', 'berjalan')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Belanja Jasa Honorarium')
        ->set('detailBelanja.0.anggaran', '13000000')
        ->set('detailBelanja.0.realisasi', '3000000')
        ->call('save')
        ->assertHasNoErrors();

    $detail = Kegiatan::where('nama_kegiatan', 'Kegiatan Realisasi Manual')
        ->firstOrFail()
        ->belanjaDetails()
        ->firstOrFail();

    expect((float) $detail->pengeluarans()->sum('jumlah'))->toBe(3000000.0)
        ->and($detail->pengeluarans()->first()->keterangan)->toContain('Realisasi Manual Kegiatan');
});

it('membiarkan realisasi otomatis ketika tidak diubah', function () {
    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Selesai Otomatis')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '20000000')
        ->set('status', 'selesai')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Belanja Jasa Honorarium')
        ->set('detailBelanja.0.anggaran', '13000000')
        ->call('save')
        ->assertHasNoErrors();

    $detail = Kegiatan::where('nama_kegiatan', 'Kegiatan Selesai Otomatis')
        ->firstOrFail()
        ->belanjaDetails()
        ->firstOrFail();

    expect((float) $detail->pengeluarans()->sum('jumlah'))->toBe(13000000.0)
        ->and($detail->pengeluarans()->first()->keterangan)->toContain('Realisasi Anggaran Kegiatan');
});

it('menolak realisasi manual bernilai negatif', function () {
    Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->set('nama_kegiatan', 'Kegiatan Realisasi Negatif')
        ->set('lokasi', 'Kantor Desa')
        ->set('rencana_anggaran', '20000000')
        ->set('detailBelanja.0.rekening_id', (string) $this->rekening->id)
        ->set('detailBelanja.0.uraian', 'Belanja Jasa Honorarium')
        ->set('detailBelanja.0.anggaran', '13000000')
        ->set('detailBelanja.0.realisasi', '-1')
        ->call('save')
        ->assertHasErrors('detailBelanja.0.realisasi');
});

it('menampilkan seluruh kelompok dan obyek rekening belanja standar pada perencanaan ADD', function () {
    $component = Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_ALOKASI_DANA_DESA)
        ->call('openCreateModal');

    foreach ([
        '5.1.1 - Penghasilan Tetap dan Tunjangan Kepala Desa',
        '5.1.2 - Penghasilan Tetap dan Tunjangan Perangkat Desa',
        '5.2.1 - Belanja Barang Perlengkapan',
        '5.2.2 - Belanja Jasa Honorarium',
        '5.2.3 - Belanja Perjalanan Dinas',
        '5.2.5 - Belanja Operasional Perkantoran',
        '5.2.6 - Belanja Pemeliharaan',
        '5.3.2 - Belanja Modal Pengadaan Peralatan, Mesin dan Alat Berat',
        '5.3.4 - Belanja Modal Gedung, Bangunan dan Taman',
        '5.3.9 - Belanja Modal Lainnya',
        '5.1.1.01 - Penghasilan Tetap Kepala Desa',
        '5.1.2.01 - Penghasilan Tetap Perangkat Desa',
        '5.2.6.01 - Belanja Pemeliharaan Mesin dan Peralatan Berat',
        '5.3.9.90 - Belanja Modal Lainnya',
    ] as $label) {
        $component->assertSee($label, false);
    }
});

it('menampilkan seluruh detail rekening obyek yang dibutuhkan pada perencanaan Dana Desa', function () {
    SumberDana::firstOrCreate(
        ['kode' => SumberDana::KODE_DANA_DESA],
        ['nama' => 'Dana Desa']
    );

    $component = Livewire::test(KegiatanManagement::class)
        ->set('dana', SumberDana::KODE_DANA_DESA)
        ->call('openCreateModal');

    foreach ([
        '5.2.2.03 - Belanja Jasa Honorarium/Insentif Pelayanan Desa',
        '5.2.2.04 - Belanja Jasa Honorarium Tenaga Ahli/Profesi/Konsultan/Narasumber',
        '5.2.1.05 - Belanja Barang Cetak dan Penggandaan',
        '5.2.1.06 - Belanja Barang Konsumsi (Makan/Minum)',
        '5.3.4.01 - Belanja Modal Gedung, Bangunan, Taman - Honor Pelaksana Kegiatan',
        '5.3.4.02 - Belanja Modal Gedung, Bangunan, Taman - Upah Tenaga Kerja',
        '5.3.4.03 - Belanja Modal Gedung, Bangunan, Taman - Bahan Baku/Material',
        '5.2.1.02 - Belanja Perlengkapan Alat-alat Listrik',
        '5.3.2.09 - Belanja Modal Peralatan Khusus Pertanian/Perikanan/Peternakan',
        '5.2.1.12 - Belanja Pupuk/Obat-obatan Pertanian',
        '5.2.6.07 - Belanja Pemeliharaan Irigasi/Saluran Sungai/Embung',
    ] as $label) {
        $component->assertSee($label, false);
    }
});
