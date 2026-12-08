<?php

namespace App\Support;

use App\Addons\Addons;
use App\Models\Note;
use App\Models\NoteType;
use App\Models\SystemType;
use App\Models\TypeExtension;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Typed notes: "folders say where, properties say what". A note may have a
 * type with properties (a person: relation, birthday …). The types and
 * their fields are fixed here, the single source: the frontend gets them as
 * a prop (Step 50), never a second copy.
 *
 * Field kinds: text, email, date (Y-m-d), datetime (Y-m-d\TH:i), bool,
 * choice (one value), choices (several), list (free values) – choice and
 * choices take own values besides the suggested options –, note (one own
 * note) and notes (several). Read-only fields are only set by Notes itself
 * (e.g. the mailbox for e-mails), never from a request.
 *
 * Besides these fixed types: addon types (register()), types the admin
 * makes for all, no or chosen accounts ("s<id>", Step 97) and own types of
 * an account ("u<id>", Step 96). Built-in and addon types can get extra
 * fields from addons (addField()) and the admin (keys "x_…", Step 98) –
 * always after their fixed fields, which nobody can change or remove.
 *
 * @phpstan-type Field array{label: string, kind: string, options?: list<string>, readonly?: bool}
 * @phpstan-type Type array{label: string, selectable: bool, owner?: int, access?: string, users?: list<int>, fields: array<string, Field>}
 */
final class NoteTypes
{
    /** @var array<string, array{label: string, selectable: bool, fields: array<string, array{label: string, kind: string, options?: list<string>, readonly?: bool}>}> */
    public const TYPES = [
        'person' => [
            'label' => 'Person',
            'selectable' => true,
            'fields' => [
                'relation' => ['label' => 'Beziehung', 'kind' => 'choices', 'options' => ['Familie', 'Freund', 'Arbeitskollege', 'Bekannter', 'Dienstleister']],
                'birthday' => ['label' => 'Geburtstag', 'kind' => 'date'],
                'phone' => ['label' => 'Telefon', 'kind' => 'text'],
                'email' => ['label' => 'E-Mail', 'kind' => 'email'],
                'address' => ['label' => 'Adresse', 'kind' => 'text'],
                'likes' => ['label' => 'Vorlieben', 'kind' => 'list'],
                'works_at' => ['label' => 'Arbeitet bei', 'kind' => 'note'],
            ],
        ],
        'event' => [
            'label' => 'Termin',
            'selectable' => true,
            'fields' => [
                'start' => ['label' => 'Beginn', 'kind' => 'datetime'],
                'end' => ['label' => 'Ende', 'kind' => 'datetime'],
                'all_day' => ['label' => 'Ganztägig', 'kind' => 'bool'],
                // Options must match App\Support\Recurrence (other values: no repetition / no reminder).
                'repeat' => ['label' => 'Wiederholen', 'kind' => 'choice', 'options' => ['Täglich', 'Wöchentlich', 'Alle 2 Wochen', 'Monatlich', 'Jährlich']],
                'repeat_until' => ['label' => 'Wiederholen bis', 'kind' => 'date'],
                'reminder' => ['label' => 'Erinnern', 'kind' => 'choice', 'options' => ['Zu Beginn', '5 Minuten vorher', '15 Minuten vorher', '30 Minuten vorher', '1 Stunde vorher', '1 Tag vorher', '1 Woche vorher']],
                'location' => ['label' => 'Ort', 'kind' => 'text'],
                'calendar' => ['label' => 'Kalender', 'kind' => 'choice', 'options' => ['Privat', 'Arbeit']],
                'attendees' => ['label' => 'Teilnehmer', 'kind' => 'notes'],
            ],
        ],
        'task' => [
            'label' => 'Aufgabe',
            'selectable' => true,
            'fields' => [
                'status' => ['label' => 'Status', 'kind' => 'choice', 'options' => ['Offen', 'In Arbeit', 'Erledigt']],
                'due' => ['label' => 'Fällig', 'kind' => 'date'],
                'priority' => ['label' => 'Priorität', 'kind' => 'choice', 'options' => ['Hoch', 'Mittel', 'Niedrig']],
                'project' => ['label' => 'Projekt', 'kind' => 'note'],
                'assignee' => ['label' => 'Zuständig', 'kind' => 'note'],
            ],
        ],
        'project' => [
            'label' => 'Projekt',
            'selectable' => true,
            'fields' => [
                'status' => ['label' => 'Status', 'kind' => 'choice', 'options' => ['Geplant', 'Aktiv', 'Pausiert', 'Abgeschlossen']],
                'start' => ['label' => 'Beginn', 'kind' => 'date'],
                'due' => ['label' => 'Ziel', 'kind' => 'date'],
                'members' => ['label' => 'Beteiligte', 'kind' => 'notes'],
            ],
        ],
        'email' => [
            'label' => 'E-Mail',
            // Made by the mailbox (later), not chosen by hand.
            'selectable' => false,
            'fields' => [
                'from' => ['label' => 'Von', 'kind' => 'text', 'readonly' => true],
                'to' => ['label' => 'An', 'kind' => 'list', 'readonly' => true],
                'cc' => ['label' => 'Cc', 'kind' => 'list', 'readonly' => true],
                'date' => ['label' => 'Datum', 'kind' => 'datetime', 'readonly' => true],
                'message_id' => ['label' => 'Message-ID', 'kind' => 'text', 'readonly' => true],
                'read' => ['label' => 'Gelesen', 'kind' => 'bool', 'readonly' => true],
            ],
        ],
    ];

