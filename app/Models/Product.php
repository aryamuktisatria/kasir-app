<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_produk',
        'harga_beli',
        'harga_jual',
        'deskripsi',
        'stok',
        'kategori',
        'foto_produk',
        'kode_produk',
    ];
}