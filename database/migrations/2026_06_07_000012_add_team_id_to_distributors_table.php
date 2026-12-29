<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distributors', function (Blueprint $table) {
            if (! Schema::hasColumn('distributors', 'team_id')) {
                $table->foreignId('team_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            }
        });

        // UPDATE ... JOIN ... SET other_table.col is MySQL-only and fails on
        // SQLite, so select the joined values first and update row by row.
        if (Schema::hasColumn('suppliers', 'team_id')) {
            $rows = DB::table('distributors')
                ->join('suppliers', 'distributors.supplier_id', '=', 'suppliers.id')
                ->whereNull('distributors.team_id')
                ->select(['distributors.id', 'suppliers.team_id as supplier_team_id'])
                ->get();

            foreach ($rows as $row) {
                DB::table('distributors')
                    ->where('id', $row->id)
                    ->update(['team_id' => $row->supplier_team_id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('distributors', function (Blueprint $table) {
            if (Schema::hasColumn('distributors', 'team_id')) {
                $table->dropConstrainedForeignId('team_id');
            }
        });
    }
};