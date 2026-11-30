<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('persediaan')) {
            throw new RuntimeException(
                'Migration kalkulator material membutuhkan tabel persediaan, tetapi tabel tersebut tidak ditemukan.'
            );
        }

        $inventoryKey = $this->inventoryKeyDefinition();

        $hasIsiPerSatuanJual = Schema::hasColumn('persediaan', 'isi_per_satuan_jual');
        $hasUkuranMinimalJual = Schema::hasColumn('persediaan', 'ukuran_minimal_jual');

        if (! $hasIsiPerSatuanJual || ! $hasUkuranMinimalJual) {
            Schema::table('persediaan', function (Blueprint $table) use (
                $hasIsiPerSatuanJual,
                $hasUkuranMinimalJual
            ): void {
                if (! $hasIsiPerSatuanJual) {
                    $table->decimal('isi_per_satuan_jual', 15, 6)->default(1);
                }

                if (! $hasUkuranMinimalJual) {
                    $table->decimal('ukuran_minimal_jual', 15, 6)->nullable();
                }
            });
        }

        if (! Schema::hasTable('jenis_pekerjaan')) {
            Schema::create('jenis_pekerjaan', function (Blueprint $table): void {
                $table->id();
                $table->string('nama');
                $table->string('satuan_volume', 10);
                $table->boolean('butuh_tebal')->default(false);
                $table->boolean('butuh_lapis')->default(false);
                $table->text('deskripsi')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('koefisien_material')) {
            Schema::create('koefisien_material', function (Blueprint $table) use ($inventoryKey): void {
                $table->id();
                $table->unsignedBigInteger('jenis_pekerjaan_id');
                $table->string('nama_material');
                $this->inventoryIdColumn($table, $inventoryKey);
                $table->decimal('koefisien', 15, 6)->nullable();
                $table->string('satuan_koefisien', 20);
                $table->decimal('persen_susut', 7, 3)->default(0);
                $table->boolean('per_lapis')->default(false);
                $table->string('sumber')->default('SNI/AHSP, perlu diverifikasi');
                $table->timestamps();
            });
        } else {
            $this->syncInventoryIdCollation('koefisien_material', 'barang_id', $inventoryKey);
        }

        if (! Schema::hasTable('penawaran')) {
            Schema::create('penawaran', function (Blueprint $table): void {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama_pelanggan', 100);
                $table->string('no_telepon', 20)->nullable();
                $table->string('alamat_pengiriman', 255)->nullable();
                $table->string('status', 30)->default('draft');
                $table->decimal('total', 15, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->json('pekerjaan')->nullable();
                $table->string('user_id', 20)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('penawaran_item')) {
            Schema::create('penawaran_item', function (Blueprint $table) use ($inventoryKey): void {
                $table->id();
                $table->unsignedBigInteger('penawaran_id');
                $table->unsignedBigInteger('jenis_pekerjaan_id')->nullable();
                $this->inventoryIdColumn($table, $inventoryKey);
                $table->string('nama_material');
                $table->decimal('volume_input', 15, 6);
                $table->decimal('tebal_cm', 10, 3)->nullable();
                $table->unsignedSmallInteger('jumlah_lapis')->nullable();
                $table->decimal('jumlah_hitung', 15, 6)->nullable();
                $table->string('satuan_hitung', 20)->nullable();
                $table->decimal('jumlah_dibulatkan', 15, 3)->default(0);
                $table->string('satuan_jual', 20);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->timestamps();
            });
        } else {
            $this->syncInventoryIdCollation('penawaran_item', 'barang_id', $inventoryKey);
        }

        $this->ensureForeignKey('koefisien_material', 'jenis_pekerjaan_id', 'jenis_pekerjaan', 'id', 'cascade');
        $this->ensureForeignKey('koefisien_material', 'barang_id', 'persediaan', 'id_persediaan', 'null');
        $this->ensureForeignKey('penawaran_item', 'penawaran_id', 'penawaran', 'id', 'cascade');
        $this->ensureForeignKey('penawaran_item', 'jenis_pekerjaan_id', 'jenis_pekerjaan', 'id', 'null');
        $this->ensureForeignKey('penawaran_item', 'barang_id', 'persediaan', 'id_persediaan', 'null');
    }

    public function down(): void
    {
        // Migration ini dapat berjalan pada tabel yang sudah ada sebelumnya.
        // Karena itu, menghapus tabel/kolom saat rollback berisiko menghapus
        // data yang bukan dibuat oleh migration ini.
        throw new RuntimeException(
            'Migration kalkulator material tidak dapat di-rollback otomatis dengan aman. '
            . 'Lakukan backup dan rollback manual setelah memeriksa kepemilikan tabel.'
        );
    }

    private function inventoryKeyDefinition(): array
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return [];
        }

        $definition = DB::selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['persediaan', 'id_persediaan']
        );

        if (! $definition?->charset || ! $definition?->collation) {
            throw new RuntimeException('Kolom persediaan.id_persediaan tidak ditemukan atau tidak mendukung foreign key.');
        }

        return [
            'charset' => $definition->charset,
            'collation' => $definition->collation,
        ];
    }

    private function inventoryIdColumn(Blueprint $table, array $definition): void
    {
        $column = $table->string('barang_id', 10)->nullable();

        if ($definition !== []) {
            $column->charset($definition['charset'])->collation($definition['collation']);
        }
    }

    private function syncInventoryIdCollation(string $tableName, string $columnName, array $definition): void
    {
        if ($definition === [] || ! Schema::hasColumn($tableName, $columnName)) {
            return;
        }

        $existing = DB::selectOne(
            'SELECT COLLATION_NAME AS collation
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tableName, $columnName]
        );

        if ($existing?->collation === $definition['collation']) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($definition, $columnName): void {
            $table->string($columnName, 10)
                ->nullable()
                ->charset($definition['charset'])
                ->collation($definition['collation'])
                ->change();
        });
    }

    private function ensureForeignKey(
        string $tableName,
        string $columnName,
        string $referencedTable,
        string $referencedColumn,
        string $onDelete
    ): void {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if ($foreignKey['columns'] !== [$columnName]) {
                continue;
            }

            if ($foreignKey['foreign_table'] === $referencedTable
                && $foreignKey['foreign_columns'] === [$referencedColumn]) {
                return;
            }

            throw new RuntimeException("Foreign key {$tableName}.{$columnName} sudah mengarah ke tabel yang berbeda.");
        }

        Schema::table($tableName, function (Blueprint $table) use ($columnName, $referencedTable, $referencedColumn, $onDelete): void {
            $foreign = $table->foreign($columnName)->references($referencedColumn)->on($referencedTable);
            $onDelete === 'cascade' ? $foreign->cascadeOnDelete() : $foreign->nullOnDelete();
        });
    }
};
