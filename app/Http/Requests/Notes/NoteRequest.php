<?php

namespace App\Http\Requests\Notes;

use App\Models\Note;
use App\Support\NoteTypes;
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
            // A type can be chosen (or removed); one that is not selectable
            // (e-mail) may only stay as it is.
            'type' => ['sometimes', 'nullable', 'string', Rule::in([...NoteTypes::selectable($this->user()), ...($this->currentType() !== null ? [$this->currentType()] : [])])],
            ...$this->propertyRules(),
        ];
    }

    /** The note's type after this request. */
    public function targetType(): ?string
    {
        return $this->exists('type') ? $this->input('type') : $this->currentType();
    }

    private function currentType(): ?string
    {
        $note = $this->route('note');

        return $note instanceof Note ? $note->type : null;
    }

    /** @return array<string, list<mixed>> */
    private function propertyRules(): array
    {
        $type = $this->targetType();
        if (! is_string($type) || ! NoteTypes::exists($type)) {
            return ['properties' => ['sometimes', 'nullable', 'array']];
        }

        return NoteTypes::rules($type, (int) $this->user()?->id);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $type = $this->targetType();

        return ['body' => 'Text', 'title' => 'Titel', 'folder_id' => 'Ordner', 'type' => 'Typ']
            + (is_string($type) && NoteTypes::exists($type) ? NoteTypes::attributes($type) : []);
    }
}