    private const LOADED = 'note-types.loaded';

    /**
     * All types: the core's own, those added with register(), the admin's
     * system types and the own types of every account. Who may see or use
     * which: forUser().
     *
     * @return array<string, Type>
     */
    public static function all(): array
    {
        $loaded = self::loaded();
        $types = self::builtIn();
        foreach ($types as $key => $type) {
            // "+": extra fields come after the fixed ones and never replace one.
            $types[$key]['fields'] = $type['fields'] + self::extraFields($key, $loaded['extensions'][$key] ?? []);
        }

        return [...$types, ...$loaded['system'], ...$loaded['own']];
    }

    /**
     * Built-in and addon types with only their fixed fields.
     *
     * @return array<string, Type>
     */
    public static function builtIn(): array
    {
        /** @var array<string, Type> $added */
        $added = Registry::get('note-types');

        return [...self::TYPES, ...array_diff_key($added, self::TYPES)];
    }

    /**
     * Fields addons added to a built-in or addon type, then the admin's.
     *
     * @param  array<string, Field>  $admin
     * @return array<string, Field>
     */
    private static function extraFields(string $type, array $admin): array
    {
        $fields = [];
        foreach (self::addonFields($type) as $key => $entry) {
            $fields[$key] = $entry['field'];
        }

        return $fields + $admin;
    }

    /**
     * Fields addons added to a type, with the addon that added each.
     *
     * @return array<string, array{field: Field, addon: string|null}>
     */
    public static function addonFields(string $type): array
    {
        $fields = [];
        /** @var array{type: string, key: string, field: Field} $entry */
        foreach (Registry::get('note-type-fields') as $name => $entry) {
            if ($entry['type'] === $type) {
                $fields[$entry['key']] = ['field' => $entry['field'], 'addon' => Registry::owner('note-type-fields', $name)];
            }
        }

        return $fields;
    }

    /**
     * The admin's extra fields of a built-in or addon type.
     *
     * @return array<string, Field>
     */
    public static function adminFields(string $type): array
    {
        return self::loaded()['extensions'][$type] ?? [];
    }

    /**
     * Own types, system types and the admin's extra fields, loaded once per
     * request or queue job (scoped in the container, so workers and tests
     * never see old ones).
     *
     * @return array{own: array<string, Type>, system: array<string, Type>, extensions: array<string, array<string, Field>>}
     */
    private static function loaded(): array
    {
        if (! app()->bound(self::LOADED)) {
            app()->scoped(self::LOADED, function () {
                $own = [];
                foreach (NoteType::query()->orderBy('id')->get() as $type) {
                    $own[$type->key()] = ['label' => $type->label, 'selectable' => true, 'owner' => $type->user_id, 'fields' => $type->fields];
                }
                $system = [];
                foreach (SystemType::query()->with('users:users.id')->orderBy('id')->get() as $type) {
                    $system[$type->key()] = [
                        'label' => $type->label,
                        'selectable' => $type->access !== 'none',
                        'access' => $type->access,
                        'users' => $type->access === 'some' ? $type->users->pluck('id')->map(fn ($id) => (int) $id)->values()->all() : [],
                        'fields' => $type->fields,
                    ];
                }
                $extensions = [];
                foreach (TypeExtension::query()->get() as $extension) {
                    $extensions[$extension->type] = $extension->fields;
                }

                return ['own' => $own, 'system' => $system, 'extensions' => $extensions];
            });
        }

        return app(self::LOADED);
    }

