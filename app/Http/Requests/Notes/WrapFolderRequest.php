<?php

namespace App\Http\Requests\Notes;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WrapFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'note_id' => ['nullable', 'required_without:folder_id', 'prohibits:folder_id', 'integer', Rule::exists('notes', 'id')->where('user_id', $userId)],
            'folder_id' => ['nullable', 'required_without:note_id', 'integer', Rule::exists('folders', 'id')->where('user_id', $userId)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'Name', 'note_id' => 'Notiz', 'folder_id' => 'Ordner'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }
}
