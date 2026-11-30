<?php

use App\Models\Employee;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ExtracurricularSyncService;
use App\Services\StaffMasterService;
use App\Services\TeacherMasterService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            // 1. Bersihkan Satpam Dummy bawaan seeder lama (Asep Saepudin, Ahmad Suhendar, Bambang Sudibyo)
            $dummyNames = ['Asep Saepudin', 'Ahmad Suhendar', 'Bambang Sudibyo'];
            Teacher::whereIn('name', $dummyNames)->delete();
            Employee::whereIn('name', $dummyNames)->delete();
            User::whereIn('name', $dummyNames)->delete();

            // 2. Sinkronkan 28 Guru Resmi beserta tautan foto fisiknya
            TeacherMasterService::seedOrSyncTeachers();

            // 3. Sinkronkan 9 Staf TU & 3 Satpam Resmi beserta tautan foto fisiknya
            StaffMasterService::seedOrRestoreStaff();

            // 4. Pastikan data 40 PTK terpasang di SchoolSetting website_staff_json
            StaffMasterService::syncAuthoritativeWebsiteStaffJson();

            // 5. Sinkronkan data pembina dan anggota ekstrakurikuler
            ExtracurricularSyncService::syncAll();
        } catch (Throwable $e) {
            // Non-critical fallback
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
