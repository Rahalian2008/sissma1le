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
        if (! Schema::hasTable('ai_reports')) {
            return;
        }

        Schema::table('ai_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('ai_reports', 'engine_used')) {
                $table->string('engine_used', 120)->nullable()->after('supporting_data');
            }
            if (! Schema::hasColumn('ai_reports', 'latency_ms')) {
                $table->unsignedInteger('latency_ms')->nullable()->after('engine_used');
            }
            if (! Schema::hasColumn('ai_reports', 'health_score')) {
                $table->unsignedTinyInteger('health_score')->nullable()->after('latency_ms');
            }
            if (! Schema::hasColumn('ai_reports', 'focus_prompt')) {
                $table->text('focus_prompt')->nullable()->after('health_score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('ai_reports')) {
            return;
        }

        Schema::table('ai_reports', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('ai_reports', 'engine_used') ? 'engine_used' : null,
                Schema::hasColumn('ai_reports', 'latency_ms') ? 'latency_ms' : null,
                Schema::hasColumn('ai_reports', 'health_score') ? 'health_score' : null,
                Schema::hasColumn('ai_reports', 'focus_prompt') ? 'focus_prompt' : null,
            ]));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
