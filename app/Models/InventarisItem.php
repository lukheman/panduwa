<?php

namespace App\Models;

use App\Enums\KondisiInventaris;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarisItem extends Model
{
    use HasFactory;

    protected $table = 'inventaris_items';

    protected $fillable = [
        'inventaris_id',
        'kode_barang',
        'nama_barang',
        'jumlah',
        'kondisi',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'kondisi' => KondisiInventaris::class,
    ];

    public function inventaris(): BelongsTo
    {
        return $this->belongsTo(Inventaris::class, 'inventaris_id');
    }
}
