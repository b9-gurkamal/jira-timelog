<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JiraTicketCache extends Model
{
    protected $table = 'jira_ticket_cache';

    protected $fillable = [
        'user_id',
        'jira_issue_key',
        'summary',
        'issue_type',
        'project_key',
        'cached_at',
    ];

    protected function casts(): array
    {
        return [
            'cached_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
