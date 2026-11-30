<?php

namespace App\Http\Requests\Notes;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            // Roughly 100k characters – plenty for text notes, keeps rows small.
            'body' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'folder_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('folders', 'id')->where('user_id', $this->user()?->id),
            ],
            'pinned' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => 'Text', 'title' => 'Titel', 'folder_id' => 'Ordner'];
    }
}
