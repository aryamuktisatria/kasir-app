<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('stok_minimum')->default(5)->after('stok');
            $table->boolean('is_active')->default(true)->after('foto_produk');
            $table->string('barcode')->nullable()->unique()->after('kode_produk');
            
            // Add indexes for better performance
            $table->index(['is_active', 'stok']);
            $table->index(['kategori', 'is_active']);
            $table->index('barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'stok']);
            $table->dropIndex(['kategori', 'is_active']);
            $table->dropIndex(['barcode']);
            
            $table->dropColumn(['stok_minimum', 'is_active', 'barcode']);
        });
    }
};