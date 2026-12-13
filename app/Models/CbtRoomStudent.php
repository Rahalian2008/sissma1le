<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtRoomStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'cbt_room_id',
        'student_id',
        'seat_number',
        'assigned_by',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(CbtRoom::class, 'cbt_room_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
