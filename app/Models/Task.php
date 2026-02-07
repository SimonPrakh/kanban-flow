<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'board_id',
        'user_id',
        'assignee_id',
        'status',
        'priority',
        'due_date',
        'position',
        'estimated_hours',
        'is_completed',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    const STATUS_TODO = 'todo';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_REVIEW = 'review';
    const STATUS_DONE = 'done';

    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    // Доска задачи
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    // Автор задачи
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Исполнитель задачи
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    // Подзадачи
    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class)->orderBy('position');
    }

    // Комментарии
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->whereNull('parent_id')->latest();
    }

    // Все комментарии (включая ответы)
    public function allComments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    // Метки
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    // Scopes
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->where('is_completed', false);
    }

    public function scopeUpcoming($query, int $days = 7)
    {
        return $query->whereNotNull('due_date')
            ->whereBetween('due_date', [now(), now()->addDays($days)])
            ->where('is_completed', false);
    }

    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assignee_id', $userId);
    }

    // Методы
    public function complete(): void
    {
        $this->update([
            'is_completed' => true,
            'completed_at' => now(),
            'status' => self::STATUS_DONE,
        ]);
    }

    public function reopen(): void
    {
        $this->update([
            'is_completed' => false,
            'completed_at' => null,
            'status' => self::STATUS_TODO,
        ]);
    }

    public function getProgressAttribute(): int
    {
        $total = $this->subtasks()->count();
        if ($total === 0) {
            return $this->is_completed ? 100 : 0;
        }
        $completed = $this->subtasks()->where('is_completed', true)->count();
        return (int) round(($completed / $total) * 100);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->is_completed;
    }
}
