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
        if (! Schema::hasTable('sipd_bmd_codes')) {
            Schema::create('sipd_bmd_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name')->index();
                $table->string('kib', 16)->index();
                $table->string('unit', 40)->default('Unit');
                $table->string('category', 120)->index();
                $table->text('specification')->nullable();
                $table->string('regulation_ref', 120)->default('Permendagri 108/2016 & Permendagri 47/2021');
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
        Schema::dropIfExists('sipd_bmd_codes');
    }
};
