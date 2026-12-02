<div>
    <x-layout.page-header title="Kelola Inventaris" subtitle="Buku Induk Aset dan Barang Inventaris Desa">
        <x-slot:actions>
            <x-ui.button variant="primary" icon="fas fa-plus" wire:click="openCreateModal">
                Tambah Inventaris
            </x-ui.button>
        </x-slot:actions>
    </x-layout.page-header>

    <x-ui.toast />

    {{-- Summary Cards --}}
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <x-layout.modern-card class="border-start border-4 border-primary h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 fw-semibold text-uppercase small">Total Unit Barang/Aset</p>
                        <h3 class="fw-bold text-body mb-0">{{ $totalAset }} <span class="fs-6 text-muted fw-normal">Unit</span></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-boxes text-primary fs-4"></i>
                    </div>
                </div>
            </x-layout.modern-card>
        </div>
        <div class="col-md-4">
            <x-layout.modern-card class="border-start border-4 border-success h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 fw-semibold text-uppercase small">Total Nilai Aset</p>
                        <h3 class="fw-bold text-body mb-0 fs-4">{{ $this->formatRupiah($totalNilaiAset) }}</h3>
                    </div>
                    <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-money-check-alt text-success fs-4"></i>
                    </div>
                </div>
            </x-layout.modern-card>
        </div>
        <div class="col-md-4">
            <x-layout.modern-card class="border-start border-4 border-info h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 fw-semibold text-uppercase small">Aset Kondisi Baik</p>
                        <h3 class="fw-bold text-body mb-0">{{ $asetKondisiBaik }} <span class="fs-6 text-muted fw-normal">Unit</span></h3>
                    </div>
                    <div class="bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fas fa-check-circle text-info fs-4"></i>
                    </div>
                </div>
            </x-layout.modern-card>
        </div>
    </div>

    <x-layout.modern-card>
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0 fw-semibold text-body">Daftar Aset & Barang</h5>
            <div style="max-width: 350px; width: 100%;">
                <x-form.input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari keterangan, kode, atau nama barang..."
                    icon="fas fa-search"
                    class="mb-0"
                />
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Tanggal & Keterangan</th>
                        <th class="text-center">Jumlah</th>
                        <th>Sumber Dana</th>
                        <th>Nilai Aset (Rp)</th>
                        <th>Kondisi</th>
                        <th style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventarises as $inventaris)
                        <tr wire:key="inventaris-{{ $inventaris->id }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-semibold text-body">{{ \Carbon\Carbon::parse($inventaris->tanggal_perolehan)->format('d M Y') }}</span>
                                    <x-ui.badge variant="info">{{ $inventaris->items->count() ?: 1 }} jenis barang</x-ui.badge>
                                </div>
                                @if ($inventaris->keterangan)
                                    <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($inventaris->keterangan, 60) }}</div>
                                @else
                                    <div class="small text-muted mt-1 fst-italic">Tanpa keterangan</div>
                                @endif
                            </td>
                            <td class="text-center fw-semibold">{{ $inventaris->jumlah }}</td>
                            <td>
                                <x-ui.badge variant="primary" icon="fas fa-wallet">
                                    {{ $inventaris->sumberDana?->nama ?? '-' }}
                                </x-ui.badge>
                                @if ($inventaris->pengeluaran)
                                    <div class="small text-muted mt-1"><i class="fas fa-link me-1"></i>Pengeluaran bendahara</div>
                                @endif
                            </td>
                            <td class="text-success fw-bold">{{ $this->formatRupiah($inventaris->nilai_aset) }}</td>
                            <td>
                                @if ($inventaris->items->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($inventaris->items->pluck('kondisi')->unique(fn ($k) => $k->value) as $kondisiUnik)
                                            <x-ui.badge :variant="$this->getKondisiBadgeVariant($kondisiUnik)">
                                                {{ $kondisiUnik->getLabel() }}
                                            </x-ui.badge>
                                        @endforeach
                                    </div>
                                @else
                                    <x-ui.badge :variant="$this->getKondisiBadgeVariant($inventaris->kondisi)">
                                        {{ $inventaris->kondisi->getLabel() }}
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <x-ui.btn-view wire:click="openViewModal({{ $inventaris->id }})" tooltip="Detail" />
                                    <x-ui.btn-edit wire:click="openEditModal({{ $inventaris->id }})" tooltip="Edit" />
                                    <x-ui.btn-delete wire:click="confirmDelete({{ $inventaris->id }})" tooltip="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <x-ui.empty-state
                                    icon="fas fa-boxes"
                                    title="Belum ada data inventaris"
                                    description="Tambahkan data aset atau barang pertama desa ke dalam buku induk."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($inventarises->hasPages())
            <div class="d-flex justify-content-end mt-4">
                {{ $inventarises->links() }}
            </div>
        @endif
    </x-layout.modern-card>

    @if ($showModal)
        <div class="modal-backdrop-custom" wire:click.self="closeModal">
            <div class="modal-content-custom" wire:click.stop style="max-height: 90vh; overflow-y: auto; max-width: 800px;">
                <div class="modal-header-custom">
                    <h5 class="modal-title-custom">
                        {{ $editingInventarisId ? 'Edit Inventaris' : 'Tambah Inventaris Baru' }}
                    </h5>
                    <button type="button" class="modal-close-btn" wire:click="closeModal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form wire:submit="save">
                    <div class="row">
                            <div class="col-md-4 mb-3">
                                <x-form.date-picker
                                    id="tanggal_perolehan"
                                    label="Tanggal Perolehan"
                                    wire:model="tanggal_perolehan"
                                    required="true"
                                    :error="$errors->first('tanggal_perolehan')"
                                />
                            </div>
                            <div class="col-md-4 mb-3">
                                <x-form.select
                                    id="sumber_dana_id"
                                    label="Sumber Dana / Asal Uang"
                                    wire:model="sumber_dana_id"
                                    placeholder="-- Pilih sumber dana --"
                                    :options="$sumberDanas->mapWithKeys(fn ($sumber) => [$sumber->id => $sumber->kode.' - '.$sumber->nama])->all()"
                                    required="true"
                                    :error="$errors->first('sumber_dana_id')"
                                />
                            </div>
                            <div class="col-md-4">
                                <x-form.input
                                    type="number"
                                    id="nilai_aset"
                                    label="Nilai Aset / Total Pembelian (Rp)"
                                    wire:model="nilai_aset"
                                    min="0"
                                    placeholder="0"
                                    required="true"
                                    :error="$errors->first('nilai_aset')"
                                />
                            </div>
                        </div>

                        <div class="mb-3">
                            <x-form.select
                                id="id_pengeluaran"
                                label="Hubungkan ke Pengeluaran Bendahara (Opsional)"
                                wire:model.live="id_pengeluaran"
                                placeholder="-- Tidak dihubungkan --"
                                hint="Kaur Umum dapat menambahkan beberapa barang sekaligus, lalu menghubungkannya dengan pengeluaran yang dicatat bendahara."
                                :error="$errors->first('id_pengeluaran')"
                            >
                                @foreach ($pengeluarans as $pengeluaran)
                                    <option value="{{ $pengeluaran->id }}">
                                        {{ \Carbon\Carbon::parse($pengeluaran->tanggal)->format('d/m/Y') }} -
                                        {{ $pengeluaran->sumberDana?->nama ?? 'Tanpa sumber' }} -
                                        {{ $this->formatRupiah($pengeluaran->jumlah) }} -
                                        {{ \Illuminate\Support\Str::limit($pengeluaran->keterangan ?: 'Pengeluaran', 40) }}
                                    </option>
                                @endforeach
                            </x-form.select>
                        </div>

                        <div class="border rounded p-3 mb-3 bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <strong>Daftar Barang</strong>
                                    <x-ui.badge variant="secondary">{{ count($items) }} barang</x-ui.badge>
                                </div>
                                <x-ui.button type="button" variant="outline" size="sm" icon="fas fa-plus" wire:click="addItem">
                                    Tambah Barang
                                </x-ui.button>
                            </div>
                            @error('items') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

                            @foreach ($items as $index => $item)
                                <div class="border rounded p-3 mb-2 bg-white" wire:key="inventaris-item-{{ $index }}">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-semibold small text-muted">Barang #{{ $index + 1 }}</span>
                                        @if (count($items) > 1)
                                            <x-ui.btn-delete :iconOnly="true" tooltip="Hapus barang" wire:click="removeItem({{ $index }})" />
                                        @endif
                                    </div>

                                    <div class="row">
                                        <div class="col-md-5">
                                            <x-form.input
                                                id="item_kode_barang_{{ $index }}"
                                                label="Kode Barang"
                                                wire:model="items.{{ $index }}.kode_barang"
                                                placeholder="Contoh: INV-001"
                                                required="true"
                                                :error="$errors->first('items.' . $index . '.kode_barang')"
                                                class="mb-2"
                                            />
                                        </div>
                                        <div class="col-md-7">
                                            <x-form.input
                                                id="item_nama_barang_{{ $index }}"
                                                label="Nama Barang"
                                                wire:model="items.{{ $index }}.nama_barang"
                                                placeholder="Contoh: Kipas angin, Laptop, Kursi"
                                                required="true"
                                                :error="$errors->first('items.' . $index . '.nama_barang')"
                                                class="mb-2"
                                            />
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <x-form.input
                                                type="number"
                                                id="item_jumlah_{{ $index }}"
                                                label="Jumlah"
                                                wire:model="items.{{ $index }}.jumlah"
                                                min="1"
                                                placeholder="1"
                                                required="true"
                                                :error="$errors->first('items.' . $index . '.jumlah')"
                                                class="mb-2"
                                            />
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <x-form.select
                                                id="item_kondisi_{{ $index }}"
                                                label="Kondisi"
                                                wire:model="items.{{ $index }}.kondisi"
                                                :placeholder="null"
                                                :options="collect(\App\Enums\KondisiInventaris::cases())->mapWithKeys(fn ($k) => [$k->value => $k->getLabel()])->all()"
                                                required="true"
                                                :error="$errors->first('items.' . $index . '.kondisi')"
                                            />
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <div class="d-flex flex-wrap gap-3 small pt-2 border-top mt-2">
                                <span class="text-muted">Total jenis: <strong class="text-body">{{ count($items) }}</strong></span>
                                <span class="text-muted">Total unit: <strong class="text-body">{{ collect($items)->sum(fn ($i) => (int) ($i['jumlah'] ?: 0)) }}</strong></span>
                                <span class="text-muted">Nilai aset: <strong class="text-success">{{ $this->formatRupiah($nilai_aset ?: 0) }}</strong></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <x-form.textarea
                                id="keterangan"
                                label="Keterangan"
                                rows="2"
                                wire:model="keterangan"
                                placeholder="Contoh: Pembelian perlengkapan untuk balai desa"
                                :error="$errors->first('keterangan')"
                            />
                        </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <x-ui.button type="button" variant="secondary" wire:click="closeModal">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary">
                            {{ $editingInventarisId ? 'Update Aset' : 'Simpan Aset' }}
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showViewModal && $viewingInventaris)
        <div class="modal-backdrop-custom" wire:click.self="closeViewModal">
            <div class="modal-content-custom" wire:click.stop style="max-width: 720px; max-height: 90vh; overflow-y: auto;">
                <div class="modal-header-custom">
                    <h5 class="modal-title-custom">Detail Inventaris</h5>
                    <button type="button" class="modal-close-btn" wire:click="closeViewModal">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-3">
                    <table class="table table-borderless table-sm mb-3">
                        <tr>
                            <td class="text-muted" style="width: 170px;">Tanggal Perolehan</td>
                            <td>: {{ \Carbon\Carbon::parse($viewingInventaris->tanggal_perolehan)->format('d F Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Total Jumlah</td>
                            <td>: <span class="fw-bold">{{ $viewingInventaris->jumlah }} unit</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Sumber Dana</td>
                            <td>: <x-ui.badge variant="primary" icon="fas fa-wallet">{{ $viewingInventaris->sumberDana?->nama ?? '-' }}</x-ui.badge></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nilai Aset</td>
                            <td>: <span class="fw-bold text-success">{{ $this->formatRupiah($viewingInventaris->nilai_aset) }}</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pengeluaran Bendahara</td>
                            <td>:
                                @if ($viewingInventaris->pengeluaran)
                                    <span class="fw-semibold">{{ \Carbon\Carbon::parse($viewingInventaris->pengeluaran->tanggal)->format('d F Y') }} - {{ $this->formatRupiah($viewingInventaris->pengeluaran->jumlah) }}</span>
                                    <div class="small text-muted">{{ $viewingInventaris->pengeluaran->keterangan ?: '-' }}</div>
                                @else
                                    <span class="text-muted">Belum dihubungkan</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Keterangan Tambahan</td>
                            <td>: {{ $viewingInventaris->keterangan ?: '-' }}</td>
                        </tr>
                    </table>

                    <div class="border rounded p-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>Daftar Barang</strong>
                            @php
                                $detailItems = $viewingInventaris->items->isNotEmpty()
                                    ? $viewingInventaris->items
                                    : collect([$viewingInventaris]);
                            @endphp
                            <x-ui.badge variant="secondary">{{ $detailItems->count() }} barang</x-ui.badge>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered bg-white mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No</th>
                                        <th>Kode Barang</th>
                                        <th>Nama Barang</th>
                                        <th class="text-center">Jumlah</th>
                                        <th>Kondisi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($detailItems as $idx => $detailItem)
                                        <tr>
                                            <td class="text-center">{{ $idx + 1 }}</td>
                                            <td class="font-monospace text-primary">{{ $detailItem->kode_barang }}</td>
                                            <td class="fw-semibold">{{ $detailItem->nama_barang }}</td>
                                            <td class="text-center">{{ $detailItem->jumlah }} unit</td>
                                            <td>
                                                <x-ui.badge :variant="$this->getKondisiBadgeVariant($detailItem->kondisi)">
                                                    {{ $detailItem->kondisi->getLabel() }}
                                                </x-ui.badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-2">
                    <x-ui.button type="button" variant="secondary" wire:click="closeViewModal">Tutup</x-ui.button>
                </div>
            </div>
        </div>
    @endif

    <x-ui.confirm-modal
        :show="$showDeleteModal"
        title="Konfirmasi Hapus"
        message="Apakah Anda yakin ingin menghapus data inventaris ini dari buku induk?"
        on-confirm="deleteInventaris"
        on-cancel="cancelDelete"
        variant="danger"
        icon="fas fa-exclamation-triangle"
    >
        <x-slot:confirmButton>
            <i class="fas fa-trash-alt me-2"></i>Ya, Hapus
        </x-slot:confirmButton>
    </x-ui.confirm-modal>
</div>
