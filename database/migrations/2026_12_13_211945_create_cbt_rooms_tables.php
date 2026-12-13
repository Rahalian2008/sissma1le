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
        if (! Schema::hasTable('cbt_rooms')) {
            Schema::create('cbt_rooms', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->string('code', 30)->nullable()->unique();
                $table->string('location', 120)->nullable();
                $table->integer('capacity')->default(36);
                $table->string('proctor_name', 120)->nullable();
                $table->text('notes')->nullable();
                $table->integer('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cbt_room_students')) {
            Schema::create('cbt_room_students', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('cbt_room_id')->index();
                $table->unsignedBigInteger('student_id')->unique();
                $table->string('seat_number', 20)->nullable();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbt_room_students');
        Schema::dropIfExists('cbt_rooms');
    }
};
