@php
    $namaDesaKop = strtoupper((string) ($namaDesa ?? config('desa.nama', 'WAINDAWULA')));
    $namaKecamatanKop = strtoupper((string) ($namaKecamatan ?? config('desa.kecamatan', 'SIOMPU')));
    $namaKabupatenKop = strtoupper((string) ($namaKabupaten ?? config('desa.kabupaten', 'BUTON SELATAN')));
    $alamatDesaKop = (string) ($alamatDesa ?? config('desa.alamat', 'Desa Waindawula, Kecamatan Siompu, Kabupaten Buton Selatan'));
    $logoRelatif = (string) ($logoPath ?? config('desa.logo', 'assets/images/logo-desa.png'));
    $logoAbsolut = $logoRelatif !== '' ? public_path($logoRelatif) : null;
    $adaLogo = $logoAbsolut && is_file($logoAbsolut);
@endphp

<div class="kop-surat">
    <table class="kop-tabel">
        <tr>
            @if ($adaLogo)
                <td class="kop-logo">
                    <img src="{{ $logoAbsolut }}" alt="Logo Desa">
                </td>
            @endif
            <td class="kop-teks">
                <div class="kop-instansi">PEMERINTAH KABUPATEN {{ $namaKabupatenKop }}</div>
                <div class="kop-kecamatan">KECAMATAN {{ $namaKecamatanKop }}</div>
                <div class="kop-desa">PEMERINTAH DESA {{ $namaDesaKop }}</div>
                @if ($alamatDesaKop !== '')
                    <div class="kop-alamat">{{ $alamatDesaKop }}</div>
                @endif
            </td>
            @if ($adaLogo)
                <td class="kop-penyeimbang"></td>
            @endif
        </tr>
    </table>
    <div class="kop-garis-tebal"></div>
    <div class="kop-garis-tipis"></div>
</div>
