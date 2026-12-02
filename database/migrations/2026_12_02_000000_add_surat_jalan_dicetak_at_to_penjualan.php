<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penjualan') && ! Schema::hasColumn('penjualan', 'surat_jalan_dicetak_at')) {
            Schema::table('penjualan', function (Blueprint $table): void {
                $table->timestamp('surat_jalan_dicetak_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'surat_jalan_dicetak_at')) {
            Schema::table('penjualan', function (Blueprint $table): void {
                $table->dropColumn('surat_jalan_dicetak_at');
            });
        }
    }
};
