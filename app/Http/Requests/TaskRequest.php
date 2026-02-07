<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'board_id' => ['required', 'exists:boards,id'],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'status' => ['string', Rule::in([
                Task::STATUS_TODO,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_REVIEW,
                Task::STATUS_DONE,
            ])],
            'priority' => ['string', Rule::in([
                Task::PRIORITY_LOW,
                Task::PRIORITY_MEDIUM,
                Task::PRIORITY_HIGH,
                Task::PRIORITY_URGENT,
            ])],
            'due_date' => ['nullable', 'date'],
            'position' => ['integer', 'min:0'],
            'estimated_hours' => ['nullable', 'integer', 'min:1'],
            'labels' => ['array'],
            'labels.*' => ['exists:labels,id'],
        ];
    }
}
