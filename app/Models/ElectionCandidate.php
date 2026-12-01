<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ElectionCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'election_id',
        'candidate_number',
        'primary_student_id',
        'primary_name',
        'primary_class',
        'secondary_student_id',
        'secondary_name',
        'secondary_class',
        'photo_path',
        'tagline',
        'vision',
        'mission',
        'programs',
        'video_url',
    ];

    protected function casts(): array
    {
        return [
            'candidate_number' => 'integer',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function primaryStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'primary_student_id');
    }

    public function secondaryStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'secondary_student_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class, 'candidate_id');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo_path)) {
            return null;
        }

        if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
            return $this->photo_path;
        }

        if (Storage::disk('public')->exists($this->photo_path) || file_exists(public_path('storage/'.ltrim($this->photo_path, '/')))) {
            return asset('storage/'.ltrim($this->photo_path, '/'));
        }

        if (file_exists(public_path(ltrim($this->photo_path, '/')))) {
            return asset(ltrim($this->photo_path, '/'));
        }

        return null;
    }

    public function getDisplayNameAttribute(): string
    {
        if (! empty($this->secondary_name)) {
            return $this->primary_name.' & '.$this->secondary_name;
        }

        return $this->primary_name;
    }

    public function getFormattedNumberAttribute(): string
    {
        return str_pad((string) $this->candidate_number, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Memecah misi baris per baris untuk tampilan rapi di surat suara.
     *
     * @return array<int, string>
     */
    public function getMissionLinesAttribute(): array
    {
        if (empty($this->mission)) {
            return [];
        }

        return collect(preg_split('/\r\n|\r|\n/', $this->mission))
            ->map(fn ($line) => trim(preg_replace('/^\s*(?:[-•*]|\d+[.)])\s*/', '', (string) $line)))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Memecah daftar program kerja unggulan.
     *
     * @return array<int, string>
     */
    public function getProgramLinesAttribute(): array
    {
        if (empty($this->programs)) {
            return [];
        }

        return collect(preg_split('/\r\n|\r|\n/', $this->programs))
            ->map(fn ($line) => trim(preg_replace('/^\s*(?:[-•*]|\d+[.)])\s*/', '', (string) $line)))
            ->filter()
            ->values()
            ->all();
    }
}
