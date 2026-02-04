<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeEntry extends Model
{
    protected $fillable = [
        'user_id',
        'jira_issue_key',
        'jira_issue_summary',
        'time_spent_seconds',
        'date',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Format time_spent_seconds as human-readable (e.g. "1h 30m").
     */
    public function getFormattedDurationAttribute(): string
    {
        $total = (int) $this->time_spent_seconds;
        $hours = (int) floor($total / 3600);
        $minutes = (int) floor(($total % 3600) / 60);
        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0 || empty($parts)) {
            $parts[] = $minutes . 'm';
        }
        return implode(' ', $parts);
    }
}
