<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coa')) {
            throw new RuntimeException('Migration COA membutuhkan tabel coa yang sudah ada.');
        }

        if (! Schema::hasColumn('coa', 'posisi_normal')) {
            $allowedTypes = ['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'Beban'];
            if (DB::table('coa')->whereNotIn('jenis_akun', $allowedTypes)->exists()) {
                throw new RuntimeException(
                    'Jenis akun COA yang ada belum dapat dipetakan ke posisi normal secara aman.'
                );
            }

            Schema::table('coa', function (Blueprint $table): void {
                $table->string('posisi_normal', 6)->default('DEBIT');
            });

            DB::table('coa')
                ->whereIn('jenis_akun', ['Liabilitas', 'Ekuitas', 'Pendapatan'])
                ->update(['posisi_normal' => 'KREDIT']);
        }

        if (! Schema::hasColumn('coa', 'is_active')) {
            Schema::table('coa', function (Blueprint $table): void {
                $table->boolean('is_active')->default(true);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('coa')) {
            return;
        }

        $columns = array_values(array_filter(
            ['is_active', 'posisi_normal'],
            fn (string $column): bool => Schema::hasColumn('coa', $column)
        ));

        if ($columns !== []) {
            Schema::table('coa', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
