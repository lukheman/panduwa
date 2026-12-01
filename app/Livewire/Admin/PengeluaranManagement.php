<?php

namespace App\Livewire\Admin;

use App\Enums\KondisiInventaris;
use App\Enums\StatusKegiatan;
use App\Models\Inventaris;
use App\Models\Kegiatan;
use App\Models\KegiatanBelanja;
use App\Models\Pemasukan;
use App\Models\Pengeluaran;
use App\Models\RekeningAnggaran;
use App\Models\SumberDana;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kelola Pengeluaran')]
class PengeluaranManagement extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'dana')]
    public string $dana = SumberDana::KODE_DANA_DESA;

    public string $tanggal = '';

    public string $jumlah = '';

    public string $keterangan = '';

    public ?int $id_kegiatan = null;

    public ?int $kegiatan_belanja_id = null;

    public bool $catatSebagaiInventaris = false;

    public ?int $id_inventaris = null;

    public string $kode_barang = '';

    public string $nama_barang = '';

    public string $jumlah_barang = '1';

    public string $kondisi = KondisiInventaris::BAIK->value;

    public ?array $selectedKegiatanInfo = null;

    public ?int $editingPengeluaranId = null;

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingPengeluaranId = null;

    public ?Pengeluaran $viewingPengeluaran = null;

    public bool $showViewModal = false;

    protected function rules(): array
    {
        $rules = [
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'keterangan' => ['nullable', 'string'],
            'id_kegiatan' => ['nullable', 'exists:kegiatan,id'],
            'kegiatan_belanja_id' => ['nullable', 'exists:kegiatan_belanja,id'],
            'catatSebagaiInventaris' => ['boolean'],
            'kode_barang' => [
                Rule::requiredIf($this->catatSebagaiInventaris),
                'nullable',
                'string',
                'max:255',
                Rule::unique('inventaris', 'kode_barang')->ignore($this->id_inventaris),
            ],
            'nama_barang' => [Rule::requiredIf($this->catatSebagaiInventaris), 'nullable', 'string', 'max:255'],
            'jumlah_barang' => [Rule::requiredIf($this->catatSebagaiInventaris), 'nullable', 'integer', 'min:1', 'max:100000'],
            'kondisi' => [Rule::requiredIf($this->catatSebagaiInventaris), Rule::enum(KondisiInventaris::class)],
        ];

        return $rules;
    }

    public function mount(): void
    {
        $this->dana = SumberDana::normalisasiKode($this->dana);
        $this->tanggal = date('Y-m-d');
    }

    public function updatedDana(): void
    {
        $this->dana = SumberDana::normalisasiKode($this->dana);
        $this->id_kegiatan = null;
        $this->selectedKegiatanInfo = null;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedIdKegiatan($value): void
    {
        $this->kegiatan_belanja_id = null;
        if ($value) {
            $kegiatan = Kegiatan::query()->untukSumberDana($this->sumberDanaId())->withSum('pengeluarans', 'jumlah')->find($value);
            $realisasi = $kegiatan?->pengeluarans_sum_jumlah ?? 0;
            if ($this->editingPengeluaranId) {
                $realisasi -= Pengeluaran::find($this->editingPengeluaranId)?->jumlah ?? 0;
            }
            $this->selectedKegiatanInfo = $kegiatan ? ['anggaran' => $kegiatan->rencana_anggaran, 'realisasi' => $realisasi, 'sisa' => $kegiatan->rencana_anggaran - $realisasi] : null;
        } else {
            $this->selectedKegiatanInfo = null;
        }
    }

    public function getDetailBelanjaOptionsProperty()
    {
        return $this->id_kegiatan ? Kegiatan::find($this->id_kegiatan)?->belanjaDetails()->orderBy('kode_rekening')->get() ?? collect() : collect();
    }

    public function updatedCatatSebagaiInventaris(bool $value): void
    {
        if ($value && $this->kode_barang === '') {
            $this->kode_barang = 'INV-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -4));
        }
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->editingPengeluaranId = null;
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $pengeluaran = Pengeluaran::findOrFail($id);

        $this->editingPengeluaranId = $id;
        $this->tanggal = $pengeluaran->tanggal;
        $this->jumlah = (string) $pengeluaran->jumlah;
        $this->keterangan = $pengeluaran->keterangan ?? '';

        $this->id_kegiatan = $pengeluaran->id_kegiatan;
        $this->updatedIdKegiatan($this->id_kegiatan);
        $this->kegiatan_belanja_id = $pengeluaran->kegiatan_belanja_id;

        $inventaris = $pengeluaran->inventaris;
        $this->catatSebagaiInventaris = $inventaris !== null;
        $this->id_inventaris = $inventaris?->id;
        $this->kode_barang = $inventaris?->kode_barang ?? '';
        $this->nama_barang = $inventaris?->nama_barang ?? '';
        $this->jumlah_barang = (string) ($inventaris?->jumlah ?? 1);
        $this->kondisi = $inventaris?->kondisi?->value ?? KondisiInventaris::BAIK->value;

        $this->showModal = true;
    }

    public function save(): void
    {
        $sumberDanaId = $this->sumberDanaId();

        $validated = $this->validate();

        $validated['id_kegiatan'] = $validated['id_kegiatan'] ?: null;
        $validated['kegiatan_belanja_id'] = $validated['kegiatan_belanja_id'] ?: null;
        if ($validated['id_kegiatan']) {
            $kegiatanValid = Kegiatan::query()
                ->untukSumberDana($sumberDanaId)
                ->whereKey($validated['id_kegiatan'])
                ->exists();

            if (! $kegiatanValid) {
                $this->addError('id_kegiatan', 'Kegiatan yang dipilih bukan bagian dari '.SumberDana::labelUntukKode($this->dana).'.');

                return;
            }
        }

        $totalPemasukan = Pemasukan::query()->untukSumberDana($sumberDanaId)->sum('jumlah');
        $totalPengeluaran = Pengeluaran::query()->untukSumberDana($sumberDanaId)->sum('jumlah');

        if ($this->editingPengeluaranId) {
            $current = Pengeluaran::find($this->editingPengeluaranId);
            if ($current) {
                $totalPengeluaran -= $current->jumlah;
            }
        }

        $sisaAnggaran = $totalPemasukan - $totalPengeluaran;

        if ($validated['jumlah'] > $sisaAnggaran) {
            $this->addError('jumlah', 'Sisa Anggaran '.SumberDana::labelUntukKode($this->dana).' ('.$this->formatRupiah($sisaAnggaran).') tidak mencukupi untuk pengeluaran ini.');

            return;
        }

        if ($validated['id_kegiatan']) {
            $kegiatan = Kegiatan::withSum('pengeluarans', 'jumlah')->find($validated['id_kegiatan']);
            if ($kegiatan) {
                $realisasi = $kegiatan->pengeluarans_sum_jumlah ?? 0;

                if ($this->editingPengeluaranId && isset($current) && $current->id_kegiatan == $validated['id_kegiatan']) {
                    $realisasi -= $current->jumlah;
                }

                $sisaKegiatan = $kegiatan->rencana_anggaran - $realisasi;

                if ($validated['jumlah'] > $sisaKegiatan) {
                    $this->addError('jumlah', 'Sisa Anggaran untuk Kegiatan ini ('.$this->formatRupiah($sisaKegiatan).') tidak mencukupi.');

                    return;
                }
            }
        }

        DB::transaction(function () use ($validated, $sumberDanaId): void {
            $pengeluaran = $this->editingPengeluaranId
                ? Pengeluaran::findOrFail($this->editingPengeluaranId)
                : new Pengeluaran;

            $previousInventaris = $pengeluaran->inventaris;

            $pengeluaran->fill([
                'tanggal' => $validated['tanggal'],
                'jumlah' => $validated['jumlah'],
                'keterangan' => $validated['keterangan'],
                'id_kegiatan' => $validated['id_kegiatan'],
                'kegiatan_belanja_id' => $validated['kegiatan_belanja_id'],
                'sumber_dana_id' => $sumberDanaId,
                'rekening_anggaran_id' => $validated['kegiatan_belanja_id']
                    ? KegiatanBelanja::find($validated['kegiatan_belanja_id'])->rekening_anggaran_id
                    : ($validated['id_kegiatan'] ? RekeningAnggaran::where('kode', '5.2')->value('id') : RekeningAnggaran::where('kode', '5.9')->value('id')),
            ]);
            $pengeluaran->save();

            if ($validated['catatSebagaiInventaris']) {
                $inventaris = $previousInventaris ?? new Inventaris;
                $inventaris->fill([
                    'kode_barang' => $validated['kode_barang'],
                    'nama_barang' => $validated['nama_barang'],
                    'jumlah' => $validated['jumlah_barang'] ?? 1,
                    'tanggal_perolehan' => $validated['tanggal'],
                    'nilai_aset' => $validated['jumlah'],
                    'kondisi' => $validated['kondisi'],
                    'sumber_dana_id' => $sumberDanaId,
                    'id_pengeluaran' => $pengeluaran->id,
                    'keterangan' => $validated['keterangan'],
                ]);
                $inventaris->save();
            } elseif ($previousInventaris) {
                $previousInventaris->update(['id_pengeluaran' => null]);
            }
        });

        session()->flash(
            'success',
            $this->editingPengeluaranId
                ? 'Data pengeluaran berhasil diperbarui.'
                : 'Data pengeluaran berhasil ditambahkan.'
        );

        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function openViewModal(int $id): void
    {
        $this->viewingPengeluaran = Pengeluaran::with(['kegiatan', 'inventaris.sumberDana', 'sumberDana'])->findOrFail($id);
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingPengeluaran = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingPengeluaranId = $id;
        $this->showDeleteModal = true;
    }

    public function deletePengeluaran(): void
    {
        if ($this->deletingPengeluaranId) {
            Pengeluaran::destroy($this->deletingPengeluaranId);
            session()->flash('success', 'Data pengeluaran berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deletingPengeluaranId = null;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deletingPengeluaranId = null;
    }

    protected function resetForm(): void
    {
        $this->tanggal = date('Y-m-d');
        $this->jumlah = '';
        $this->keterangan = '';

        $this->id_kegiatan = null;
        $this->catatSebagaiInventaris = false;
        $this->kode_barang = '';
        $this->nama_barang = '';
        $this->jumlah_barang = '1';
        $this->kondisi = KondisiInventaris::BAIK->value;
        $this->selectedKegiatanInfo = null;
        $this->editingPengeluaranId = null;
    }

    protected function sumberDanaId(): ?int
    {
        return SumberDana::query()->where('kode', $this->dana)->value('id');
    }

    public function formatRupiah($angka)
    {
        return 'Rp '.number_format($angka, 0, ',', '.');
    }

    public function render()
    {
        $sumberDana = SumberDana::query()->where('kode', $this->dana)->first();
        $sumberDanaId = $sumberDana?->id;

        $query = Pengeluaran::query()
            ->untukSumberDana($sumberDanaId)
            ->with(['kegiatan.subBidang.bidang', 'inventaris.sumberDana']);

        $totalPengeluaran = (clone $query)->sum('jumlah');
        $totalBulanIni = (clone $query)->whereMonth('tanggal', date('m'))->whereYear('tanggal', date('Y'))->sum('jumlah');
        $totalPemasukan = Pemasukan::query()->untukSumberDana($sumberDanaId)->sum('jumlah');
        $sisaAnggaran = $totalPemasukan - $totalPengeluaran;

        $pengeluarans = $query->when($this->search, function ($q) {
            $q->where('keterangan', 'like', '%'.$this->search.'%');
        })
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10);

        $kegiatans = Kegiatan::query()
            ->untukSumberDana($sumberDanaId)
            ->where('status', '!=', StatusKegiatan::PERENCANAAN)
            ->orderBy('nama_kegiatan')
            ->get();

        return view('livewire.admin.pengeluaran-management', [
            'pengeluarans' => $pengeluarans,
            'sumberDana' => $sumberDana,
            'danaLabel' => SumberDana::labelUntukKode($this->dana),
            'kegiatans' => $kegiatans,
            'kondisiInventaris' => KondisiInventaris::cases(),
            'totalPengeluaran' => $totalPengeluaran,
            'totalBulanIni' => $totalBulanIni,
            'sisaAnggaran' => $sisaAnggaran,
        ]);
    }
}
