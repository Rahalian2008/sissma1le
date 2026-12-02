<?php

use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentMasterService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('school_classes') || ! Schema::hasTable('students')) {
            return;
        }

        try {
            $classesEmpty = SchoolClass::count() === 0;
            $studentsEmpty = Student::count() === 0;

            if ($classesEmpty && $studentsEmpty) {
                $result = StudentMasterService::bootstrapClassesAndStudentsIfEmpty();
                Log::info('Migration: Bootstrapped 22 official classes and Dapodik students because tables were empty', $result);
            } elseif ($classesEmpty) {
                $result = StudentMasterService::ensureAcademicYearAndOfficialClasses();
                StudentMasterService::syncDapodikStudents(createMissing: false);
                Log::info('Migration: Bootstrapped 22 official classes because school_classes table was empty', [
                    'created_classes' => $result['created_classes'],
                ]);
            } elseif ($studentsEmpty) {
                $result = StudentMasterService::bootstrapClassesAndStudentsIfEmpty();
                Log::info('Migration: Bootstrapped Dapodik students because students table was empty', $result);
            }
        } catch (Throwable $e) {
            Log::error('Migration failed bootstrapping classes and students: '.$e->getMessage());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
