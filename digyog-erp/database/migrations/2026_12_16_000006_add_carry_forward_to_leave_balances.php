<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('leave_balances') && !Schema::hasColumn('leave_balances', 'carried_forward')) {
            Schema::table('leave_balances', function (Blueprint $table) {
                $table->decimal('carried_forward', 5, 1)->default(0)->after('allocated');
            });
        }

        if (Schema::hasTable('leave_types')) {
            $now = now();
            $pl = DB::table('leave_types')->where('code', 'PL')->first();
            if ($pl) {
                DB::table('leave_types')->where('id', $pl->id)->update([
                    'name' => 'Paid Leave',
                    'is_paid' => true,
                    'carry_forward' => true,
                    'annual_quota' => $pl->annual_quota > 0 ? $pl->annual_quota : 12.0,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('leave_types')->insert([
                    'code' => 'PL',
                    'name' => 'Paid Leave',
                    'annual_quota' => 12.0,
                    'is_paid' => true,
                    'carry_forward' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leave_balances') && Schema::hasColumn('leave_balances', 'carried_forward')) {
            Schema::table('leave_balances', function (Blueprint $table) {
                $table->dropColumn('carried_forward');
            });
        }
    }
};
