<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const HEADER_FILTER_INDEX = 'jurnal_umum_tanggal_jurnal_status_jurnal_index';

    private const JOURNAL_NUMBER_INDEX = 'jurnal_umum_nomor_jurnal_unique';

    private const SOURCE_EVENT_INDEX = 'jurnal_umum_source_event_key_unique';

    private const DETAIL_ORDER_INDEX = 'detail_jurnal_id_jurnal_urutan_unique';

    public function up(): void
    {
        if (! Schema::hasTable('jurnal_umum') || ! Schema::hasTable('coa')) {
            throw new RuntimeException('Migration jurnal membutuhkan tabel jurnal_umum dan coa.');
        }

        foreach (['id_jurnal', 'kode_akun', 'debit', 'kredit', 'tanggal_jurnal'] as $column) {
            if (! Schema::hasColumn('jurnal_umum', $column)) {
                throw new RuntimeException("Kolom jurnal_umum.{$column} tidak ditemukan.");
            }
        }

        $this->ensureHeaderColumns();
        $this->ensureIndex('jurnal_umum', self::HEADER_FILTER_INDEX, ['tanggal_jurnal', 'status_jurnal']);
        $this->ensureDetailTable();
        $this->normalizeDetailAccountColumn();
        $this->assertJournalIdCompatibility();
        $this->ensureIndex('detail_jurnal', self::DETAIL_ORDER_INDEX, ['id_jurnal', 'urutan'], true);
        $this->ensureForeignKey('detail_jurnal', 'id_jurnal', 'jurnal_umum', 'id_jurnal');
        $this->assertDetailAccountsExist();
        $this->ensureForeignKey('detail_jurnal', 'kode_akun', 'coa', 'kode_akun');

        $this->backfillLegacyJournals();
        $this->assertJournalNumbersAreUsable();
        $this->makeJournalNumberRequired();
        $this->ensureIndex('jurnal_umum', self::JOURNAL_NUMBER_INDEX, ['nomor_jurnal'], true);
        $this->ensureIndex('jurnal_umum', self::SOURCE_EVENT_INDEX, ['source_event_key'], true);
    }

    public function down(): void
    {
        if (
            (Schema::hasTable('detail_jurnal') && DB::table('detail_jurnal')->exists())
            || (Schema::hasTable('jurnal_umum') && DB::table('jurnal_umum')->exists())
        ) {
            throw new RuntimeException(
                'Jurnal atau detail jurnal berisi data; rollback dihentikan agar data keuangan tidak terhapus.'
            );
        }

        if (Schema::hasTable('detail_jurnal')) {
            Schema::drop('detail_jurnal');
        }

        if (! Schema::hasTable('jurnal_umum')) {
            return;
        }

        Schema::table('jurnal_umum', function (Blueprint $table): void {
            foreach ([
                self::JOURNAL_NUMBER_INDEX,
                self::SOURCE_EVENT_INDEX,
            ] as $index) {
                if ($this->hasNamedIndex('jurnal_umum', $index)) {
                    $table->dropUnique($index);
                }
            }

            if ($this->hasNamedIndex('jurnal_umum', self::HEADER_FILTER_INDEX)) {
                $table->dropIndex(self::HEADER_FILTER_INDEX);
            }

            $columns = array_values(array_filter([
                'nomor_jurnal',
                'keterangan',
                'sumber_transaksi',
                'total_debit',
                'total_kredit',
                'status_jurnal',
                'source_event_key',
            ], fn (string $column): bool => Schema::hasColumn('jurnal_umum', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function ensureHeaderColumns(): void
    {
        $missingColumns = array_filter([
            'nomor_jurnal',
            'keterangan',
            'sumber_transaksi',
            'total_debit',
            'total_kredit',
            'status_jurnal',
            'source_event_key',
        ], fn (string $column): bool => ! Schema::hasColumn('jurnal_umum', $column));

        if ($missingColumns === []) {
            return;
        }

        Schema::table('jurnal_umum', function (Blueprint $table) use ($missingColumns): void {
            if (in_array('nomor_jurnal', $missingColumns, true)) {
                $table->string('nomor_jurnal', 30)->nullable();
            }
            if (in_array('keterangan', $missingColumns, true)) {
                $table->text('keterangan')->nullable();
            }
            if (in_array('sumber_transaksi', $missingColumns, true)) {
                $table->string('sumber_transaksi', 20)->default('legacy');
            }
            if (in_array('total_debit', $missingColumns, true)) {
                $table->decimal('total_debit', 15, 2)->default(0);
            }
            if (in_array('total_kredit', $missingColumns, true)) {
                $table->decimal('total_kredit', 15, 2)->default(0);
            }
            if (in_array('status_jurnal', $missingColumns, true)) {
                $table->string('status_jurnal', 20)->default('DRAFT');
            }
            if (in_array('source_event_key', $missingColumns, true)) {
                $table->string('source_event_key', 128)->nullable();
            }
        });
    }

    private function ensureDetailTable(): void
    {
        if (! Schema::hasTable('detail_jurnal')) {
            $accountColumn = $this->mysqlColumn('coa', 'kode_akun');
            $this->assertSupportedJournalIdType();

            if (
                DB::getDriverName() === 'mysql'
                && (
                    $accountColumn === null
                    || $accountColumn->DATA_TYPE !== 'varchar'
                    || $accountColumn->CHARACTER_MAXIMUM_LENGTH === null
                    || $accountColumn->CHARACTER_SET_NAME === null
                    || $accountColumn->COLLATION_NAME === null
                )
            ) {
                throw new RuntimeException('Tidak dapat membaca definisi varchar coa.kode_akun untuk detail jurnal.');
            }

            Schema::create('detail_jurnal', function (Blueprint $table) use ($accountColumn): void {
                $table->increments('id_detail_jurnal');
                $table->integer('id_jurnal');

                $account = $table->string(
                    'kode_akun',
                    DB::getDriverName() === 'mysql' ? (int) $accountColumn->CHARACTER_MAXIMUM_LENGTH : 10
                );
                if (DB::getDriverName() === 'mysql') {
                    $account->charset($accountColumn->CHARACTER_SET_NAME)
                        ->collation($accountColumn->COLLATION_NAME);
                }

                $table->unsignedSmallInteger('urutan');
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('kredit', 15, 2)->default(0);
                $table->text('keterangan')->nullable();
                $table->unique(['id_jurnal', 'urutan'], self::DETAIL_ORDER_INDEX);
            });
        }

        foreach ([
            'id_detail_jurnal',
            'id_jurnal',
            'kode_akun',
            'urutan',
            'debit',
            'kredit',
            'keterangan',
        ] as $column) {
            if (! Schema::hasColumn('detail_jurnal', $column)) {
                throw new RuntimeException(
                    "Tabel detail_jurnal sudah ada tetapi kolom {$column} tidak ditemukan; tidak ada kolom yang dihapus."
                );
            }
        }
    }

    private function normalizeDetailAccountColumn(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $coaColumn = $this->mysqlColumn('coa', 'kode_akun');
        $detailColumn = $this->mysqlColumn('detail_jurnal', 'kode_akun');

        if (
            $coaColumn === null
            || $detailColumn === null
            || $coaColumn->DATA_TYPE !== 'varchar'
            || $coaColumn->CHARACTER_SET_NAME === null
            || $coaColumn->COLLATION_NAME === null
        ) {
            throw new RuntimeException('Tidak dapat membaca definisi varchar coa.kode_akun untuk foreign key.');
        }

        $length = (int) $coaColumn->CHARACTER_MAXIMUM_LENGTH;
        $needsChange = $detailColumn->DATA_TYPE !== $coaColumn->DATA_TYPE
            || (int) $detailColumn->CHARACTER_MAXIMUM_LENGTH !== $length
            || $detailColumn->CHARACTER_SET_NAME !== $coaColumn->CHARACTER_SET_NAME
            || $detailColumn->COLLATION_NAME !== $coaColumn->COLLATION_NAME;

        if (! $needsChange) {
            return;
        }

        if ($this->foreignKeyOnColumn('detail_jurnal', 'kode_akun') !== null) {
            throw new RuntimeException(
                'detail_jurnal.kode_akun sudah memiliki foreign key; definisinya tidak cocok dengan coa.kode_akun.'
            );
        }

        if (DB::table('detail_jurnal')->whereNull('kode_akun')->exists()) {
            throw new RuntimeException('detail_jurnal.kode_akun berisi NULL; kolom tidak diubah agar data tetap aman.');
        }

        if (DB::table('detail_jurnal')
            ->whereRaw('CHAR_LENGTH(`kode_akun`) > ?', [$length])
            ->exists()) {
            throw new RuntimeException(
                'Ada kode akun detail yang melebihi panjang coa.kode_akun; kolom tidak diubah agar data tidak terpotong.'
            );
        }

        Schema::table('detail_jurnal', function (Blueprint $table) use ($length, $coaColumn): void {
            $table->string('kode_akun', $length)
                ->charset($coaColumn->CHARACTER_SET_NAME)
                ->collation($coaColumn->COLLATION_NAME)
                ->change();
        });
    }

    private function assertSupportedJournalIdType(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $journalId = $this->mysqlColumn('jurnal_umum', 'id_jurnal');
        if (
            $journalId === null
            || $journalId->DATA_TYPE !== 'int'
            || str_contains(strtolower($journalId->COLUMN_TYPE), 'unsigned')
        ) {
            throw new RuntimeException(
                'jurnal_umum.id_jurnal harus bertipe INT signed agar detail_jurnal dapat memakai tipe yang sama.'
            );
        }
    }

    private function assertJournalIdCompatibility(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->assertSupportedJournalIdType();
        $journalId = $this->mysqlColumn('jurnal_umum', 'id_jurnal');
        $detailJournalId = $this->mysqlColumn('detail_jurnal', 'id_jurnal');

        if (
            $detailJournalId === null
            || $journalId->DATA_TYPE !== $detailJournalId->DATA_TYPE
            || str_contains(strtolower($journalId->COLUMN_TYPE), 'unsigned')
                !== str_contains(strtolower($detailJournalId->COLUMN_TYPE), 'unsigned')
        ) {
            throw new RuntimeException(
                'Tipe detail_jurnal.id_jurnal tidak kompatibel dengan jurnal_umum.id_jurnal; tidak ada data yang diubah.'
            );
        }
    }

    private function ensureForeignKey(
        string $tableName,
        string $column,
        string $referencedTable,
        string $referencedColumn
    ): void {
        $existing = $this->foreignKeyOnColumn($tableName, $column);
        if ($existing !== null) {
            if (
                $existing['foreign_table'] === $referencedTable
                && $existing['columns'] === [$column]
                && $existing['foreign_columns'] === [$referencedColumn]
            ) {
                return;
            }

            throw new RuntimeException(
                "Foreign key {$tableName}.{$column} sudah ada dengan relasi yang berbeda; migration dihentikan."
            );
        }

        Schema::table($tableName, function (Blueprint $table) use (
            $column,
            $referencedTable,
            $referencedColumn
        ): void {
            $table->foreign($column)
                ->references($referencedColumn)
                ->on($referencedTable)
                ->restrictOnDelete();
        });
    }

    private function foreignKeyOnColumn(string $tableName, string $column): ?array
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if (in_array($column, $foreignKey['columns'], true)) {
                return $foreignKey;
            }
        }

        return null;
    }

    private function ensureIndex(string $tableName, string $name, array $columns, bool $unique = false): void
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['columns'] === $columns && (bool) $index['unique'] === $unique) {
                return;
            }
        }

        Schema::table($tableName, function (Blueprint $table) use ($name, $columns, $unique): void {
            if ($unique) {
                $table->unique($columns, $name);
            } else {
                $table->index($columns, $name);
            }
        });
    }

    private function hasNamedIndex(string $tableName, string $name): bool
    {
        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['name'] === $name) {
                return true;
            }
        }

        return false;
    }

    private function assertDetailAccountsExist(): void
    {
        $orphanExists = DB::table('detail_jurnal as detail')
            ->leftJoin('coa', 'detail.kode_akun', '=', 'coa.kode_akun')
            ->whereNull('coa.kode_akun')
            ->exists();

        if ($orphanExists) {
            throw new RuntimeException(
                'Ada detail jurnal dengan kode akun yang tidak ditemukan di coa; foreign key tidak ditambahkan.'
            );
        }
    }

    private function backfillLegacyJournals(): void
    {
        DB::table('jurnal_umum')
            ->orderBy('id_jurnal')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $hasDetails = DB::table('detail_jurnal')
                        ->where('id_jurnal', $row->id_jurnal)
                        ->exists();
                    $updates = [];

                    if ($row->nomor_jurnal === null || $row->nomor_jurnal === '') {
                        $updates['nomor_jurnal'] = $this->availableLegacyNumber($row->id_jurnal);
                    }
                    if ($row->keterangan === null) {
                        $updates['keterangan'] = 'Data jurnal lama; tinjau sebelum diposting.';
                    }
                    if ($row->sumber_transaksi === null) {
                        $updates['sumber_transaksi'] = 'legacy';
                    }
                    if ($row->status_jurnal === null) {
                        $updates['status_jurnal'] = 'DRAFT';
                    }

                    if (! $hasDetails) {
                        $updates['total_debit'] = $row->debit;
                        $updates['total_kredit'] = $row->kredit;
                    }

                    if ($updates !== []) {
                        DB::table('jurnal_umum')
                            ->where('id_jurnal', $row->id_jurnal)
                            ->update($updates);
                    }

                    if (! $hasDetails) {
                        DB::table('detail_jurnal')->insert([
                            'id_jurnal' => $row->id_jurnal,
                            'kode_akun' => $row->kode_akun,
                            'urutan' => 1,
                            'debit' => $row->debit,
                            'kredit' => $row->kredit,
                            'keterangan' => $row->nama_akun,
                        ]);
                    }
                }
            }, 'id_jurnal');
    }

    private function availableLegacyNumber(int $journalId): string
    {
        $base = 'LEG-'.$journalId;
        $number = $base;
        $suffix = 1;

        while (DB::table('jurnal_umum')
            ->where('nomor_jurnal', $number)
            ->where('id_jurnal', '<>', $journalId)
            ->exists()) {
            $number = $base.'-'.$suffix++;
        }

        return $number;
    }

    private function assertJournalNumbersAreUsable(): void
    {
        if (DB::table('jurnal_umum')->whereNull('nomor_jurnal')->orWhere('nomor_jurnal', '')->exists()) {
            throw new RuntimeException('Masih ada jurnal tanpa nomor jurnal setelah proses backfill.');
        }

        foreach (['nomor_jurnal', 'source_event_key'] as $column) {
            $duplicate = DB::table('jurnal_umum')
                ->select($column)
                ->whereNotNull($column)
                ->groupBy($column)
                ->havingRaw('COUNT(*) > 1')
                ->first();

            if ($duplicate !== null) {
                throw new RuntimeException("Nilai duplikat pada jurnal_umum.{$column}; unique index tidak ditambahkan.");
            }
        }
    }

    private function makeJournalNumberRequired(): void
    {
        foreach (Schema::getColumns('jurnal_umum') as $column) {
            if ($column['name'] === 'nomor_jurnal' && $column['nullable']) {
                Schema::table('jurnal_umum', function (Blueprint $table): void {
                    $table->string('nomor_jurnal', 30)->nullable(false)->change();
                });

                return;
            }
        }
    }

    private function mysqlColumn(string $tableName, string $columnName): ?object
    {
        if (DB::getDriverName() !== 'mysql') {
            return null;
        }

        return DB::selectOne(
            'SELECT DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH, CHARACTER_SET_NAME, COLLATION_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tableName, $columnName]
        );
    }
};
