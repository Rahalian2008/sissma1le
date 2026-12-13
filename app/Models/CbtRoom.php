<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbtRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'location',
        'capacity',
        'proctor_name',
        'notes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function roomStudents(): HasMany
    {
        return $this->hasMany(CbtRoomStudent::class, 'cbt_room_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'cbt_room_students', 'cbt_room_id', 'student_id')
            ->withPivot(['seat_number', 'assigned_by'])
            ->withTimestamps();
    }
}
