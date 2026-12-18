<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'geo_location_required')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('geo_location_required')->default(false)->after('is_active');
                $table->string('geo_location_name', 120)->nullable()->after('geo_location_required');
                $table->decimal('geo_latitude', 10, 7)->nullable()->after('geo_location_name');
                $table->decimal('geo_longitude', 10, 7)->nullable()->after('geo_latitude');
                $table->unsignedInteger('geo_radius_meters')->default(200)->after('geo_longitude');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'geo_location_required')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn([
                    'geo_location_required',
                    'geo_location_name',
                    'geo_latitude',
                    'geo_longitude',
                    'geo_radius_meters',
                ]);
            });
        }
    }
};
