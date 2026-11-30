<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penjualan') && ! Schema::hasColumn('penjualan', 'dikirim')) {
            Schema::table('penjualan', function (Blueprint $table): void {
                $table->boolean('dikirim')->default(true);
            });
        }

        if (Schema::hasTable('xendit_payments') && ! Schema::hasColumn('xendit_payments', 'dikirim')) {
            Schema::table('xendit_payments', function (Blueprint $table): void {
                $table->boolean('dikirim')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('penjualan') && Schema::hasColumn('penjualan', 'dikirim')) {
            Schema::table('penjualan', function (Blueprint $table): void {
                $table->dropColumn('dikirim');
            });
        }

        if (Schema::hasTable('xendit_payments') && Schema::hasColumn('xendit_payments', 'dikirim')) {
            Schema::table('xendit_payments', function (Blueprint $table): void {
                $table->dropColumn('dikirim');
            });
        }
    }
};
