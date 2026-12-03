<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LibraryVisitor extends Model
{
    use HasFactory;

    public const PURPOSE_READING = 'Membaca Buku';

    public const PURPOSE_LOAN = 'Pinjam / Balik Buku';

    public const PURPOSE_ASSIGNMENT = 'Mengerjakan Tugas';

    public const PURPOSE_DISCUSSION = 'Diskusi Kelompok';

    public const PURPOSE_DIGITAL = 'Komputer & E-Book';

    public const PURPOSE_RESEARCH = 'Riset / Penelitian';

    public const PURPOSE_OTHER = 'Lainnya';

    protected $fillable = [
        'visitor_type',
        'channel',
        'member_id',
        'student_id',
        'teacher_id',
        'name',
        'identity_number',
        'class_or_institution',
        'purpose',
        'visited_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LibraryMember::class, 'member_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Definisi kategori resmi keperluan kunjungan perpustakaan untuk filter & grafik.
     *
     * @return array<string, array{label: string, icon: string, color: string, keywords: list<string>}>
     */
    public static function purposeDefinitions(): array
    {
        return [
            self::PURPOSE_READING => [
                'label' => self::PURPOSE_READING,
                'icon' => '📖',
                'color' => '#4f46e5',
                'keywords' => ['membaca', 'majalah', 'koran'],
            ],
            self::PURPOSE_LOAN => [
                'label' => self::PURPOSE_LOAN,
                'icon' => '🔄',
                'color' => '#059669',
                'keywords' => ['pinjam', 'meminjam', 'balik', 'mengembalikan'],
            ],
            self::PURPOSE_ASSIGNMENT => [
                'label' => self::PURPOSE_ASSIGNMENT,
                'icon' => '📝',
                'color' => '#0284c7',
                'keywords' => ['tugas', 'portofolio'],
            ],
            self::PURPOSE_DISCUSSION => [
                'label' => self::PURPOSE_DISCUSSION,
                'icon' => '👥',
                'color' => '#d97706',
                'keywords' => ['diskusi'],
            ],
            self::PURPOSE_DIGITAL => [
                'label' => self::PURPOSE_DIGITAL,
                'icon' => '💻',
                'color' => '#7c3aed',
                'keywords' => ['komputer', 'e-book', 'ebook', 'digital'],
            ],
            self::PURPOSE_RESEARCH => [
                'label' => self::PURPOSE_RESEARCH,
                'icon' => '🔍',
                'color' => '#e11d48',
                'keywords' => ['riset', 'penelitian'],
            ],
        ];
    }

    /**
     * Memetakan nilai mentah kolom purpose ke salah satu kategori resmi untuk diagram/grafik.
     */
    public static function normalizePurpose(?string $rawPurpose): string
    {
        $clean = trim((string) $rawPurpose);
        if ($clean === '') {
            return self::PURPOSE_OTHER;
        }

        $definitions = self::purposeDefinitions();
        if (isset($definitions[$clean])) {
            return $clean;
        }

        $lower = Str::lower($clean);
        // Cek exact digital vs reading prioritas tinggi sebelum fallback umum
        if (str_contains($lower, 'komputer') || str_contains($lower, 'e-book') || str_contains($lower, 'ebook')) {
            return self::PURPOSE_DIGITAL;
        }
        if (str_contains($lower, 'riset') || str_contains($lower, 'penelitian')) {
            return self::PURPOSE_RESEARCH;
        }

        foreach ($definitions as $key => $meta) {
            foreach ($meta['keywords'] as $kw) {
                if (str_contains($lower, $kw)) {
                    return $key;
                }
            }
        }

        return self::PURPOSE_OTHER;
    }

    /**
     * Memfilter query kunjungan berdasarkan keperluan canonical atau nilai spesifik.
     */
    public function scopeForPurpose(Builder $query, string $purpose): Builder
    {
        $clean = trim($purpose);
        if ($clean === '' || $clean === 'all') {
            return $query;
        }

        $definitions = self::purposeDefinitions();
        if (! isset($definitions[$clean])) {
            if ($clean === self::PURPOSE_OTHER) {
                return $query->where(function (Builder $q) use ($definitions) {
                    $q->whereNull('purpose')->orWhere('purpose', '');
                    $q->orWhere(function (Builder $sub) use ($definitions) {
                        foreach ($definitions as $meta) {
                            foreach ($meta['keywords'] as $kw) {
                                $sub->whereRaw('LOWER(purpose) NOT LIKE ?', ['%'.$kw.'%']);
                            }
                        }
                    });
                });
            }

            return $query->where('purpose', $clean);
        }

        $keywords = $definitions[$clean]['keywords'];

        return $query->where(function (Builder $q) use ($clean, $keywords) {
            $q->where('purpose', $clean);
            foreach ($keywords as $kw) {
                $q->orWhereRaw('LOWER(purpose) LIKE ?', ['%'.$kw.'%']);
            }
        });
    }
}
