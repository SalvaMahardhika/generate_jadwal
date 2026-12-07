<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_code',
        'room_name',
        'room_type',
        'capacity',
        'location',
        'allow_multiclass',
        'status',
    ];

    protected $casts = [
        'allow_multiclass' => 'boolean',
        'capacity' => 'integer',
    ];

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function publishedSchedules(): HasMany
    {
        return $this->hasMany(PublishedSchedule::class);
    }
}
