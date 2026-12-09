<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KurnasSubjectGroup extends Model
{
    use HasFactory;

    protected $table = 'kurnas_subject_groups';

    protected $fillable = [
        'subject_id',
        'group_type',
        'display_name',
        'short_name',
        'order_number',
        'is_combined',
        'combine_parent_code',
        'is_transcript',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'is_combined' => 'boolean',
            'is_transcript' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Mengembalikan nama mapel resmi hasil mapping rapor/transkrip atau nama bawaan master data.
     */
    public function resolvedName(): string
    {
        return trim((string) $this->display_name) !== ''
            ? (string) $this->display_name
            : ($this->subject->name ?? '-');
    }
}
