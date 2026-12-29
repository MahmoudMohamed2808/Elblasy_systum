<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // UPDATE ... INNER JOIN is MySQL-only and fails on SQLite, so select
        // the joined values first and update row by row.
        if (Schema::hasTable('merchant_customer_financial_transfers') && Schema::hasTable('merchant_customer_statement_shares')
            && Schema::hasColumn('merchant_customer_statement_shares', 'team_id')) {
            $rows = DB::table('merchant_customer_financial_transfers as t')
                ->join('merchant_customer_statement_shares as s', 't.statement_share_id', '=', 's.id')
                ->whereColumn('t.team_id', '!=', 's.team_id')
                ->select(['t.id', 's.team_id as share_team_id'])
                ->get();

            foreach ($rows as $row) {
                DB::table('merchant_customer_financial_transfers')
                    ->where('id', $row->id)
                    ->update(['team_id' => $row->share_team_id]);
            }
        }

        if (Schema::hasTable('merchant_customer_financial_transfers') && Schema::hasTable('merchant_customers')
            && Schema::hasColumn('merchant_customers', 'team_id')) {
            $rows = DB::table('merchant_customer_financial_transfers as t')
                ->join('merchant_customers as c', 't.merchant_customer_id', '=', 'c.id')
                ->whereNull('t.statement_share_id')
                ->whereColumn('t.team_id', '!=', 'c.team_id')
                ->select(['t.id', 'c.team_id as customer_team_id'])
                ->get();

            foreach ($rows as $row) {
                DB::table('merchant_customer_financial_transfers')
                    ->where('id', $row->id)
                    ->update(['team_id' => $row->customer_team_id]);
            }
        }
    }

    public function down(): void
    {
        // Irreversible data correction
    }
};
