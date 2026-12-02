<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomePracticeLog extends Model
{
    protected $fillable = [
        'home_practice_id',
        'student_id',
        'logged_date',
        'completed',
        'parent_notes',
        'logged_by',
    ];

    protected $casts = [
        'logged_date' => 'date',
        'completed' => 'boolean',
    ];

    public function homePractice(): BelongsTo
    {
        return $this->belongsTo(HomePractice::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
