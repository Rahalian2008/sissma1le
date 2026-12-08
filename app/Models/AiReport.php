<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiReport extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'supporting_data' => 'array',
            'latency_ms' => 'integer',
            'health_score' => 'integer',
        ];
    }

    /**
     * Label human-readable modul analisis eksekutif.
     */
    public function getModuleLabelAttribute(): string
    {
        return match ($this->module) {
            'executive_headmaster' => 'Eksekutif Kepala Sekolah & TU Terpadu',
            'kesiswaan' => 'Kesiswaan, Disiplin & Kehadiran',
            'kepegawaian' => 'Kepegawaian, PTK, KP/KGB & Cuti',
            'keuangan' => 'Keuangan BOSP, BKU & Pajak',
            'persuratan' => 'Persuratan, Disposisi & SPPD',
            'sarpras' => 'Sarpras, KIB-KIR & Pemeliharaan',
            'gudang' => 'Gudang, Persediaan BHP & Peminjaman',
            'arsip' => 'Kearsipan Digital & Retensi',
            'tamu' => 'Buku Tamu, Gerbang & Pengaduan',
            'akademik_layanan' => 'Akademik, Supervisi 6 Bidang & Religi',
            default => ucwords(str_replace('_', ' ', (string) $this->module)),
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
