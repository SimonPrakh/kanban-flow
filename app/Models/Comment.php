<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'body',
        'task_id',
        'user_id',
        'parent_id',
        'is_edited',
    ];

    protected $casts = [
        'is_edited' => 'boolean',
    ];

    // Задача комментария
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    // Автор комментария
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Родительский комментарий
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    // Ответы на комментарий
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->latest();
    }

    // Все вложенные ответы (рекурсивно)
    public function allReplies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->with('allReplies');
    }

    // Scopes
    public function scopeRootComments($query)
    {
        return $query->whereNull('parent_id');
    }

    // Проверки
    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function isAuthor(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    // Редактирование
    public function edit(string $body): void
    {
        $this->update([
            'body' => $body,
            'is_edited' => true,
        ]);
    }
}
