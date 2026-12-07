<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutineActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year_id',
        'activity_name',
        'days',
        'start_period',
        'end_period',
        'room_id',
        'target_type',
        'grade_id',
        'class_ids',
        'is_locked',
    ];

    protected $casts = [
        'days' => 'array',
        'class_ids' => 'array',
        'is_locked' => 'boolean',
        'start_period' => 'integer',
        'end_period' => 'integer',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }
}
