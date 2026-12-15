<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MakananMinuman extends Model
{
    protected $table = 'makanan_minuman';
    protected $primaryKey = 'id_makanan';
    public $timestamps = false;

    protected $fillable = ['nama', 'kategori', 'harga', 'stok'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'stok' => 'integer',
        ];
    }
}
