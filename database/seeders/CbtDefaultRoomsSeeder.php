<?php

namespace Database\Seeders;

use App\Models\CbtExam;
use App\Models\CbtRoom;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CbtDefaultRoomsSeeder extends Seeder
{
    /**
     * Hapus master ruang lama (jika ada) dan buat 22 ruang ujian CBT standar
     * dengan kapasitas 36 kursi per ruang, serta lokasi & pengawas dikosongkan.
     */
    public function run(): void
    {
        if (! Schema::hasTable('cbt_rooms')) {
            return;
        }

        DB::transaction(function (): void {
            if (Schema::hasTable('cbt_room_students')) {
                DB::table('cbt_room_students')->delete();
            }

            CbtRoom::query()->delete();

            $roomNames = [];
            for ($i = 1; $i <= 22; $i++) {
                $pad = sprintf('%02d', $i);
                $name = "Ruang {$pad}";
                $roomNames[] = $name;

                CbtRoom::create([
                    'name' => $name,
                    'code' => "R{$pad}",
                    'location' => null,
                    'capacity' => 36,
                    'proctor_name' => null,
                    'notes' => null,
                    'sort_order' => $i,
                    'is_active' => true,
                ]);
            }

            if (Schema::hasTable('cbt_exams') && Schema::hasColumn('cbt_exams', 'available_rooms')) {
                CbtExam::query()
                    ->whereIn('status', ['published', 'ongoing'])
                    ->each(function (CbtExam $exam) use ($roomNames): void {
                        $exam->update(['available_rooms' => $roomNames]);
                    });
            }
        });
    }
}
