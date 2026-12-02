<?php

namespace Database\Seeders;

use App\Models\RekeningAnggaran;
use Illuminate\Database\Seeder;

class RekeningBelanjaSeeder extends Seeder
{
    /**
     * Daftar master rekening belanja APBDes sesuai Permendagri Nomor 20 Tahun 2018.
     *
     * @var array<int, array{0: string, 1: string, 2: ?string}>
     */
    private const DAFTAR_BELANJA = [
        ['5', 'Belanja', null],

        // 5.1 Belanja Pegawai
        ['5.1', 'Belanja Pegawai', '5'],
        ['5.1.1', 'Penghasilan Tetap dan Tunjangan Kepala Desa', '5.1'],
        ['5.1.1.01', 'Penghasilan Tetap Kepala Desa', '5.1.1'],
        ['5.1.1.02', 'Tunjangan Kepala Desa', '5.1.1'],
        ['5.1.1.90', 'Penerimaan Lainnya Kepala Desa yang Sah', '5.1.1'],

        ['5.1.2', 'Penghasilan Tetap dan Tunjangan Perangkat Desa', '5.1'],
        ['5.1.2.01', 'Penghasilan Tetap Perangkat Desa', '5.1.2'],
        ['5.1.2.02', 'Tunjangan Perangkat Desa', '5.1.2'],
        ['5.1.2.90', 'Penerimaan Lainnya Perangkat Desa yang Sah', '5.1.2'],

        ['5.1.3', 'Jaminan Sosial Kepala Desa dan Perangkat Desa', '5.1'],
        ['5.1.3.01', 'Jaminan Kesehatan Kepala Desa', '5.1.3'],
        ['5.1.3.02', 'Jaminan Kesehatan Perangkat Desa', '5.1.3'],
        ['5.1.3.03', 'Jaminan Ketenagakerjaan Kepala Desa', '5.1.3'],
        ['5.1.3.04', 'Jaminan Ketenagakerjaan Perangkat Desa', '5.1.3'],

        ['5.1.4', 'Tunjangan BPD', '5.1'],
        ['5.1.4.01', 'Tunjangan Kedudukan BPD', '5.1.4'],
        ['5.1.4.02', 'Tunjangan Kinerja BPD', '5.1.4'],

        // 5.2 Belanja Barang dan Jasa
        ['5.2', 'Belanja Barang dan Jasa', '5'],
        ['5.2.1', 'Belanja Barang Perlengkapan', '5.2'],
        ['5.2.1.01', 'Belanja Alat Tulis Kantor dan Benda Pos', '5.2.1'],
        ['5.2.1.02', 'Belanja Perlengkapan Alat-alat Listrik', '5.2.1'],
        ['5.2.1.03', 'Belanja Perlengkapan Alat Rumah Tangga dan Bahan Kebersihan', '5.2.1'],
        ['5.2.1.04', 'Belanja Bahan Bakar Minyak/Gas/Isi Ulang Tabung Pemadam Kebakaran', '5.2.1'],
        ['5.2.1.05', 'Belanja Barang Cetak dan Penggandaan', '5.2.1'],
        ['5.2.1.06', 'Belanja Barang Konsumsi (Makan/Minum)', '5.2.1'],
        ['5.2.1.07', 'Belanja Bahan/Material', '5.2.1'],
        ['5.2.1.08', 'Belanja Bendera/Umbul-umbul/Spanduk', '5.2.1'],
        ['5.2.1.09', 'Belanja Pakaian Dinas/Seragam/Atribut', '5.2.1'],
        ['5.2.1.10', 'Belanja Obat-obatan', '5.2.1'],
        ['5.2.1.11', 'Belanja Pakan Hewan/Ikan, Obat-obatan Hewan', '5.2.1'],
        ['5.2.1.12', 'Belanja Pupuk/Obat-obatan Pertanian', '5.2.1'],
        ['5.2.1.90', 'Belanja Barang Perlengkapan Lainnya', '5.2.1'],

        ['5.2.2', 'Belanja Jasa Honorarium', '5.2'],
        ['5.2.2.01', 'Belanja Jasa Honorarium Tim Pelaksana Kegiatan', '5.2.2'],
        ['5.2.2.02', 'Belanja Jasa Honorarium Pembantu Tugas Umum Desa/Operator', '5.2.2'],
        ['5.2.2.03', 'Belanja Jasa Honorarium/Insentif Pelayanan Desa', '5.2.2'],
        ['5.2.2.04', 'Belanja Jasa Honorarium Tenaga Ahli/Profesi/Konsultan/Narasumber', '5.2.2'],
        ['5.2.2.05', 'Belanja Jasa Honorarium Petugas', '5.2.2'],
        ['5.2.2.90', 'Belanja Jasa Honorarium Lainnya', '5.2.2'],

        ['5.2.3', 'Belanja Perjalanan Dinas', '5.2'],
        ['5.2.3.01', 'Belanja Perjalanan Dinas Dalam Kabupaten/Kota', '5.2.3'],
        ['5.2.3.02', 'Belanja Perjalanan Dinas Luar Kabupaten/Kota', '5.2.3'],
        ['5.2.3.03', 'Belanja Kursus/Pelatihan', '5.2.3'],

        ['5.2.4', 'Belanja Jasa Sewa', '5.2'],
        ['5.2.4.01', 'Belanja Jasa Sewa Bangunan/Gedung/Ruang', '5.2.4'],
        ['5.2.4.02', 'Belanja Jasa Sewa Peralatan/Perlengkapan', '5.2.4'],
        ['5.2.4.03', 'Belanja Jasa Sewa Sarana Mobilitas', '5.2.4'],
        ['5.2.4.90', 'Belanja Jasa Sewa Lainnya', '5.2.4'],

        ['5.2.5', 'Belanja Operasional Perkantoran', '5.2'],
        ['5.2.5.01', 'Belanja Jasa Langganan Listrik', '5.2.5'],
        ['5.2.5.02', 'Belanja Jasa Langganan Air Bersih', '5.2.5'],
        ['5.2.5.03', 'Belanja Jasa Langganan Majalah/Surat Kabar', '5.2.5'],
        ['5.2.5.04', 'Belanja Jasa Langganan Telepon', '5.2.5'],
        ['5.2.5.05', 'Belanja Jasa Langganan Internet', '5.2.5'],
        ['5.2.5.06', 'Belanja Jasa Kurir/Pos/Giro', '5.2.5'],
        ['5.2.5.07', 'Belanja Jasa Perpanjangan Ijin/Pajak', '5.2.5'],
        ['5.2.5.90', 'Belanja Operasional Perkantoran Lainnya', '5.2.5'],

        ['5.2.6', 'Belanja Pemeliharaan', '5.2'],
        ['5.2.6.01', 'Belanja Pemeliharaan Mesin dan Peralatan Berat', '5.2.6'],
        ['5.2.6.02', 'Belanja Pemeliharaan Kendaraan Bermotor', '5.2.6'],
        ['5.2.6.03', 'Belanja Pemeliharaan Peralatan', '5.2.6'],
        ['5.2.6.04', 'Belanja Pemeliharaan Bangunan', '5.2.6'],
        ['5.2.6.05', 'Belanja Pemeliharaan Jalan', '5.2.6'],
        ['5.2.6.06', 'Belanja Pemeliharaan Jembatan', '5.2.6'],
        ['5.2.6.07', 'Belanja Pemeliharaan Irigasi/Saluran Sungai/Embung', '5.2.6'],
        ['5.2.6.08', 'Belanja Pemeliharaan Jaringan dan Instalasi', '5.2.6'],
        ['5.2.6.90', 'Belanja Pemeliharaan Lainnya', '5.2.6'],

        // 5.3 Belanja Modal
        ['5.3', 'Belanja Modal', '5'],
        ['5.3.1', 'Belanja Modal Pengadaan Tanah', '5.3'],
        ['5.3.1.01', 'Belanja Modal Pembebasan/Pengadaan Tanah', '5.3.1'],

        ['5.3.2', 'Belanja Modal Pengadaan Peralatan, Mesin dan Alat Berat', '5.3'],
        ['5.3.2.01', 'Belanja Modal Peralatan dan Mesin - Honor Tim Pelaksana Kegiatan', '5.3.2'],
        ['5.3.2.02', 'Belanja Modal Peralatan Elektronik dan Alat Studio', '5.3.2'],
        ['5.3.2.03', 'Belanja Modal Peralatan Komputer', '5.3.2'],
        ['5.3.2.04', 'Belanja Modal Peralatan Mebelair dan Aksesoris Ruangan', '5.3.2'],
        ['5.3.2.05', 'Belanja Modal Peralatan Dapur', '5.3.2'],
        ['5.3.2.06', 'Belanja Modal Peralatan Alat Ukur', '5.3.2'],
        ['5.3.2.07', 'Belanja Modal Peralatan Rambu-rambu/Patok Tanah', '5.3.2'],
        ['5.3.2.08', 'Belanja Modal Peralatan Khusus Kesehatan', '5.3.2'],
        ['5.3.2.09', 'Belanja Modal Peralatan Khusus Pertanian/Perikanan/Peternakan', '5.3.2'],
        ['5.3.2.10', 'Belanja Modal Alat Bengkel', '5.3.2'],
        ['5.3.2.11', 'Belanja Modal Alat Berat', '5.3.2'],
        ['5.3.2.90', 'Belanja Modal Pengadaan Peralatan, Mesin dan Alat Berat Lainnya', '5.3.2'],

        ['5.3.3', 'Belanja Modal Kendaraan', '5.3'],
        ['5.3.3.01', 'Belanja Modal Kendaraan Darat Bermotor', '5.3.3'],
        ['5.3.3.02', 'Belanja Modal Angkutan Darat Tidak Bermotor', '5.3.3'],

        ['5.3.4', 'Belanja Modal Gedung, Bangunan dan Taman', '5.3'],
        ['5.3.4.01', 'Belanja Modal Gedung, Bangunan, Taman - Honor Pelaksana Kegiatan', '5.3.4'],
        ['5.3.4.02', 'Belanja Modal Gedung, Bangunan, Taman - Upah Tenaga Kerja', '5.3.4'],
        ['5.3.4.03', 'Belanja Modal Gedung, Bangunan, Taman - Bahan Baku/Material', '5.3.4'],
        ['5.3.4.04', 'Belanja Modal Gedung, Bangunan, Taman - Sewa Peralatan', '5.3.4'],
        ['5.3.4.05', 'Belanja Modal Gedung, Bangunan, Taman - Administrasi Kegiatan', '5.3.4'],
        ['5.3.4.90', 'Belanja Modal Gedung, Bangunan dan Taman Lainnya', '5.3.4'],

        ['5.3.5', 'Belanja Modal Jalan/Prasarana Jalan', '5.3'],
        ['5.3.5.01', 'Belanja Modal Jalan - Honor Pelaksana Kegiatan', '5.3.5'],
        ['5.3.5.02', 'Belanja Modal Jalan - Upah Tenaga Kerja', '5.3.5'],
        ['5.3.5.03', 'Belanja Modal Jalan - Bahan Baku/Material', '5.3.5'],
        ['5.3.5.04', 'Belanja Modal Jalan - Sewa Peralatan', '5.3.5'],
        ['5.3.5.05', 'Belanja Modal Jalan - Administrasi Kegiatan', '5.3.5'],
        ['5.3.5.90', 'Belanja Modal Jalan Lainnya', '5.3.5'],

        ['5.3.9', 'Belanja Modal Lainnya', '5.3'],
        ['5.3.9.01', 'Belanja Modal Khusus Pendidikan dan Perpustakaan', '5.3.9'],
        ['5.3.9.02', 'Belanja Modal Khusus Kesehatan', '5.3.9'],
        ['5.3.9.03', 'Belanja Modal Khusus Olahraga', '5.3.9'],
        ['5.3.9.04', 'Belanja Modal Khusus Kesenian/Kebudayaan/Keagamaan', '5.3.9'],
        ['5.3.9.05', 'Belanja Modal Tumbuhan/Tanaman', '5.3.9'],
        ['5.3.9.06', 'Belanja Modal Hewan', '5.3.9'],
        ['5.3.9.90', 'Belanja Modal Lainnya', '5.3.9'],

        // 5.4 Belanja Tidak Terduga
        ['5.4', 'Belanja Tidak Terduga', '5'],
        ['5.4.1', 'Belanja Tidak Terduga', '5.4'],
        ['5.4.1.01', 'Belanja Tidak Terduga', '5.4.1'],
    ];

    public function run(): void
    {
        $idByKode = [];

        foreach (self::DAFTAR_BELANJA as [$kode, $nama, $parent]) {
            $parentId = $parent
                ? ($idByKode[$parent] ?? RekeningAnggaran::where('kode', $parent)->value('id'))
                : null;

            $rekening = RekeningAnggaran::updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $nama,
                    'jenis' => 'belanja',
                    'parent_id' => $parentId,
                    'level' => substr_count($kode, '.') + 1,
                    'urutan' => (int) str_replace('.', '', $kode),
                    'aktif' => true,
                ]
            );

            $idByKode[$kode] = $rekening->id;
        }
    }
}
