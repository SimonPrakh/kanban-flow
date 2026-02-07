<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Label extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'color',
        'board_id',
    ];

    // Доска метки
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    // Задачи с этой меткой
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }
}
