<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Election extends Model
{
    use HasFactory;

    public const CATEGORY_OSIS = 'osis';

    public const CATEGORY_MPK = 'mpk';

    public const CATEGORY_EXTRACURRICULAR = 'ekstrakurikuler';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_CLOSED = 'closed';

    public const SCOPE_ALL_SCHOOL = 'all_school';

    public const SCOPE_ALL_STUDENTS = 'all_students';

    public const SCOPE_EXTRACURRICULAR_MEMBERS = 'extracurricular_members';

    public const SCOPE_GRADE_X = 'grade_x';

    public const SCOPE_GRADE_XI = 'grade_xi';

    public const SCOPE_GRADE_XII = 'grade_xii';

    /**
     * Daftar kode cakupan pemilih tetap (DPT) yang valid.
     *
     * @return list<string>
     */
    public static function validVoterScopes(): array
    {
        return [
            self::SCOPE_ALL_SCHOOL,
            self::SCOPE_ALL_STUDENTS,
            self::SCOPE_EXTRACURRICULAR_MEMBERS,
            self::SCOPE_GRADE_X,
            self::SCOPE_GRADE_XI,
            self::SCOPE_GRADE_XII,
        ];
    }

    /**
     * Apakah pemilihan ini mengikutsertakan GTK (Kepala Sekolah, Guru & Staf TU).
     */
    public function includesPtk(): bool
    {
        return (bool) $this->include_ptk || $this->voter_scope === self::SCOPE_ALL_SCHOOL;
    }

    protected $fillable = [
        'title',
        'slug',
        'category',
        'extracurricular_id',
        'academic_year_id',
        'period_label',
        'description',
        'status',
        'voter_scope',
        'include_ptk',
        'allow_public_quick_count',
        'enable_booth_mode',
        'starts_at',
        'ends_at',
        'created_by',
        'winner_candidate_id',
    ];

    protected function casts(): array
    {
        return [
            'include_ptk' => 'boolean',
            'allow_public_quick_count' => 'boolean',
            'enable_booth_mode' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Election $election) {
            if (empty($election->slug)) {
                $base = Str::slug($election->title) ?: 'pemilihan';
                $candidate = $base;
                $counter = 2;
                while (static::where('slug', $candidate)->exists()) {
                    $candidate = $base.'-'.$counter;
                    $counter++;
                }
                $election->slug = $candidate;
            }
        });
    }

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ElectionCandidate::class)->orderBy('candidate_number');
    }

    public function participations(): HasMany
    {
        return $this->hasMany(ElectionParticipation::class);
    }

    public function additionalVoters(): HasMany
    {
        return $this->hasMany(ElectionAdditionalVoter::class);
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class);
    }

    public function winnerCandidate(): BelongsTo
    {
        return $this->belongsTo(ElectionCandidate::class, 'winner_candidate_id');
    }

    /**
     * Memeriksa apakah pemungutan suara sedang terbuka saat ini (mempertimbangkan status & rentang waktu WIB).
     */
    public function isVotingOpen(?Carbon $now = null): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Label status waktu real-time untuk UI.
     */
    public function getEffectiveState(?Carbon $now = null): string
    {
        if ($this->status === self::STATUS_DRAFT) {
            return 'draft';
        }
        if ($this->status === self::STATUS_PAUSED) {
            return 'paused';
        }
        if ($this->status === self::STATUS_CLOSED) {
            return 'closed';
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return 'scheduled';
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return 'ended';
        }

        return 'live';
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_OSIS => 'OSIS',
            self::CATEGORY_MPK => 'MPK',
            self::CATEGORY_EXTRACURRICULAR => 'Ketua Ekstrakurikuler',
            default => strtoupper((string) $this->category),
        };
    }

    public function getScopeLabelAttribute(): string
    {
        if ($this->voter_scope === self::SCOPE_ALL_SCHOOL) {
            return 'Seluruh Warga SMAN 1 Lengkong (Siswa, Kepsek, Guru & TU)';
        }

        $base = match ($this->voter_scope) {
            self::SCOPE_ALL_STUDENTS => 'Seluruh Siswa Aktif',
            self::SCOPE_EXTRACURRICULAR_MEMBERS => 'Anggota Ekstrakurikuler Terdaftar',
            self::SCOPE_GRADE_X => 'Khusus Kelas X',
            self::SCOPE_GRADE_XI => 'Khusus Kelas XI',
            self::SCOPE_GRADE_XII => 'Khusus Kelas XII',
            default => 'Pemilih Terdaftar',
        };

        return $this->include_ptk ? $base.' + Kepsek, Guru & TU' : $base;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->getEffectiveState()) {
            'live' => 'Pemungutan Suara Berlangsung',
            'scheduled' => 'Terjadwal (Belum Dibuka)',
            'ended' => 'Waktu Pemungutan Berakhir',
            'paused' => 'Ditunda Sementara',
            'closed' => 'Selesai & Ditutup Resmi',
            default => 'Draf Persiapan',
        };
    }
}