    /** Forget the loaded types (a type or extra field was saved or deleted). */
    public static function flush(): void
    {
        app()->forgetInstance(self::LOADED);
    }

    /** @param array{label: string, selectable: bool, fields: array<string, Field>} $type */
    public static function register(string $key, array $type): void
    {
        Registry::add('note-types', $key, $type);
    }

    /**
     * Give a built-in or addon type one more field (for addons, Step 98).
     * A key the type already has is ignored: fixed fields stay as they are.
     *
     * @param  Field  $field
     */
    public static function addField(string $type, string $key, array $field): void
    {
        Registry::add('note-type-fields', "{$type}.{$key}", ['type' => $type, 'key' => $key, 'field' => $field]);
    }

    /**
     * The types for a user's UI. Readable but not selectable: types of
     * addons the user has not switched on, system types the admin has not
     * opened to the user, own types while the admin has switched them off.
     * Own types of other accounts are left out.
     *
     * @return array<string, Type>
     */
    public static function forUser(User $user): array
    {
        $addons = app(Addons::class);
        $types = self::all();
        foreach ($types as $key => $type) {
            if (isset($type['owner'])) {
                if ($type['owner'] !== $user->id) {
                    unset($types[$key]);
                } elseif (! $user->can_create_types) {
                    $types[$key]['selectable'] = false;
                }

                continue;
            }
            if (isset($type['access'])) {
                if ($type['access'] === 'some' && ! in_array($user->id, $type['users'] ?? [], true)) {
                    $types[$key]['selectable'] = false;
                }
                // Who else may use it is none of this account's business.
                unset($types[$key]['users'], $types[$key]['access']);

                continue;
            }
            if (! $addons->allows($user, Registry::owner('note-types', $key))) {
                $types[$key]['selectable'] = false;
            }
        }

        return $types;
    }

    /** The label of a type, or null. */
    public static function label(?string $type): ?string
    {
        return $type !== null ? (self::all()[$type]['label'] ?? null) : null;
    }

    private const MAX_TEXT = 500;

    private const MAX_ITEMS = 50;

    /**
     * Types that can be chosen – with a user, only those of addons they use.
     *
     * @return list<string>
     */
    public static function selectable(?User $user = null): array
    {
        return array_keys(array_filter($user !== null ? self::forUser($user) : self::all(), fn (array $t) => $t['selectable']));
    }

    /** @return array<string, array{label: string, kind: string, options?: list<string>, readonly?: bool}> */
    public static function fields(?string $type): array
    {
        return $type !== null ? (self::all()[$type]['fields'] ?? []) : [];
    }

    /** With $userId, own types of other accounts count as missing. */
    public static function exists(?string $type, ?int $userId = null): bool
    {
        $owner = $type !== null ? (self::all()[$type]['owner'] ?? null) : null;

        return $type !== null && isset(self::all()[$type]) && ($userId === null || $owner === null || $owner === $userId);
    }

