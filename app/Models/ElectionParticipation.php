<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionParticipation extends Model
{
    use HasFactory;

    protected $fillable = [
        'election_id',
        'voter_type',
        'student_id',
        'teacher_id',
        'user_id',
        'additional_voter_id',
        'cast_method',
        'receipt_code',
        'ip_address',
        'voted_at',
    ];

    protected function casts(): array
    {
        return [
            'voted_at' => 'datetime',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function additionalVoter(): BelongsTo
    {
        return $this->belongsTo(ElectionAdditionalVoter::class, 'additional_voter_id');
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->cast_method) {
            'booth_rfid' => 'Bilik Suara (RFID)',
            'booth_nisn' => 'Bilik Suara (NISN/NIS)',
            'booth_nip' => 'Bilik Suara (NIP GTK)',
            'booth_dptb' => 'Bilik Suara (DPTb Tambahan)',
            default => 'Online Mandiri (Akun)',
        };
    }
}
