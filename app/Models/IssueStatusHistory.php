<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueStatusHistory extends Model
{
    /** @var list<string> */
    private const PUBLIC_TITLES = [
        'Report submitted',
        'Under administrative review',
        'Work in progress',
        'Issue resolved',
        'Issue closed',
        'Report rejected',
        'Progress update',
        'Resolution update',
    ];
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'issue_id',
        'actor_id',
        'old_status',
        'status',
        'title',
        'note',
        'is_public',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'is_public' => 'boolean',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('title', self::PUBLIC_TITLES);
    }

    public function publicNoteFor(?Issue $issue): ?string
    {
        if ($this->is_public) {
            return filled($this->note) ? (string) $this->note : null;
        }

        $resolution = trim((string) $issue?->resolution_note);
        if ($resolution !== ''
            && in_array($this->title, ['Issue resolved', 'Resolution update'], true)
            && str_contains((string) $this->note, $resolution)) {
            return $resolution;
        }

        return null;
    }
}
