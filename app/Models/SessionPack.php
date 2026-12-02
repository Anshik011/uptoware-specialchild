<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SessionPack extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'student_id',
        'name',
        'total_sessions',
        'remaining_sessions',
        'amount',
        'status',
        'purchased_at',
        'expires_at',
        'notes',
    ];

    protected $casts = [
        'purchased_at' => 'date',
        'expires_at' => 'date',
        'amount' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isLowBalance(): bool
    {
        return $this->status === 'active' && $this->remaining_sessions <= 3;
    }

    public function deductSession(): bool
    {
        if ($this->remaining_sessions <= 0) {
            return false;
        }

        $this->remaining_sessions -= 1;
        if ($this->remaining_sessions === 0) {
            $this->status = 'exhausted';
        }
        $this->save();

        return true;
    }
}
