<?php

namespace App\Livewire\Admin;

use App\Enums\KondisiInventaris;
use App\Models\Inventaris;
use App\Models\Pengeluaran;
use App\Models\SumberDana;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kelola Inventaris')]
class InventarisManagement extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public string $kode_barang = '';

    public string $nama_barang = '';

    public string $jumlah = '1';

    public string $tanggal_perolehan = '';

    public string $nilai_aset = '';

    public ?int $sumber_dana_id = null;

    public ?int $id_pengeluaran = null;

    public string $keterangan = '';

    public string $kondisi = KondisiInventaris::BAIK->value;

    /** @var array<int, array{kode_barang: string, nama_barang: string, jumlah: string, kondisi: string}> */
    public array $items = [];

    public ?int $editingInventarisId = null;

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingInventarisId = null;

    public ?Inventaris $viewingInventaris = null;

    public bool $showViewModal = false;

    protected function rules(): array
    {
        return [
            'tanggal_perolehan' => ['required', 'date'],
            'nilai_aset' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'sumber_dana_id' => ['required', 'integer', 'exists:sumber_dana,id'],
            'id_pengeluaran' => ['nullable', 'integer', 'exists:pengeluaran,id'],
            'keterangan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => [
                'required',
                'string',
                'max:255',
                'distinct',
                Rule::unique('inventaris_items', 'kode_barang')->where(
                    fn ($query) => $this->editingInventarisId
                        ? $query->where('inventaris_id', '!=', $this->editingInventarisId)
                        : $query
                ),
                Rule::unique('inventaris', 'kode_barang')->ignore($this->editingInventarisId),
            ],
            'items.*.nama_barang' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.kondisi' => ['required', Rule::enum(KondisiInventaris::class)],
        ];
    }

    public function mount()
    {
        $this->tanggal_perolehan = date('Y-m-d');
        $this->items = [$this->makeEmptyItem()];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedIdPengeluaran($value): void
    {
        if (! $value) {
            return;
        }

        $pengeluaran = Pengeluaran::with('sumberDana')->find($value);

        if (! $pengeluaran) {
            return;
        }

        $this->sumber_dana_id = $pengeluaran->sumber_dana_id ?? $this->sumberDanaDanaDesaId();
        $this->nilai_aset = (string) $pengeluaran->jumlah;
        $this->tanggal_perolehan = $pengeluaran->tanggal;
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->sumber_dana_id = $this->sumberDanaDanaDesaId();
        $this->editingInventarisId = null;
        $this->items = [$this->makeEmptyItem()];
        $this->showModal = true;
    }

    public function addItem(): void
    {
        $this->items[] = $this->makeEmptyItem();
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function openEditModal(int $id): void
    {
        $inventaris = Inventaris::with('items')->findOrFail($id);

        $this->editingInventarisId = $id;
        $this->tanggal_perolehan = $inventaris->tanggal_perolehan;
        $this->nilai_aset = (string) $inventaris->nilai_aset;
        $this->sumber_dana_id = $inventaris->sumber_dana_id;
        $this->id_pengeluaran = $inventaris->id_pengeluaran;
        $this->keterangan = $inventaris->keterangan ?? '';

        if ($inventaris->items->isNotEmpty()) {
            $this->items = $inventaris->items->map(fn ($item) => [
                'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang,
                'jumlah' => (string) $item->jumlah,
                'kondisi' => $item->kondisi->value,
            ])->values()->all();
        } else {
            $this->items = [[
                'kode_barang' => $inventaris->kode_barang,
                'nama_barang' => $inventaris->nama_barang,
                'jumlah' => (string) $inventaris->jumlah,
                'kondisi' => $inventaris->kondisi->value,
            ]];
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $pengeluaran = ($validated['id_pengeluaran'] ?? null)
            ? Pengeluaran::findOrFail($validated['id_pengeluaran'])
            : null;

        $headerData = [
            'kode_barang' => $validated['items'][0]['kode_barang'],
            'nama_barang' => collect($validated['items'])->pluck('nama_barang')->implode(', '),
            'jumlah' => collect($validated['items'])->sum(fn (array $item) => (int) $item['jumlah']),
            'kondisi' => $validated['items'][0]['kondisi'],
            'tanggal_perolehan' => $pengeluaran ? $pengeluaran->tanggal : $validated['tanggal_perolehan'],
            'nilai_aset' => $pengeluaran ? $pengeluaran->jumlah : $validated['nilai_aset'],
            'sumber_dana_id' => $pengeluaran
                ? ($pengeluaran->sumber_dana_id ?? $this->sumberDanaDanaDesaId())
                : $validated['sumber_dana_id'],
            'id_pengeluaran' => $validated['id_pengeluaran'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
        ];

        DB::transaction(function () use ($headerData, $validated) {
            if ($this->editingInventarisId) {
                $inventaris = Inventaris::findOrFail($this->editingInventarisId);
                $inventaris->update($headerData);
                $inventaris->items()->delete();
                $inventaris->items()->createMany($validated['items']);
            } else {
                $inventaris = Inventaris::create($headerData);
                $inventaris->items()->createMany($validated['items']);
            }
        });

        session()->flash('success', $this->editingInventarisId
            ? 'Data inventaris berhasil diperbarui.'
            : 'Data inventaris berhasil ditambahkan.');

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
        $this->viewingInventaris = Inventaris::with(['pengeluaran.sumberDana', 'sumberDana', 'items'])->findOrFail($id);
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewingInventaris = null;
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingInventarisId = $id;
        $this->showDeleteModal = true;
    }

    public function deleteInventaris(): void
    {
        if ($this->deletingInventarisId) {
            Inventaris::destroy($this->deletingInventarisId);
            session()->flash('success', 'Data inventaris berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deletingInventarisId = null;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deletingInventarisId = null;
    }

    protected function resetForm(): void
    {
        $this->kode_barang = '';
        $this->nama_barang = '';
        $this->jumlah = '1';
        $this->tanggal_perolehan = date('Y-m-d');
        $this->nilai_aset = '';
        $this->sumber_dana_id = null;
        $this->id_pengeluaran = null;
        $this->keterangan = '';
        $this->kondisi = KondisiInventaris::BAIK->value;
        $this->items = [];
        $this->editingInventarisId = null;
    }

    /**
     * Buat item kosong baru dengan kode barang unik.
     *
     * @return array{kode_barang: string, nama_barang: string, jumlah: string, kondisi: string}
     */
    protected function makeEmptyItem(): array
    {
        return [
            'kode_barang' => $this->generateKodeBarang(),
            'nama_barang' => '',
            'jumlah' => '1',
            'kondisi' => KondisiInventaris::BAIK->value,
        ];
    }

    protected function generateKodeBarang(): string
    {
        $existingCodes = collect($this->items)
            ->pluck('kode_barang')
            ->filter()
            ->all();

        do {
            $kode = 'INV-'.date('Ymd').'-'.Str::upper(Str::random(4));
        } while (in_array($kode, $existingCodes, true));

        return $kode;
    }

    protected function sumberDanaDanaDesaId(): ?int
    {
        return SumberDana::query()->where('kode', SumberDana::KODE_DANA_DESA)->value('id');
    }

    public function formatRupiah($angka)
    {
        return 'Rp '.number_format($angka, 0, ',', '.');
    }

    public function getKondisiBadgeVariant($kondisi)
    {
        if ($kondisi instanceof KondisiInventaris) {
            return $kondisi->getColor();
        }

        return KondisiInventaris::tryFrom(strtolower((string) $kondisi))?->getColor() ?? 'secondary';
    }

    public function render()
    {
        $query = Inventaris::query()->with(['pengeluaran.sumberDana', 'sumberDana', 'items']);

        $totalAset = (clone $query)->sum('jumlah');
        $totalNilaiAset = (clone $query)->sum('nilai_aset');
        $asetKondisiBaik = (clone $query)
            ->with('items')
            ->get()
            ->sum(function (Inventaris $inv) {
                if ($inv->items->isNotEmpty()) {
                    return $inv->items->where('kondisi', KondisiInventaris::BAIK)->sum('jumlah');
                }

                return $inv->kondisi === KondisiInventaris::BAIK ? $inv->jumlah : 0;
            });

        $inventarises = $query->when($this->search, function ($q) {
            $q->where(function ($sub) {
                $sub->where('nama_barang', 'like', '%'.$this->search.'%')
                    ->orWhere('kode_barang', 'like', '%'.$this->search.'%')
                    ->orWhere('keterangan', 'like', '%'.$this->search.'%')
                    ->orWhereHas('items', function ($itemQuery) {
                        $itemQuery->where('nama_barang', 'like', '%'.$this->search.'%')
                            ->orWhere('kode_barang', 'like', '%'.$this->search.'%');
                    });
            });
        })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $sumberDanas = SumberDana::query()->where('aktif', true)->orderBy('id')->get();

        $pengeluarans = Pengeluaran::query()
            ->with('sumberDana')
            ->where(function ($q) {
                $q->whereDoesntHave('inventaris');

                if ($this->id_pengeluaran) {
                    $q->orWhere('id', $this->id_pengeluaran);
                }
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('livewire.admin.inventaris-management', [
            'inventarises' => $inventarises,
            'sumberDanas' => $sumberDanas,
            'pengeluarans' => $pengeluarans,
            'totalAset' => $totalAset,
            'totalNilaiAset' => $totalNilaiAset,
            'asetKondisiBaik' => $asetKondisiBaik,
        ]);
    }
}
