<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Доски, созданные пользователем
    public function ownedBoards(): HasMany
    {
        return $this->hasMany(Board::class);
    }

    // Доски, в которых пользователь участник
    public function boards(): BelongsToMany
    {
        return $this->belongsToMany(Board::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // Задачи, созданные пользователем
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'user_id');
    }

    // Задачи, назначенные пользователю
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    // Подзадачи пользователя
    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }

    // Комментарии пользователя
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
