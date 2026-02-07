<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'task_id' => ['required', 'exists:tasks,id'],
            'parent_id' => ['nullable', 'exists:comments,id'],
        ];
    }
}
