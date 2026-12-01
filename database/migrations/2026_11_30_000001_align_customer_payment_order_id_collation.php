<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $salesColumn = $this->column('penjualan');
        $paymentColumn = $this->column('customer_payments');

        if ($paymentColumn->COLLATION_NAME === $salesColumn->COLLATION_NAME) {
            return;
        }

        $this->alterPaymentColumn(
            $paymentColumn,
            $salesColumn->CHARACTER_SET_NAME,
            $salesColumn->COLLATION_NAME
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $databaseDefaults = DB::selectOne(
            'SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = DATABASE()'
        );
        if (! $databaseDefaults) {
            throw new RuntimeException('Unable to read the database default collation.');
        }

        $paymentColumn = $this->column('customer_payments');
        $this->alterPaymentColumn(
            $paymentColumn,
            $databaseDefaults->DEFAULT_CHARACTER_SET_NAME,
            $databaseDefaults->DEFAULT_COLLATION_NAME
        );
    }

    private function column(string $table): object
    {
        $column = DB::selectOne(
            'SELECT COLUMN_TYPE, IS_NULLABLE, CHARACTER_SET_NAME, COLLATION_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'id_penjualan']
        );

        if (! $column) {
            throw new RuntimeException("Column {$table}.id_penjualan was not found.");
        }

        return $column;
    }

    private function alterPaymentColumn(object $paymentColumn, string $charset, string $collation): void
    {
        if (
            ! preg_match('/^[a-zA-Z0-9_(), ]+$/', $paymentColumn->COLUMN_TYPE)
            || ! preg_match('/^[a-zA-Z0-9_]+$/', $charset)
            || ! preg_match('/^[a-zA-Z0-9_]+$/', $collation)
        ) {
            throw new RuntimeException('The order ID column metadata contains an invalid SQL identifier.');
        }

        $nullable = $paymentColumn->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL';

        DB::statement(
            "ALTER TABLE `customer_payments` MODIFY `id_penjualan` {$paymentColumn->COLUMN_TYPE} CHARACTER SET {$charset} COLLATE {$collation} {$nullable}"
        );
    }
};