    /**
     * Validation rules for the properties of a type ("properties.*").
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(string $type, int $userId): array
    {
        $rules = ['properties' => ['sometimes', 'nullable', 'array']];
        foreach (self::fields($type) as $key => $field) {
            $name = "properties.{$key}";
            $rules += match ($field['kind']) {
                'email' => [$name => ['nullable', 'string', 'email', 'max:'.self::MAX_TEXT]],
                'date' => [$name => ['nullable', 'date_format:Y-m-d']],
                'datetime' => [$name => ['nullable', 'date_format:Y-m-d\TH:i']],
                'bool' => [$name => ['nullable', 'boolean']],
                'choices', 'list' => [$name => ['nullable', 'array', 'max:'.self::MAX_ITEMS], "{$name}.*" => ['nullable', 'string', 'max:'.self::MAX_TEXT]],
                'note' => [$name => ['nullable', 'integer', self::ownNote($userId)]],
                'notes' => [$name => ['nullable', 'array', 'max:'.self::MAX_ITEMS], "{$name}.*" => ['integer', self::ownNote($userId)]],
                default => [$name => ['nullable', 'string', 'max:'.self::MAX_TEXT]],
            };
        }

        return $rules;
    }

    /** @return array<string, string> */
    public static function attributes(string $type): array
    {
        $names = [];
        foreach (self::fields($type) as $key => $field) {
            $names["properties.{$key}"] = $field['label'];
            $names["properties.{$key}.*"] = $field['label'];
        }

        return $names;
    }

    /**
     * Only the fields of the type, in their normal form, without empty
     * values; note references only to own notes (not the note itself).
     * $keep: earlier values of read-only fields stay (requests cannot set them).
     *
     * @param  array<string, mixed>  $properties
     * @param  array<string, mixed>  $keep
     * @return array<string, mixed>
     */
    public static function clean(?string $type, array $properties, int $userId, ?int $noteId = null, array $keep = [], bool $system = false): array
    {
        if (! self::exists($type)) {
            return [];
        }
        $clean = [];
        foreach (self::fields($type) as $key => $field) {
            $value = ($field['readonly'] ?? false) && ! $system ? ($keep[$key] ?? null) : ($properties[$key] ?? null);
            $value = self::normalize($field['kind'], $value);
            if (in_array($field['kind'], ['note', 'notes'], true) && $value !== null) {
                $ids = array_values(array_diff((array) $value, [$noteId]));
                $ids = $ids === [] ? [] : Note::query()->where('user_id', $userId)->whereIn('id', $ids)->pluck('id')->all();
                $value = $field['kind'] === 'note' ? ($ids[0] ?? null) : ($ids === [] ? null : array_values($ids));
            }
            if ($value !== null) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private static function normalize(string $kind, mixed $value): mixed
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return match ($kind) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? true : null,
            'choices', 'list' => self::strings((array) $value) ?: null,
            'note' => is_numeric($value) ? (int) $value : null,
            'notes' => array_values(array_unique(array_map('intval', array_filter((array) $value, 'is_numeric')))) ?: null,
            'date', 'datetime' => is_string($value) ? trim($value) : null,
            default => is_scalar($value) ? (mb_substr(trim((string) $value), 0, self::MAX_TEXT) ?: null) : null,
        };
    }

    /**
     * @param  array<mixed>  $values
     * @return list<string>
     */
    private static function strings(array $values): array
    {
        $out = [];
        foreach ($values as $value) {
            $text = is_scalar($value) ? mb_substr(trim((string) $value), 0, self::MAX_TEXT) : '';
            if ($text !== '' && ! in_array($text, $out, true)) {
                $out[] = $text;
            }
        }

        return array_slice($out, 0, self::MAX_ITEMS);
    }

    /**
     * Readable lines "Beziehung: Freund, Arbeitskollege" (search, Claude,
     * export) – note references by title, dates German.
     *
     * @param  array<string, mixed>  $properties
     * @return list<string>
     */
    public static function lines(?string $type, array $properties, int $userId): array
    {
        if (! self::exists($type)) {
            return [];
        }
        $ids = [];
        foreach (self::fields($type) as $key => $field) {
            if (in_array($field['kind'], ['note', 'notes'], true)) {
                $ids = [...$ids, ...(array) ($properties[$key] ?? [])];
            }
        }
        $titles = $ids === [] ? [] : Note::query()->where('user_id', $userId)->whereIn('id', $ids)->pluck('title', 'id')->all();

        $lines = [];
        foreach (self::fields($type) as $key => $field) {
            $value = $properties[$key] ?? null;
            if ($value === null) {
                continue;
            }
            $text = match ($field['kind']) {
                'bool' => $value ? 'ja' : null,
                'choices', 'list' => implode(', ', (array) $value),
                'note', 'notes' => implode(', ', array_map(
                    fn ($id) => '[['.$titles[$id].']]',
                    array_filter((array) $value, fn ($id) => isset($titles[$id])),
                )),
                'date' => self::germanDate((string) $value, 'd.m.Y').($key === 'birthday' ? self::age((string) $value) : ''),
                'datetime' => self::germanDate((string) $value, 'd.m.Y H:i'),
                default => (string) $value,
            };
            if ($text !== null && $text !== '') {
                $lines[] = "{$field['label']}: {$text}";
            }
        }

        return $lines;
    }

