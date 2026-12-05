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
        if (! Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('provider', 50)->default('gemini');
                $table->text('api_key')->nullable();
                $table->string('api_endpoint')->nullable();
                $table->string('model', 100)->default('gemini-3.5-flash-lite');
                $table->decimal('temperature', 4, 2)->default(0.70);
                $table->integer('max_tokens')->default(2048);
                $table->text('system_prompt')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_reports')) {
            Schema::create('ai_reports', function (Blueprint $table): void {
                $table->id();
                $table->string('module', 100)->index();
                $table->string('period', 150)->nullable();
                $table->longText('executive_summary')->nullable();
                $table->longText('key_findings')->nullable();
                $table->longText('conclusions')->nullable();
                $table->longText('issues_identified')->nullable();
                $table->longText('recommendations')->nullable();
                $table->longText('action_plan')->nullable();
                $table->json('supporting_data')->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_reports');
        Schema::dropIfExists('ai_settings');
    }
};
