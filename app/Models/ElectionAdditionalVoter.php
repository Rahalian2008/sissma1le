<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ElectionAdditionalVoter extends Model
{
    use HasFactory;

    public const CATEGORY_SISWA = 'siswa';

    public const CATEGORY_GURU = 'guru';

    public const CATEGORY_TU = 'tu';

    public const CATEGORY_PIHAK_LUAR = 'pihak_luar';

    protected $fillable = [
        'election_id',
        'voter_category',
        'full_name',
        'identity_number',
        'unit_or_origin',
        'gender',
        'phone',
        'reason',
        'notes',
        'voter_code',
        'registered_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Daftar kategori pemilih tambahan yang diizinkan sesuai tata tertib.
     *
     * @return list<string>
     */
    public static function validCategories(): array
    {
        return [
            self::CATEGORY_SISWA,
            self::CATEGORY_GURU,
            self::CATEGORY_TU,
            self::CATEGORY_PIHAK_LUAR,
        ];
    }

    /**
     * Pilihan label kategori untuk dropdown formulir DPTb.
     *
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_SISWA => 'Siswa Tambahan (Mutasi / Belum Masuk DPT)',
            self::CATEGORY_GURU => 'Guru Tambahan (GTT / Guru Tamu / Belum Sinkron)',
            self::CATEGORY_TU => 'Kepala Sekolah / Staf TU Tambahan',
            self::CATEGORY_PIHAK_LUAR => 'Pihak Luar / Tamu Khusus (Komite / Pengawas / Undangan)',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function participation(): HasOne
    {
        return $this->hasOne(ElectionParticipation::class, 'additional_voter_id');
    }

    public function getNameAttribute(): string
    {
        return $this->full_name;
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->voter_category) {
            self::CATEGORY_SISWA => 'Siswa (DPTb)',
            self::CATEGORY_GURU => 'Guru (DPTb)',
            self::CATEGORY_TU => 'Kepsek / TU (DPTb)',
            self::CATEGORY_PIHAK_LUAR => 'Pihak Luar (DPTb)',
            default => 'Pemilih Tambahan',
        };
    }

    /**
     * Kelompok anonim untuk surat suara (`election_votes.voter_group`).
     */
    public function resolveVoteGroup(): string
    {
        return match ($this->voter_category) {
            self::CATEGORY_SISWA => 'siswa',
            self::CATEGORY_GURU => 'guru',
            self::CATEGORY_TU => 'tu',
            default => 'pihak_luar',
        };
    }
}