    /**
     * Claude may give an event a bare date (Y-m-d): that means all day, stored like the
     * calendar import does (start/end at 00:00, end = last day, all_day = true).
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function allDayDates(string $type, array $properties): array
    {
        if ($type !== 'event') {
            return $properties;
        }
        $bare = fn (mixed $value): bool => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) === 1;
        if ($bare($properties['start'] ?? null)) {
            $properties['all_day'] = true;
        }
        if (($properties['all_day'] ?? false) === true) {
            foreach (['start', 'end'] as $field) {
                if ($bare($properties[$field] ?? null)) {
                    $properties[$field] = trim((string) $properties[$field]).'T00:00';
                }
            }
        }

        return $properties;
    }

    /**
     * First validation error for these properties (German), null = fine.
     * For callers outside a form request (Claude).
     *
     * @param  array<string, mixed>  $properties
     */
    public static function error(string $type, array $properties, int $userId): ?string
    {
        $validator = Validator::make(['properties' => $properties], self::rules($type, $userId), [], self::attributes($type));

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    /**
     * The types and their fields as text for Claude (server instructions).
     */
    public static function describe(User $user): string
    {
        $formats = [
            'text' => 'Text', 'email' => 'E-Mail-Adresse', 'date' => 'Datum JJJJ-MM-TT',
            'datetime' => 'Datum und Uhrzeit JJJJ-MM-TTTHH:MM (Ortszeit)', 'bool' => 'true/false',
            'choice' => 'ein Wert', 'choices' => 'Liste von Werten', 'list' => 'Liste von Texten',
            'note' => 'Notiz-ID', 'notes' => 'Liste von Notiz-IDs',
        ];
        $lines = [];
        foreach (self::forUser($user) as $key => $type) {
            $fields = [];
            foreach ($type['fields'] as $name => $field) {
                $fields[] = $name.' ('.$field['label'].': '.$formats[$field['kind']]
                    .(isset($field['options']) ? ', Vorschläge '.implode('/', $field['options']).', eigene erlaubt' : '')
                    .(($field['readonly'] ?? false) ? ', nur lesen' : '').')';
            }
            $lines[] = "- {$key} = {$type['label']}".($type['selectable'] ? '' : ' (nur lesen, nicht anlegen)').': '.implode('; ', $fields);
        }

        return implode("\n", $lines);
    }

    /**
     * Fields that point to other notes (note, notes).
     *
     * @return list<string>
     */
    public static function refKeys(?string $type): array
    {
        return array_keys(array_filter(self::fields($type), fn (array $f) => in_array($f['kind'], ['note', 'notes'], true)));
    }

    /**
     * Notes the properties point to (strings on the galaxy board).
     *
     * @param  array<string, mixed>  $properties
     * @return list<int>
     */
    public static function targets(?string $type, array $properties): array
    {
        if (! self::exists($type)) {
            return [];
        }
        $ids = [];
        foreach (self::fields($type) as $key => $field) {
            if (in_array($field['kind'], ['note', 'notes'], true)) {
                $ids = [...$ids, ...array_map('intval', (array) ($properties[$key] ?? []))];
            }
        }

        return array_values(array_unique($ids));
    }

    private static function germanDate(string $value, string $format): string
    {
        try {
            return Carbon::parse($value)->format($format);
        } catch (\Throwable) {
            return $value;
        }
    }

    /** " (35 Jahre)" – the age is never stored, always worked out. */
    private static function age(string $birthday): string
    {
        try {
            $years = (int) Carbon::parse($birthday)->diffInYears(now());

            return $years >= 0 ? " ({$years} Jahre)" : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private static function ownNote(int $userId): Exists
    {
        return Rule::exists('notes', 'id')->where('user_id', $userId);
    }
}
