<?php

use App\Enums\KondisiInventaris;
use App\Livewire\Admin\InventarisManagement;
use App\Models\Inventaris;
use App\Models\InventarisItem;
use App\Models\SumberDana;
use Livewire\Livewire;

beforeEach(function () {
    $this->sumberDana = SumberDana::firstOrCreate(
        ['kode' => SumberDana::KODE_DANA_DESA],
        ['nama' => 'Dana Desa', 'aktif' => true],
    );
});

it('dapat menambahkan beberapa barang sekaligus sebagai satu transaksi inventaris', function () {
    Livewire::test(InventarisManagement::class)
        ->call('openCreateModal')
        ->assertCount('items', 1)
        ->call('addItem')
        ->assertCount('items', 2)
        ->set('tanggal_perolehan', '2026-12-02')
        ->set('sumber_dana_id', $this->sumberDana->id)
        ->set('nilai_aset', '3500000')
        ->set('keterangan', 'Pengadaan perlengkapan kantor desa')
        ->set('items.0.kode_barang', 'INV-BATCH-001')
        ->set('items.0.nama_barang', 'Meja Kerja')
        ->set('items.0.jumlah', '2')
        ->set('items.0.kondisi', KondisiInventaris::BAIK->value)
        ->set('items.1.kode_barang', 'INV-BATCH-002')
        ->set('items.1.nama_barang', 'Kursi Rapat')
        ->set('items.1.jumlah', '5')
        ->set('items.1.kondisi', KondisiInventaris::RUSAK_RINGAN->value)
        ->call('save')
        ->assertHasNoErrors();

    expect(Inventaris::count())->toBe(1);

    $inventaris = Inventaris::with('items')->firstOrFail();

    expect($inventaris->jumlah)->toBe(7);
    expect((float) $inventaris->nilai_aset)->toBe(3500000.0);
    expect($inventaris->sumber_dana_id)->toBe($this->sumberDana->id);
    expect($inventaris->keterangan)->toBe('Pengadaan perlengkapan kantor desa');
    expect($inventaris->items)->toHaveCount(2);

    expect($inventaris->items[0]->kode_barang)->toBe('INV-BATCH-001');
    expect($inventaris->items[0]->nama_barang)->toBe('Meja Kerja');
    expect($inventaris->items[0]->jumlah)->toBe(2);
    expect($inventaris->items[0]->kondisi)->toBe(KondisiInventaris::BAIK);

    expect($inventaris->items[1]->kode_barang)->toBe('INV-BATCH-002');
    expect($inventaris->items[1]->nama_barang)->toBe('Kursi Rapat');
    expect($inventaris->items[1]->jumlah)->toBe(5);
    expect($inventaris->items[1]->kondisi)->toBe(KondisiInventaris::RUSAK_RINGAN);
});

it('dapat menghapus baris barang dan menjaga minimal satu barang tetap ada', function () {
    Livewire::test(InventarisManagement::class)
        ->call('openCreateModal')
        ->call('addItem')
        ->assertCount('items', 2)
        ->call('removeItem', 0)
        ->assertCount('items', 1)
        ->call('removeItem', 0)
        ->assertCount('items', 1);
});

it('menolak kode barang duplikat antar barang dalam satu transaksi inventaris', function () {
    Livewire::test(InventarisManagement::class)
        ->call('openCreateModal')
        ->call('addItem')
        ->set('tanggal_perolehan', '2026-12-02')
        ->set('sumber_dana_id', $this->sumberDana->id)
        ->set('nilai_aset', '7000000')
        ->set('items.0.kode_barang', 'INV-DUP-001')
        ->set('items.0.nama_barang', 'Laptop')
        ->set('items.0.jumlah', '1')
        ->set('items.0.kondisi', KondisiInventaris::BAIK->value)
        ->set('items.1.kode_barang', 'INV-DUP-001')
        ->set('items.1.nama_barang', 'Printer')
        ->set('items.1.jumlah', '1')
        ->set('items.1.kondisi', KondisiInventaris::BAIK->value)
        ->call('save')
        ->assertHasErrors(['items.0.kode_barang', 'items.1.kode_barang']);
});

it('dapat mengedit transaksi inventaris dan menambah barang baru di dalamnya', function () {
    $inventaris = Inventaris::create([
        'kode_barang' => 'INV-EDIT-001',
        'nama_barang' => 'Kipas Angin Lama',
        'jumlah' => 1,
        'tanggal_perolehan' => '2026-12-01',
        'nilai_aset' => 300000,
        'kondisi' => KondisiInventaris::BAIK->value,
        'sumber_dana_id' => $this->sumberDana->id,
    ]);

    InventarisItem::create([
        'inventaris_id' => $inventaris->id,
        'kode_barang' => 'INV-EDIT-001',
        'nama_barang' => 'Kipas Angin Lama',
        'jumlah' => 1,
        'kondisi' => KondisiInventaris::BAIK->value,
    ]);

    Livewire::test(InventarisManagement::class)
        ->call('openEditModal', $inventaris->id)
        ->assertCount('items', 1)
        ->set('items.0.nama_barang', 'Kipas Angin Baru')
        ->set('items.0.jumlah', '3')
        ->call('addItem')
        ->set('items.1.kode_barang', 'INV-EDIT-002')
        ->set('items.1.nama_barang', 'Dispenser')
        ->set('items.1.jumlah', '1')
        ->set('items.1.kondisi', KondisiInventaris::BAIK->value)
        ->set('nilai_aset', '750000')
        ->call('save')
        ->assertHasNoErrors();

    $inventaris->refresh();
    $inventaris->load('items');

    expect($inventaris->jumlah)->toBe(4);
    expect((float) $inventaris->nilai_aset)->toBe(750000.0);
    expect($inventaris->items)->toHaveCount(2);
    expect($inventaris->items[0]->nama_barang)->toBe('Kipas Angin Baru');
    expect($inventaris->items[1]->nama_barang)->toBe('Dispenser');
});

it('menampilkan semua barang dalam satu transaksi pada modal detail', function () {
    $inventaris = Inventaris::create([
        'kode_barang' => 'INV-VIEW-001',
        'nama_barang' => 'Meja, Kursi',
        'jumlah' => 3,
        'tanggal_perolehan' => '2026-12-02',
        'nilai_aset' => 1200000,
        'kondisi' => KondisiInventaris::BAIK->value,
        'sumber_dana_id' => $this->sumberDana->id,
    ]);

    $inventaris->items()->createMany([
        [
            'kode_barang' => 'INV-VIEW-001',
            'nama_barang' => 'Meja',
            'jumlah' => 1,
            'kondisi' => KondisiInventaris::BAIK->value,
        ],
        [
            'kode_barang' => 'INV-VIEW-002',
            'nama_barang' => 'Kursi',
            'jumlah' => 2,
            'kondisi' => KondisiInventaris::BAIK->value,
        ],
    ]);

    Livewire::test(InventarisManagement::class)
        ->call('openViewModal', $inventaris->id)
        ->assertSet('showViewModal', true)
        ->assertSee('INV-VIEW-001')
        ->assertSee('INV-VIEW-002')
        ->assertSee('Meja')
        ->assertSee('Kursi');
});
