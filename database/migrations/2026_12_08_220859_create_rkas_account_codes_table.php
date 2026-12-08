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
        if (! Schema::hasTable('rkas_account_codes')) {
            Schema::create('rkas_account_codes', function (Blueprint $table) {
                $table->id();
                $table->string('catalog_key', 64)->unique();
                $table->string('code', 50)->index();
                $table->string('account_name');
                $table->string('expenditure_type', 50)->index();
                $table->string('snp_category', 60)->index();
                $table->string('program_name', 160)->index();
                $table->string('activity_code', 30)->nullable()->index();
                $table->string('activity_name');
                $table->string('bosp_component', 160)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_bos_eligible')->default(true)->index();
                $table->boolean('is_custom')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rkas_account_codes');
    }
};
