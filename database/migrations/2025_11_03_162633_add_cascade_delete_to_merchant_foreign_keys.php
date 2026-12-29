<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * INFORMATION_SCHEMA / ALTER TABLE ... DROP FOREIGN KEY are MySQL-only.
     * Use the Schema builder so this also runs on SQLite (drop by column there,
     * by constraint name on MySQL; Laravel rebuilds the table on SQLite).
     */
    private function replaceForeignKey(string $table, string $column, string $referencedTable, string $constraintName, bool $cascade): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        // Loop: a previous SQLite table rebuild can leave duplicate FKs on
        // the same column, and one dropForeign() only removes one of them.
        for ($i = 0; $i < 5; $i++) {
            $existing = collect(Schema::getForeignKeys($table))
                ->first(fn ($fk) => in_array($column, $fk['columns'] ?? [], true) && ($fk['referenced_table'] ?? $fk['foreign_table'] ?? null) === $referencedTable);

            if (! $existing) {
                break;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($column, $existing, $isSqlite) {
                $isSqlite
                    ? $blueprint->dropForeign([$column])
                    : $blueprint->dropForeign($existing['name']);
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $constraintName, $cascade) {
            $foreign = $blueprint->foreign($column, $constraintName)->references('id')->on($referencedTable);
            if ($cascade) {
                $foreign->cascadeOnDelete();
            }
        });
    }

    public function up(): void
    {
        $merchantTables = [
            'user_merchant_wallets',
            'user_merchant_products',
            'user_merchant_orders',
            'user_merchant_account_statements',
            'user_merchant_payment_transactions',
            'user_merchant_account_entries',
        ];

        foreach ($merchantTables as $table) {
            $this->replaceForeignKey($table, 'user_merchant_id', 'user_merchants', "{$table}_user_merchant_id_foreign", true);
        }

        $this->replaceForeignKey('user_merchant_payment_transactions', 'user_merchant_wallet_id', 'user_merchant_wallets', 'umpt_umw_id_foreign', true);
    }

    public function down(): void
    {
        $merchantTables = [
            'user_merchant_wallets',
            'user_merchant_products',
            'user_merchant_orders',
            'user_merchant_account_statements',
            'user_merchant_payment_transactions',
            'user_merchant_account_entries',
        ];

        foreach ($merchantTables as $table) {
            $this->replaceForeignKey($table, 'user_merchant_id', 'user_merchants', "{$table}_user_merchant_id_foreign", false);
        }

        $this->replaceForeignKey('user_merchant_payment_transactions', 'user_merchant_wallet_id', 'user_merchant_wallets', 'umpt_umw_id_foreign', false);
    }
};
