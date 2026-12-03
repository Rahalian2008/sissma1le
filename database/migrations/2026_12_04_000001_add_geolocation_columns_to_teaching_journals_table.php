<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('teaching_journals')) {
            Schema::table('teaching_journals', function (Blueprint $table) {
                if (! Schema::hasColumn('teaching_journals', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable()->after('verification_notes');
                }
                if (! Schema::hasColumn('teaching_journals', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
                }
                if (! Schema::hasColumn('teaching_journals', 'distance_meters')) {
                    $table->decimal('distance_meters', 8, 2)->nullable()->after('longitude');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('teaching_journals')) {
            Schema::table('teaching_journals', function (Blueprint $table) {
                foreach (['distance_meters', 'longitude', 'latitude'] as $column) {
                    if (Schema::hasColumn('teaching_journals', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
