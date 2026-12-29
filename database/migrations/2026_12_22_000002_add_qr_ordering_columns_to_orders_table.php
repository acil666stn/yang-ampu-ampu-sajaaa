<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'table_id')) {
                $table->unsignedBigInteger('table_id')->nullable()->after('cashier_id');
                $table->index('table_id');
            }
            if (! Schema::hasColumn('orders', 'table_number')) {
                $table->string('table_number', 50)->nullable()->after('table_id');
            }
            if (! Schema::hasColumn('orders', 'status_token')) {
                $table->string('status_token', 64)->nullable()->unique()->after('table_number');
            }
            if (! Schema::hasColumn('orders', 'idempotency_key')) {
                $table->string('idempotency_key', 100)->nullable()->unique()->after('status_token');
            }
        });

        if (Schema::hasColumn('orders', 'table_id') && DB::getDriverName() === 'mysql') {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreign('table_id')->references('id')->on('qr_tables')->nullOnDelete();
            });
        }

        $this->expandOrderTypeEnum();
        $this->relaxSqliteOrderTypeCheck();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('orders', 'table_id')) {
            $foreignKey = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                 AND COLUMN_NAME = 'table_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
            );

            if ($foreignKey) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropForeign($foreignKey->CONSTRAINT_NAME));
            }
        }

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'table_id')) {
                $table->dropColumn([
                    'table_id',
                    'table_number',
                    'status_token',
                    'idempotency_key',
                ]);
            }
        });
    }

    private function expandOrderTypeEnum(): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasColumn('orders', 'order_type')) {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM orders LIKE 'order_type'");
        $type = (string) ($column->Type ?? '');

        if (! preg_match("/^enum\((.*)\)$/i", $type, $matches)) {
            return;
        }

        preg_match_all("/'([^']*)'/", $matches[1], $values);
        $allowed = array_values(array_unique(array_merge(
            $values[1] ?? [],
            ['online', 'pos', 'qr_table', 'dine_in', 'take_away']
        )));

        $quoted = implode(', ', array_map(fn (string $value) => "'".$value."'", $allowed));
        $nullable = str_contains(strtolower($type), 'null') ? ' NULL' : ' NOT NULL';
        $default = ($column->Default ?? null) !== null
            ? " DEFAULT '".str_replace("'", "''", (string) $column->Default)."'"
            : '';

        DB::statement("ALTER TABLE orders MODIFY order_type ENUM({$quoted}){$nullable}{$default}");
    }

    private function relaxSqliteOrderTypeCheck(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $record = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'");
        $create = (string) ($record->sql ?? '');
        $checkPattern = '/\s*CHECK\s*\(\s*"order_type"\s+in\s*\([^)]*\)\s*\)/i';

        if ($create === '' || ! preg_match($checkPattern, $create)) {
            return;
        }

        $columns = Schema::getColumnListing('orders');
        $quotedColumns = implode(', ', array_map(fn (string $column) => '"'.str_replace('"', '""', $column).'"', $columns));
        $newCreate = preg_replace('/^CREATE TABLE\s+"?orders"?\s*\(/i', 'CREATE TABLE "orders_new" (', $create);
        $newCreate = preg_replace($checkPattern, '', $newCreate);
        $indexes = DB::select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = 'orders' AND sql IS NOT NULL");
        $triggers = DB::select("SELECT sql FROM sqlite_master WHERE type = 'trigger' AND tbl_name = 'orders' AND sql IS NOT NULL");

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::transaction(function () use ($newCreate, $quotedColumns, $indexes, $triggers) {
                DB::statement($newCreate);
                DB::statement("INSERT INTO orders_new ({$quotedColumns}) SELECT {$quotedColumns} FROM orders");
                DB::statement('DROP TABLE orders');
                DB::statement('ALTER TABLE orders_new RENAME TO orders');

                foreach ($indexes as $index) {
                    DB::statement($index->sql);
                }
                foreach ($triggers as $trigger) {
                    DB::statement($trigger->sql);
                }
            });
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};
