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
            // HTML of the editor; about 100k characters of text plus formatting.
            'body' => ['sometimes', 'nullable', 'string', 'max:300000'],
            'title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'folder_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('folders', 'id')->where('user_id', $this->user()?->id),
            ],
            'pinned' => ['sometimes', 'boolean'],
            'markdown' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['body' => 'Text', 'title' => 'Titel', 'folder_id' => 'Ordner'];
    }
}
