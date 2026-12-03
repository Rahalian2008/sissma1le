<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Role::firstOrCreate(
            ['name' => 'pengawas_pembina'],
            [
                'display_name' => 'Pengawas Pembina',
                'description' => 'Pengawas Pembina / Pendamping Satuan Pendidikan eksternal dengan akses monitoring laporan dan perkembangan SMAN 1 Lengkong (Read-Only)',
                'level' => 3,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Role::where('name', 'pengawas_pembina')->delete();
    }
};
