<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        if (! empty($this->photo_path)) {
            $cleanPath = ltrim((string) $this->photo_path, '/');
            if (str_starts_with($cleanPath, 'http://') || str_starts_with($cleanPath, 'https://')) {
                return $cleanPath;
            }

            if (str_starts_with($cleanPath, 'elections/candidates/')) {
                $basename = basename($cleanPath);
                if (Storage::disk('public')->exists($cleanPath)
                    || file_exists(storage_path('app/public/'.$cleanPath))
                    || file_exists(public_path('storage/'.$cleanPath))) {
                    return route('elections.candidate_photo', $basename);
                }
            }

            if (Storage::disk('public')->exists($cleanPath) || file_exists(public_path('storage/'.$cleanPath))) {
                return asset('storage/'.$cleanPath);
            }

            if (file_exists(public_path($cleanPath))) {
                return asset($cleanPath);
            }
        }

        // Fallback otomatis ke foto siswa bila kandidat ditautkan dari master data siswa & memiliki foto
        $student = $this->primaryStudent;
        if ($student) {
            foreach ([$student->face_photo_path ?? null, $student->photo ?? null] as $studentPath) {
                if (empty($studentPath)) {
                    continue;
                }
                $cleanStudentPath = ltrim((string) $studentPath, '/');
                if (str_starts_with($cleanStudentPath, 'http://') || str_starts_with($cleanStudentPath, 'https://')) {
                    return $cleanStudentPath;
                }
                if (Storage::disk('public')->exists($cleanStudentPath) || file_exists(public_path('storage/'.$cleanStudentPath))) {
                    return asset('storage/'.$cleanStudentPath);
                }
                if (file_exists(public_path($cleanStudentPath))) {
                    return asset($cleanStudentPath);
                }
            }
        }

        return null;
    }

    public function getInitialsAttribute(): string
    {
        $words = collect(explode(' ', trim((string) $this->primary_name)))->filter();

        return $words->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))
            ->implode('') ?: $this->formatted_number;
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
