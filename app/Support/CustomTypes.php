<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Type definitions people make: own types (Step 96), the admin's system
 * types (Step 97) and the admin's extra fields on built-in types (Step 98).
 * Turns what the form sends into the stored form. Field keys are made once
 * from the label and kept when the label changes later, so existing
 * properties stay attached.
 */
final class CustomTypes
{
    /** Field kinds a user may choose (all of NoteTypes, without read-only). */
    public const KINDS = [
        'text' => 'Text',
        'email' => 'E-Mail-Adresse',
        'date' => 'Datum',
        'datetime' => 'Datum und Uhrzeit',
        'bool' => 'Ja/Nein',
        'choice' => 'Auswahl (ein Wert)',
        'choices' => 'Auswahl (mehrere Werte)',
        'list' => 'Liste',
        'note' => 'Verweis auf eine Notiz',
        'notes' => 'Verweise auf Notizen',
    ];

    public const MAX_TYPES = 20;

    public const MAX_FIELDS = 30;

    /** System types the admin can make (Step 97). */
    public const MAX_SYSTEM_TYPES = 50;

    /**
     * Form rules; without $label only the fields (extra fields need no name
     * and may be empty to remove them all).
     *
     * @return array<string, list<string>>
     */
    public static function rules(bool $label = true): array
    {
        return [
            ...($label ? ['label' => ['required', 'string', 'max:60']] : []),
            'fields' => [$label ? 'required' : 'present', 'array', ...($label ? ['min:1'] : []), 'max:'.self::MAX_FIELDS],
            'fields.*' => ['array'],
            'fields.*.key' => ['nullable', 'string', 'regex:/^[a-z0-9_]{1,40}$/'],
            'fields.*.label' => ['required', 'string', 'max:60'],
            'fields.*.kind' => ['required', 'string', 'in:'.implode(',', array_keys(self::KINDS))],
            'fields.*.options' => ['nullable', 'array', 'max:30'],
            'fields.*.options.*' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(): array
    {
        return ['label' => 'Name', 'fields' => 'Felder', 'fields.*.label' => 'Feldname', 'fields.*.kind' => 'Feldart', 'fields.*.options.*' => 'Vorschlag'];
    }

    /**
     * Stored form: key => [label, kind, options]. A sent key is kept only if
     * the type had it before ($old), new fields get one from their label –
     * with $prefix in front and never one of $reserved (fixed fields).
     *
     * @param  list<array{key?: string|null, label: string, kind: string, options?: list<string|null>|null}>  $fields
     * @param  array<string, mixed>  $old
     * @param  list<string>  $reserved
     * @return array<string, array{label: string, kind: string, options?: list<string>}>
     */
    public static function fields(array $fields, array $old = [], string $prefix = '', array $reserved = []): array
    {
        $out = [];
        foreach ($fields as $field) {
            $key = isset($field['key']) && array_key_exists($field['key'], $old) && ! isset($out[$field['key']])
                ? $field['key']
                : self::freeKey($prefix, $field['label'], [...$reserved, ...array_keys($old), ...array_keys($out)]);
            $entry = ['label' => trim($field['label']), 'kind' => $field['kind']];
            $options = array_values(array_unique(array_filter(array_map(fn ($o) => trim((string) $o), $field['options'] ?? []))));
            if (in_array($field['kind'], ['choice', 'choices'], true) && $options !== []) {
                $entry['options'] = $options;
            }
            $out[$key] = $entry;
        }

        return $out;
    }

    /** @param list<string> $taken */
    private static function freeKey(string $prefix, string $label, array $taken): string
    {
        $base = $prefix.substr(Str::slug($label, '_', 'de') ?: 'feld', 0, 36 - strlen($prefix));
        $key = $base;
        for ($i = 2; in_array($key, $taken, true); $i++) {
            $key = "{$base}_{$i}";
        }

        return $key;
    }
}
