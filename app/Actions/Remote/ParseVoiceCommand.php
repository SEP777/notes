<?php

namespace App\Actions\Remote;

use App\Addons\Addons;
use App\Mcp\NotesKnowledge;
use App\Models\User;
use App\Support\Registry;
use Illuminate\Support\Str;

/**
 * Turns a spoken (or typed) sentence into an app command:
 *
 * - „Öffne Notiz Motor DS“            → open note
 * - „Zeig mir den Ordner Technik“     → show folder (galaxy: fly there)
 * - „Zeige Cluster Audi“              → show folder
 * - „Öffne die Notiz über Ölwechsel“  → title first, then the note text
 * - „Suche Ölwechsel“                 → search
 * - „Zoom rein“, „Alles zeigen“, „Drehen aus“, „Fäden aus“, „Zurück“ → view commands
 * - „Öffne die Galaxie“ / „Startseite“ → open the view
 * - „Neue Notiz in Technik Ölwechsel bei 120.000 km“, „Neuer Ordner Reifen in Audi“,
 *   „Schreib dazu …“ (open note), „Lösche Ordner Testen“ (asks first),
 *   „Benenne Ordner Testen in Probe um“, „Verschiebe Notiz Motor nach Technik“
 *   → a "perform" payload the app sends to PerformVoiceAction
 *
 * Names are matched loosely against the user's own folders, notes and boards
 * (case, accents and small speech errors don't matter). If several fit about
 * equally well, the result lists them as choices.
 */
class ParseVoiceCommand
{
    private const OPEN = '(?:öffne|öffnen|öffnet|oeffne|mach(?:e)?(?:\s+mal)?(?:\s+auf)?|geh(?:e)?\s+(?:zu|zum|zur|in|ins|auf)|wechsle\s+(?:zu|zum|zur|in)|navigiere\s+(?:zu|zum|zur)|lade|starte)';

    private const SHOW = '(?:zeig(?:e)?(?:\s+mir)?|zoom(?:e)?\s+(?:zu|zum|zur|auf|an)|flieg(?:e)?\s+(?:zu|zum|zur)|wo\s+ist|finde|markiere|springe?\s+(?:zu|zum|zur))';

    private const SEARCH = '(?:such(?:e)?(?:\s+nach)?|durchsuche(?:\s+nach)?)';

    /** A clause of a longer sentence starts with one of these – „…, öffne X und lösche Y“. */
    /** „auf dem Handy“, „am PC“ … – a step meant for another device (Meilenstein 10). */
    private const DEVICE = '(?:auf\s+dem|auf\s+das|aufs|am|im|in|mit)\s+(handy|telefon|smartphone|tablet|ipad|pc|rechner|computer|laptop|firefox|chrome|brave|edge|safari|opera)';

    private const STARTERS = '(?:(?:auf\s+dem|auf\s+das|aufs|am|im|in|mit)\s+(?:handy|telefon|smartphone|tablet|ipad|pc|rechner|computer|laptop|firefox|chrome|brave|edge|safari|opera)|öffne|öffnen|oeffne|zeig|zeige|geh|gehe|wechsle|navigiere|lade|starte|such|suche|durchsuche|lösch|lösche|löschen|loesche|entferne|entfern|erstell|erstelle|leg|lege|mach|mache|neue|neuer|neuen|notiere|notier|merk|schreib|schreibe|ergänze|ergänz|füg|füge|häng|hänge|diktiere|verschieb|verschiebe|schieb|schiebe|pack|benenne|nenne|ändere|zoom|zoome|flieg|fliege|dreh|drehe|drehen|fäden|zurück|stopp|stop|schließ|schließe|zentrieren|wo\s+ist|finde|markiere|spring|springe|halte|hör|höre)';

    /** „drei Notizen“ */
    private const COUNTS = ['zwei' => 2, 'drei' => 3, 'vier' => 4, 'fünf' => 5, 'sechs' => 6, 'sieben' => 7, 'acht' => 8, 'neun' => 9, 'zehn' => 10];

    private const TYPES = [
        'notiz' => 'note', 'notizen' => 'note', 'note' => 'note', 'eintrag' => 'note',
        'ordner' => 'folder', 'cluster' => 'folder', 'unterordner' => 'folder', 'sternhaufen' => 'folder',
        'pinwand' => 'board', 'pinnwand' => 'board', 'board' => 'board',
    ];

    /** Commands that act on the current view – pattern => [action, text, message]. */
    private const VIEW = [
        '/^(?:zoom(?:e)?\s*(?:rein|hinein|ran|heran|näher|in)|(?:rein|hinein|heran|ran)\s*zoomen|reinzoomen|heranzoomen|ranzoomen|näher(?:\s+ran)?|vergrößer(?:n|e)?|größer)$/u' => ['view', 'zoom-in', 'Zoome rein'],
        '/^(?:zoom(?:e)?\s*(?:raus|heraus|hinaus|weg|out)|(?:raus|heraus)\s*zoomen|rauszoomen|herauszoomen|weiter\s+weg|verkleiner(?:n|e)?|kleiner)$/u' => ['view', 'zoom-out', 'Zoome raus'],
        '/^(?:vollbild(?:modus)?\s+(?:aus|beenden|verlassen|schließen|weg)|(?:beende|verlasse|schließe)\s+(?:das\s+)?vollbild(?:modus)?|normale\s+ansicht|kein\s+vollbild)$/u' => ['view', 'fullscreen-off', 'Normale Ansicht'],
        '/^(?:vollbild(?:modus)?(?:\s+(?:an|ein|bitte))?|(?:mach|starte?|öffne)\s+(?:das\s+)?vollbild(?:modus)?(?:\s+(?:an|auf))?|(?:ganzer|voller)\s+bildschirm|galaxie\s+(?:im\s+)?vollbild)$/u' => ['view', 'fullscreen-on', 'Vollbild'],
        '/^(?:alles(?:\s+zeigen)?|zeig(?:e)?\s+(?:mir\s+)?alles|gesamtansicht|ganze\s+galaxie|(?:die\s+)?ganze\s+ansicht|zentrieren|mitte)$/u' => ['view', 'overview', 'Zeige alles'],
        '/^(?:(?:drehen|drehung|rotation)\s+(?:aus|stopp|stop|anhalten|beenden)|(?:stopp|stop|halt)\s+(?:drehen|drehung|rotation)|nicht\s+(?:mehr\s+)?drehen|anhalten|pause)$/u' => ['view', 'rotate-off', 'Drehen aus'],
        '/^(?:dreh(?:en|e)?(?:\s+ein)?|drehung|rotation|(?:weiter|wieder)\s+drehen|starte?\s+(?:das\s+)?drehen)$/u' => ['view', 'rotate-on', 'Drehen an'],
        '/^(?:(?:fäden|faeden|verbindungen|linien)\s+(?:aus|weg|ausblenden|verstecken)|keine\s+(?:fäden|verbindungen|linien))$/u' => ['view', 'links-off', 'Fäden aus'],
        '/^(?:fäden|faeden|verbindungen|linien)(?:\s+(?:ein|zeigen|einblenden))?$/u' => ['view', 'links-on', 'Fäden an'],
        '/^(?:schließ(?:en|e)?|karte\s+(?:schließen|zu)|zu(?:machen)?)$/u' => ['view', 'close', 'Schließe die Karte'],
        '/^(?:zurück|geh(?:e)?\s+zurück|eine\s+seite\s+zurück|vorherige\s+seite)$/u' => ['back', null, 'Zurück'],
        '/^(?:stopp|stop|fertig|ende|beenden|aufhören|danke|tschüss|nicht\s+mehr\s+zuhören)$/u' => ['stop', null, 'Zuhören beendet'],
    ];

    /** Words that don't help finding a note by its text. */
    private const STOPWORDS = ['der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'und', 'oder', 'mit', 'von', 'vom', 'zum', 'zur', 'für', 'über', 'ueber', 'auf', 'aus', 'bei', 'mein', 'meine', 'meinen', 'meinem', 'meiner', 'ich', 'mir', 'wo', 'was', 'wie', 'steht', 'drin', 'notiz', 'ordner'];

    private ?NotesKnowledge $knowledge = null;

    private User $user;

    /** @var array{folder_id: int|null, note_id: int|null} what the user is looking at */
    private array $context = ['folder_id' => null, 'note_id' => null];

    /** @var array{type: string, id: int, name: string, parent: int|null, score: float}|null what „ihn“, „sie“, „dahin“ mean */
    private ?array $last = null;

    /**
     * Understands the first command of the sentence; the rest (further commands
     * joined by „und“, „dann“ or commas) comes back as "rest" for the next round,
     * so every step sees what the one before did.
     *
     * @param  array{folder_id?: int|null, note_id?: int|null, last_type?: string|null, last_id?: int|null}  $context  current folder / open note / last item (checked here)
     * @return array<string, mixed>
     */
    public function handle(User $user, string $sentence, array $context = []): array
    {
        [$first, $rest] = $this->splitFirst($sentence);
        [$clause, $device] = $this->deviceOf($first);
        $result = $this->handleClause($user, $clause, $context);
        if ($device !== null) {
            $result = $this->sendTo($user, $device, $result) ?? $this->handleClause($user, $first, $context);
        }
        $result['rest'] = $rest !== '' ? $rest : null;

        return $result;
    }

    /**
     * „auf dem Handy öffne Garten“ / „öffne Garten am PC“ / „auf dem Handy Garten öffnen“:
     * the clause without the device, and the kind of device. Only at the start or end,
     * so dictated text („notiere: am PC arbeiten“) stays as it is.
     *
     * @return array{0: string, 1: string|null}
     */
    public function deviceOf(string $clause): array
    {
        if (preg_match('/^(?:bitte\s+)?'.self::DEVICE.'\s+(.+)$/iu', $clause, $m)) {
            [$word, $rest] = [$m[1], $m[2]];
        } elseif (preg_match('/^(.+?)\s+'.self::DEVICE.'$/iu', $clause, $m)) {
            [$word, $rest] = [$m[2], $m[1]];
        } else {
            return [$clause, null];
        }
        $kind = match ($word = mb_strtolower($word)) {
            'handy', 'telefon', 'smartphone' => 'phone',
            'tablet', 'ipad' => 'tablet',
            'pc', 'rechner', 'computer', 'laptop' => 'computer',
            default => $word, // a browser from RemoteControl::BROWSERS
        };
        // Verb at the end („Garten öffnen“) → „öffne Garten“.
        $rest = (string) preg_replace(['/^(.+?)\s+öffnen$/iu', '/^(.+?)\s+(?:an)?zeigen$/iu'], ['öffne $1', 'zeig $1'], trim($rest));

        return [$rest, $kind];
    }

    /**
     * Sends an understood command to the other device instead of running it here.
     * Null if the step is no command (changes count everywhere) – then it runs normally.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>|null
     */
    private function sendTo(User $user, string $kind, array $result): ?array
    {
        $command = $result['command'] ?? null;
        if (! ($result['ok'] ?? false)) {
            return $result;
        }
        if (! is_array($command) || ($result['perform'] ?? null) !== null || ($command['action'] ?? null) === 'stop') {
            return null;
        }
        $remote = app(RemoteControl::class);
        $name = RemoteControl::DEVICES[$kind] ?? RemoteControl::BROWSERS[$kind];
        if (! $remote->isOnline($user, $kind)) {
            return $this->fail(ucfirst(RemoteControl::target($kind)).' ist Notes gerade nicht offen.');
        }
        $remote->send($user, (string) $command['action'], $command['type'] ?? null, isset($command['target_id']) ? (int) $command['target_id'] : null, $command['text'] ?? null, $kind);

        return ['ok' => true, 'message' => "{$name}: {$result['message']}", 'command' => null, 'perform' => null, 'confirm' => null, 'choices' => [], 'remote' => true];
    }

    /** @return array{0: string, 1: string} first command and the rest */
    public function splitFirst(string $sentence): array
    {
        $parts = preg_split('/(\s*[,;]\s*|\.\s+|\s+und\s+(?:dann\s+|danach\s+|anschließend\s+)?|\s+(?:dann|danach|anschließend)\s+)/iu', trim($sentence), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $first = $parts[0] ?? '';
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $piece = $parts[$i + 1];
            if (preg_match('/^(?:bitte\s+)?'.self::STARTERS.'\b/iu', $piece)) {
                return [trim($first), trim(implode('', array_slice($parts, $i + 1)))];
            }
            $first .= $parts[$i].$piece;
        }

        return [trim($first), ''];
    }

    /**
     * @param  array{folder_id?: int|null, note_id?: int|null, last_type?: string|null, last_id?: int|null}  $context
     * @return array<string, mixed>
     */
    private function handleClause(User $user, string $sentence, array $context = []): array
    {
        $this->user = $user;
        $this->knowledge = new NotesKnowledge($user);
        $folderId = isset($context['folder_id']) ? (int) $context['folder_id'] : null;
        $noteId = isset($context['note_id']) ? (int) $context['note_id'] : null;
        $this->context = [
            'folder_id' => $folderId !== null && $this->knowledge->folder($folderId) !== null ? $folderId : null,
            'note_id' => $noteId !== null && $this->knowledge->notes()->whereKey($noteId)->exists() ? $noteId : null,
        ];
        $this->last = $this->lastItem($context['last_type'] ?? null, isset($context['last_id']) ? (int) $context['last_id'] : null);

        $said = mb_strtolower($this->clean($sentence));
        if ($said === '') {
            return $this->fail('Ich habe nichts verstanden.');
        }

        foreach (self::VIEW as $pattern => [$viewAction, $text, $message]) {
            if (preg_match($pattern, $said)) {
                return $this->ok($message, $viewAction, null, null, $text);
            }
        }

        if (($write = $this->writeCommand($this->clean($sentence, keepText: true))) !== null) {
            return $write;
        }

        // „… auf der Karte“ / „… in der Galaxie“: show it there.
        $onMap = false;
        $stripped = trim((string) preg_replace('/\s+(?:auf|in)\s+(?:der\s+)?(?:karte|galaxie|galaxy|sternenkarte)$/u', '', $said));
        if ($stripped !== $said && $stripped !== '') {
            $onMap = true;
            $said = $stripped;
        }

        $action = 'show';
        if (preg_match('/^'.self::SEARCH.'\s+(.+)$/u', $said, $m)) {
            $term = trim((string) preg_replace('/^(?:den|die|das|dem|der|meine?[nrm]?)\s+/u', '', $m[1]));

            return $term === ''
                ? $this->fail('Wonach soll ich suchen?')
                : $this->ok("Suche nach „{$term}“", 'search', null, null, $term);
        }
        if (preg_match('/^'.self::OPEN.'\s+(.+)$/u', $said, $m)) {
            $action = 'open';
            $said = $m[1];
        } elseif (preg_match('/^'.self::SHOW.'\s+(.+)$/u', $said, $m)) {
            $said = $m[1];
        }

        // Articles and fillers between verb and name.
        $said = trim((string) preg_replace('/^(?:(?:mir|mal|bitte|den|die|das|dem|der|zum|zur|meine?[nrm]?)\s+)+/u', '', $said));

        // Pages of addons the user switched on („öffne Hallo“).
        $page = Registry::get('voice')[$said] ?? null;
        if (is_array($page) && app(Addons::class)->allows($user, Registry::owner('voice', $said))) {
            return $this->ok('Öffne '.$page['label'], 'open', 'page', null, $page['href']);
        }

        // The fixed galaxy board („Galaxie-Pinwand“), not the 3D view.
        if (preg_match('/^(?:galaxie|galaxy)[\s-]*(?:pinn?wand|board)$/u', $said)) {
            return $this->ok('Öffne die Galaxie-Pinwand', 'open', 'board', $user->galaxyBoard()->id);
        }
        // Calendar, optionally at a month or day: „Kalender im Januar“, „Termine morgen“.
        if (preg_match('/^(?:(?:mein(?:en)?\s+)?(?:kalender|terminkalender|termine))(?:\s+(.+))?$/u', $said, $m)) {
            $when = isset($m[1]) ? self::calendarDate($m[1]) : null;
            if (! isset($m[1]) || $when !== null) {
                return $this->ok('Öffne den Kalender'.($when !== null ? ' ('.self::calendarLabel($when).')' : ''), 'open', 'calendar', null, $when);
            }
            // „Kalender 1“ etc.: maybe a folder of that name – go on below.
        }
        if (preg_match('/^(?:galaxie|galaxy|karte|sternenkarte|3d[- ]?ansicht)$/u', $said)) {
            return $this->ok('Öffne die Galaxie', 'open', 'galaxy');
        }
        if (preg_match('/^(?:startseite|start|übersicht|alle\s+notizen|home)$/u', $said)) {
            return $this->ok('Öffne die Startseite', 'open', 'home');
        }

        $target = $this->resolveTarget($said, $onMap ? ['folder', 'note'] : []);
        if (isset($target['fail'])) {
            return $this->fail($target['fail']);
        }
        if ($onMap) {
            // Galaxy: always fly there (text "galaxy" = open the galaxy first if needed).
            $action = 'show';
        }
        $verb = $action === 'open' ? 'Öffne' : 'Zeige';
        $where = $onMap ? ' auf der Karte' : '';
        if (isset($target['choices'])) {
            return $this->choices(array_map(fn (array $match) => $this->choice($match, [
                'command' => ['action' => $action, 'type' => $match['type'], 'target_id' => $match['id'], 'text' => $onMap ? 'galaxy' : null],
            ]), $target['choices']));
        }
        $best = $target['match'];

        return $this->ok("{$verb} {$this->label($best['type'])} „{$best['name']}“{$where}", $action, $best['type'], $best['id'], $onMap ? 'galaxy' : null);
    }

    /**
     * Finds what a phrase like „den Ordner Technik“, „Notiz über den Vergaser“
     * or „diese Notiz“ means.
     *
     * @param  list<string>  $types  allowed types, empty = all
     * @return array{match: array{type: string, id: int, name: string, parent: int|null, score: float}}|array{choices: list<array{type: string, id: int, name: string, parent: int|null, score: float}>}|array{fail: string}
     */
    private function resolveTarget(string $phrase, array $types = []): array
    {
        $phrase = trim((string) preg_replace('/^(?:(?:mir|mal|bitte|den|die|das|dem|der|zum|zur|meine?[nrm]?)\s+)+/iu', '', $phrase));

        // „ihn“, „sie“, „es“ – the item of the step before
        if (preg_match('/^(?:ihn|sie|es|ihm|ihr|den|die|das|dahin|dorthin|da|dort|dazu|darin|davon)$/iu', $phrase)) {
            if ($this->last !== null && ($types === [] || in_array($this->last['type'], $types, true))) {
                return ['match' => $this->last];
            }

            return ['fail' => 'Ich weiß nicht, was mit „'.$phrase.'“ gemeint ist. Sag den Namen dazu.'];
        }

        // „diese Notiz“, „diesen Ordner“, „hier“
        if (preg_match('/^(?:diese[nrsm]?|die\s+hier|der\s+hier|hier|aktuelle[nrm]?|offene[nrm]?)(?:\s+(notiz|ordner|cluster))?(?:\s+hier)?$/iu', $phrase, $m)) {
            $wanted = isset($m[1]) ? self::TYPES[mb_strtolower($m[1])] : null;
            if (($wanted === null || $wanted === 'note') && $this->context['note_id'] !== null && ($types === [] || in_array('note', $types, true))) {
                $note = $this->knowledge?->notes()->find($this->context['note_id']);
                if ($note !== null) {
                    return ['match' => ['type' => 'note', 'id' => $note->id, 'name' => $note->title ?: 'Neue Notiz', 'parent' => $note->folder_id, 'score' => 100.0]];
                }
            }
            if (($wanted === null || $wanted === 'folder') && $this->context['folder_id'] !== null && ($types === [] || in_array('folder', $types, true))) {
                $folder = $this->knowledge?->folder($this->context['folder_id']);
                if ($folder !== null) {
                    return ['match' => ['type' => 'folder', 'id' => $folder->id, 'name' => $folder->name, 'parent' => $folder->parent_id, 'score' => 100.0]];
                }
            }

            return ['fail' => 'Hier ist gerade keine Notiz und kein Ordner offen. Sag den Namen dazu.'];
        }

        $type = null;
        $words = preg_split('/\s+/u', $phrase) ?: [];
        if (isset($words[0], self::TYPES[mb_strtolower($words[0])])) {
            $type = self::TYPES[mb_strtolower(array_shift($words))];
            $phrase = implode(' ', $words);
        }
        if ($type !== null && $types !== [] && ! in_array($type, $types, true)) {
            return ['fail' => 'Das geht hier nur mit '.implode(' oder ', array_map(fn ($t) => $this->label($t), $types)).'.'];
        }
        // „Ordner namens Technik“, „Notiz über den Motor“, „Notiz mit dem Titel …“
        $phrase = (string) preg_replace('/^(?:namens|genannt|mit\s+dem\s+(?:namen|titel)|zu(?:m|r)?|über|von|vom|für|wegen)\s+/iu', '', $phrase);
        $phrase = trim((string) preg_replace('/^(?:den|die|das|dem|der)\s+/iu', '', $phrase));

        if ($phrase === '') {
            return ['fail' => 'Welche '.$this->label($type ?? 'note').' meinst du?'];
        }

        $matches = $this->rank($this->user, $phrase, $type);
        if ($types !== []) {
            $matches = array_values(array_filter($matches, fn (array $match) => in_array($match['type'], $types, true)));
        }
        if ($matches === [] && ($type === null || $type === 'note') && ($types === [] || in_array('note', $types, true))) {
            $matches = $this->searchText($this->user, $phrase);
        }
        if ($matches === []) {
            return ['fail' => "Nichts gefunden zu „{$phrase}“."];
        }

        $best = $matches[0];
        $close = array_values(array_filter(
            $matches,
            fn (array $match) => $match['score'] >= $best['score'] - 6,
        ));
        if (count($close) > 1 && ($best['score'] < 95 || $close[1]['score'] >= $best['score'] - 0.5)) {
            return ['choices' => array_slice($close, 0, 5)];
        }

        return ['match' => $best];
    }

    /**
     * Commands that change something. Returns null if the sentence is none of them.
     *
     * @return array<string, mixed>|null
     */
    private function writeCommand(string $said): ?array
    {
        // „Erstelle drei Notizen mit den Namen Öl, Motor und Kosten [in Ordner]“
        $count = '(zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn|\d+)';
        if (preg_match('/^(?:erstell(?:e)?|leg(?:e)?|mach(?:e)?)\s+(?:mir\s+)?(?:die\s+)?(?:'.$count.'\s+)?(?:neue\s+)?notizen(?:\s+an)?(?:\s+(.*))?$/iu', $said, $m)
            || preg_match('/^(?:'.$count.'\s+)?neue\s+notizen(?:\s+(.*))?$/iu', $said, $m)) {
            return $this->createMany('note', $m[1] ?? '', trim($m[2] ?? ''));
        }
        // „Erstelle die Ordner A, B und C“ / „drei Ordner …“ / „Ordner mit den Namen …“
        if (preg_match('/^(?:erstell(?:e)?|leg(?:e)?|mach(?:e)?)\s+(?:mir\s+)?(?:die\s+|'.$count.'\s+)(?:neuen?\s+)?ordner(?:\s+an)?\s+(.+)$/iu', $said, $m)
            || preg_match('/^'.$count.'\s+neue\s+ordner\s+(.+)$/iu', $said, $m)) {
            return $this->createMany('folder', $m[1], trim($m[2]));
        }
        if (preg_match('/^(?:(?:erstell(?:e)?|leg(?:e)?|mach(?:e)?)\s+)?(?:neue\s+)?ordner\s+(?:mit\s+den\s+namen|namens)\s+(.+)$/iu', $said, $m)
            && preg_match('/(?:,|\s+und\s+)/u', $m[1])) {
            return $this->createMany('folder', '', $m[1]);
        }

        // Neue Notiz [in Ordner] [Text]
        if (preg_match('/^(?:(?:erstell(?:e)?|leg(?:e)?|mach(?:e)?|schreib(?:e)?)\s+)?(?:mir\s+)?(?:eine\s+)?neue\s+notiz(?:\s+an)?(?:\s+(.*))?$/iu', $said, $m)
            || preg_match('/^(?:erstell(?:e)?|leg(?:e)?)\s+(?:eine\s+)?notiz(?:\s+an)?(?:\s+(.*))?$/iu', $said, $m)
            || preg_match('/^(?:notiere?|notier\s+dir|merk\s+dir)\s+(.+)$/iu', $said, $m)) {
            return $this->createNote(trim($m[1] ?? ''));
        }

        // Neuer Ordner Name [in Ordner]
        if (preg_match('/^(?:(?:erstell(?:e)?|leg(?:e)?|mach(?:e)?)\s+)?(?:einen\s+)?neue[rn]?\s+ordner(?:\s+an)?(?:\s+(.*))?$/iu', $said, $m)
            || preg_match('/^(?:erstell(?:e)?|leg(?:e)?)\s+(?:einen\s+)?ordner(?:\s+an)?\s+(.+)$/iu', $said, $m)) {
            return $this->createFolder(trim($m[1] ?? ''));
        }

        // Lösche …
        if (preg_match('/^(?:lösch(?:e|en)?|loesche|entfern(?:e|en)?|wirf)\s+(.+?)(?:\s+weg)?$/iu', $said, $m)
            || preg_match('/^(.+?)\s+(?:löschen|entfernen)$/iu', $said, $m)) {
            return $this->delete($m[1]);
        }

        // Umbenennen
        if (preg_match('/^(?:benenne|nenne)\s+(.+?)\s+(?:in|zu)\s+(.+?)(?:\s+um)?$/iu', $said, $m)
            || preg_match('/^(.+?)\s+umbenennen\s+(?:in|zu)\s+(.+)$/iu', $said, $m)
            || preg_match('/^(?:ändere?|aendere)\s+(?:den\s+)?(?:namen|titel)\s+(?:von\s+|der\s+|des\s+)?(.+?)\s+(?:in|zu|auf)\s+(.+)$/iu', $said, $m)) {
            return $this->rename($m[1], $m[2]);
        }

        // Verschieben
        if (preg_match('/^(?:verschieb(?:e)?|schieb(?:e)?|pack(?:e)?|tu(?:e)?|leg(?:e)?)\s+(.+?)\s+(dahin|dorthin|da\s*rein|dort\s*hin(?:ein)?)$/iu', $said, $m)
            || preg_match('/^(?:verschieb(?:e)?|schieb(?:e)?|pack(?:e)?|tu(?:e)?|leg(?:e)?)\s+(.+?)\s+(?:nach|in|ins|zu|zum|zur|unter)\s+(.+?)(?:\s+(?:rein|hinein))?$/iu', $said, $m)) {
            return $this->move($m[1], $m[2]);
        }

        // Text in die offene Notiz
        if (preg_match('/^(?:schreib(?:e)?|ergänz(?:e)?|ergaenze|füg(?:e)?|hänge?|diktiere?)\s+(?:(?:dazu|hinzu|rein|hinein|unten|an|noch|auf)\s+)*:?\s*(.+?)(?:\s+(?:hinzu|dazu))?$/iu', $said, $m)) {
            $text = trim($m[1]);
            if ($this->context['note_id'] !== null) {
                return $this->ok('Schreibe in die Notiz', 'append', 'note', $this->context['note_id'], $text);
            }

            return $this->createNote($text);
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function createNote(string $rest): array
    {
        $folderId = $this->context['folder_id'];
        if (preg_match('/^(?:in|im|unter)\s+(.+)$/iu', $rest, $m)) {
            $split = $this->leadingFolder($m[1]);
            if ($split === null) {
                return $this->fail('Den Ordner dafür habe ich nicht gefunden.');
            }
            [$folderId, $rest] = $split;
        }
        $where = $folderId !== null ? '„'.$this->knowledge?->path($folderId).'“' : 'der Startseite';

        // „… mit dem Namen Öl“ / „namens Öl“ → title; otherwise the words are the text.
        if (preg_match('/^(?:mit\s+(?:dem\s+)?(?:namen|titel)|namens|genannt|titel)\s*:?\s+(.+)$/iu', $rest, $m)) {
            $title = trim($m[1]);

            return $this->perform(
                ['kind' => 'create-note', 'folder_id' => $folderId, 'title' => $title, 'text' => '', 'open' => false],
                "Neue Notiz „{$title}“ in {$where}",
            );
        }
        $text = trim((string) preg_replace('/^(?:(?:mit\s+(?:dem\s+)?(?:text|inhalt)|text|inhalt|über|zu|zum|zur)\s*:?\s+|:\s*)/iu', '', $rest));

        return $this->perform(
            ['kind' => 'create-note', 'folder_id' => $folderId, 'text' => $text, 'open' => $text === ''],
            $text !== '' ? "Neue Notiz in {$where}: „".Str::limit($text, 60).'“' : "Neue Notiz in {$where}",
        );
    }

    /** @return array<string, mixed> */
    private function createFolder(string $rest): array
    {
        $rest = trim((string) preg_replace(['/^(?:namens|genannt|mit\s+dem\s+namen|name)\s+/iu', '/\s+an$/iu'], '', $rest));
        $parentId = $this->context['folder_id'];
        $name = $rest;

        // „Reifen in Audi“ – the part after „in“ must be an existing folder.
        if (preg_match_all('/\s+(?:in|im|unter)\s+/iu', $rest, $all, PREG_OFFSET_CAPTURE)) {
            foreach ($all[0] as [$separator, $offset]) {
                $suffix = substr($rest, $offset + strlen($separator));
                $folder = $this->bestFolder($suffix, 85);
                if ($folder !== null) {
                    $parentId = $folder;
                    $name = trim(substr($rest, 0, $offset));
                    break;
                }
            }
        }
        if ($name === '') {
            return $this->fail('Wie soll der Ordner heißen? Sag z. B. „Neuer Ordner Reifen“.');
        }
        $name = Str::ucfirst($name);
        $where = $parentId !== null ? ' in „'.$this->knowledge?->path($parentId).'“' : '';

        return $this->perform(['kind' => 'create-folder', 'name' => $name, 'parent_id' => $parentId], "Neuer Ordner „{$name}“{$where}");
    }

    /** @return array<string, mixed> */
    private function delete(string $phrase): array
    {
        $target = $this->resolveTarget(mb_strtolower($phrase));
        if (isset($target['fail'])) {
            return $this->fail($target['fail']);
        }
        if (isset($target['choices'])) {
            return $this->choices(array_map(fn (array $match) => $this->choice($match, [
                'perform' => ['kind' => 'delete', 'type' => $match['type'], 'id' => $match['id']],
                'confirm' => $this->deleteQuestion($match),
            ]), $target['choices']));
        }
        $match = $target['match'];

        return $this->perform(
            ['kind' => 'delete', 'type' => $match['type'], 'id' => $match['id']],
            $this->deleteQuestion($match),
            confirm: true,
        );
    }

    /** @return array<string, mixed> */
    private function rename(string $phrase, string $newName): array
    {
        $newName = trim((string) preg_replace('/\s+um$/iu', '', trim($newName)));
        if ($newName === '') {
            return $this->fail('Wie soll der neue Name lauten?');
        }
        $target = $this->resolveTarget(mb_strtolower($phrase));
        if (isset($target['fail'])) {
            return $this->fail($target['fail']);
        }
        if (isset($target['choices'])) {
            return $this->choices(array_map(fn (array $match) => $this->choice($match, [
                'perform' => ['kind' => 'rename', 'type' => $match['type'], 'id' => $match['id'], 'name' => $newName],
            ]), $target['choices']));
        }
        $match = $target['match'];

        return $this->perform(
            ['kind' => 'rename', 'type' => $match['type'], 'id' => $match['id'], 'name' => $newName],
            "{$this->label($match['type'])} „{$match['name']}“ heißt jetzt „{$newName}“",
        );
    }

    /** @return array<string, mixed> */
    private function move(string $phrase, string $destination): array
    {
        $destination = trim((string) preg_replace('/^(?:(?:den|dem|die|das|ordner|cluster)\s+)+/iu', '', mb_strtolower($destination)));
        if (preg_match('/^(?:ganz\s+)?(?:oben|nach\s+oben|startseite|die\s+startseite|ohne\s+ordner|hauptebene|oberste\s+ebene)$/u', $destination)) {
            $folderId = null;
            $where = 'die Startseite';
        } elseif (preg_match('/^(?:dahin|dorthin|da\s*rein|dort\s*hin|ihn|den|diesen|dort|da)$/u', $destination) && $this->last !== null && $this->last['type'] === 'folder') {
            $folderId = $this->last['id'];
            $where = '„'.$this->knowledge?->path($folderId).'“';
        } else {
            $folderId = $this->bestFolder($destination, 65);
            if ($folderId === null) {
                return $this->fail("Den Ordner „{$destination}“ habe ich nicht gefunden.");
            }
            $where = '„'.$this->knowledge?->path($folderId).'“';
        }

        $target = $this->resolveTarget(mb_strtolower($phrase));
        if (isset($target['fail'])) {
            return $this->fail($target['fail']);
        }
        if (isset($target['choices'])) {
            return $this->choices(array_map(fn (array $match) => $this->choice($match, [
                'perform' => ['kind' => 'move', 'type' => $match['type'], 'id' => $match['id'], 'folder_id' => $folderId],
            ]), $target['choices']));
        }
        $match = $target['match'];

        return $this->perform(
            ['kind' => 'move', 'type' => $match['type'], 'id' => $match['id'], 'folder_id' => $folderId],
            "{$this->label($match['type'])} „{$match['name']}“ nach {$where}",
        );
    }

    /**
     * Several notes or folders at once: „drei Notizen mit den Namen Öl, Motor und Kosten“.
     *
     * @return array<string, mixed>
     */
    private function createMany(string $type, string $countWord, string $rest): array
    {
        $count = ctype_digit($countWord) ? (int) $countWord : (self::COUNTS[mb_strtolower($countWord)] ?? null);
        $parentId = $this->context['folder_id'];

        // „… in Technik mit den Namen …“ or „… mit den Namen … in Technik“
        if (preg_match('/^(?:in|im|unter)\s+(.+?)\s+(?:mit\s+(?:den\s+)?(?:namen|titeln)|namens|genannt)\s*:?\s+(.+)$/iu', $rest, $m)) {
            $folder = $this->bestFolder($m[1], 80);
            if ($folder === null) {
                return $this->fail("Den Ordner „{$m[1]}“ habe ich nicht gefunden.");
            }
            $parentId = $folder;
            $rest = $m[2];
        } else {
            $rest = trim((string) preg_replace('/^(?:mit\s+(?:den\s+)?(?:namen|titeln)|namens|genannt)\s*:?\s+/iu', '', $rest));
            if (preg_match_all('/\s+(?:in|im|unter)\s+/iu', $rest, $all, PREG_OFFSET_CAPTURE)) {
                foreach (array_reverse($all[0]) as [$separator, $offset]) {
                    $folder = $this->bestFolder(substr($rest, $offset + strlen($separator)), 85);
                    if ($folder !== null) {
                        $parentId = $folder;
                        $rest = substr($rest, 0, $offset);
                        break;
                    }
                }
            }
        }

        $names = array_values(array_filter(array_map(
            fn (string $name) => Str::ucfirst(trim($name)),
            preg_split('/\s*,\s*|\s+und\s+|\s+sowie\s+/iu', trim($rest)) ?: [],
        ), fn (string $name) => $name !== ''));
        // Without commas speech often gives „Öl Motor und Kosten“ – the count tells.
        if ($count !== null && count($names) < $count) {
            $words = preg_split('/\s+|\s*,\s*/u', (string) preg_replace('/\s+und\s+/iu', ' ', trim($rest))) ?: [];
            if (count($words) === $count) {
                $names = array_map(fn (string $word) => Str::ucfirst($word), $words);
            }
        }
        if ($names === []) {
            return $this->fail($type === 'note'
                ? 'Wie sollen die Notizen heißen? Sag z. B. „Erstelle Notizen Öl, Motor und Kosten“.'
                : 'Wie sollen die Ordner heißen? Sag z. B. „Erstelle die Ordner Reifen und Felgen“.');
        }

        $where = $parentId !== null ? '„'.$this->knowledge?->path($parentId).'“' : 'der Startseite';
        $list = implode(', ', array_map(fn ($name) => "„{$name}“", $names));
        $label = $type === 'note' ? (count($names) === 1 ? 'Notiz' : 'Notizen') : 'Ordner';

        return $type === 'note'
            ? $this->perform(['kind' => 'create-notes', 'folder_id' => $parentId, 'titles' => $names], count($names)." {$label} in {$where}: {$list}")
            : $this->perform(['kind' => 'create-folders', 'parent_id' => $parentId, 'names' => $names], count($names)." {$label} in {$where}: {$list}");
    }

    /** @return array{type: string, id: int, name: string, parent: int|null, score: float}|null */
    private function lastItem(?string $type, ?int $id): ?array
    {
        if ($id === null) {
            return null;
        }

        return match ($type) {
            'folder' => ($folder = $this->knowledge?->folder($id)) ? ['type' => 'folder', 'id' => $folder->id, 'name' => $folder->name, 'parent' => $folder->parent_id, 'score' => 100.0] : null,
            'board' => ($board = $this->user->boards()->find($id)) ? ['type' => 'board', 'id' => $board->id, 'name' => $board->name, 'parent' => $board->folder_id, 'score' => 100.0] : null,
            'note' => ($note = $this->user->notes()->find($id)) ? ['type' => 'note', 'id' => $note->id, 'name' => $note->title ?: 'Neue Notiz', 'parent' => $note->folder_id, 'score' => 100.0] : null,
            default => null,
        };
    }

    /**
     * „Technik Ölwechsel bei 120.000 km“ → [Technik's id, „Ölwechsel bei 120.000 km“]:
     * the longest beginning that names a folder.
     *
     * @return array{0: int, 1: string}|null
     */
    private function leadingFolder(string $text): ?array
    {
        $text = trim((string) preg_replace('/^(?:(?:den|dem|die|das|ordner|cluster)\s+)+/iu', '', $text));
        $words = preg_split('/\s+/u', $text) ?: [];
        for ($n = min(count($words), 6); $n >= 1; $n--) {
            $folder = $this->bestFolder(implode(' ', array_slice($words, 0, $n)), 85);
            if ($folder !== null) {
                return [$folder, implode(' ', array_slice($words, $n))];
            }
        }

        return null;
    }

    private function bestFolder(string $name, float $minimum): ?int
    {
        $name = trim((string) preg_replace('/^(?:(?:den|dem|die|das|ordner|cluster)\s+)+/iu', '', $name));
        $best = $this->rank($this->user, $name, 'folder')[0] ?? null;

        return $best !== null && $best['score'] >= $minimum ? $best['id'] : null;
    }

    /** @param  array{type: string, id: int, name: string}  $match */
    private function deleteQuestion(array $match): string
    {
        if ($match['type'] === 'folder') {
            $folder = $this->knowledge?->folder($match['id']);
            $notes = $this->user->notes()->where('folder_id', $match['id'])->count();
            $children = $this->user->folders()->where('parent_id', $match['id'])->count();
            $target = $this->knowledge?->path($folder?->parent_id);
            $target = $target === '(ohne Ordner)' ? 'auf die Startseite' : "nach „{$target}“";

            $parts = array_filter([
                $notes > 0 ? ($notes === 1 ? '1 Notiz' : "{$notes} Notizen") : null,
                $children > 0 ? "{$children} Unterordner" : null,
            ]);
            if ($parts === []) {
                return "Ordner „{$match['name']}“ löschen? Er ist leer.";
            }

            return "Ordner „{$match['name']}“ löschen? Sein Inhalt ({$this->joinList($parts)}) wandert {$target}.";
        }
        if ($match['type'] === 'board') {
            return "Pinwand „{$match['name']}“ löschen? Die Notizen darauf bleiben erhalten.";
        }

        return "Notiz „{$match['name']}“ endgültig löschen?";
    }

    /**
     * The user's folders, boards and notes whose name fits, best first.
     *
     * @return list<array{type: string, id: int, name: string, parent: int|null, score: float}>
     */
    public function rank(User $user, string $query, ?string $type = null): array
    {
        $needle = $this->normalize($query);
        if ($needle === '') {
            return [];
        }

        $candidates = [];
        if ($type === null || $type === 'folder') {
            foreach ($user->folders()->get(['id', 'name', 'parent_id']) as $folder) {
                $candidates[] = ['type' => 'folder', 'id' => $folder->id, 'name' => $folder->name, 'parent' => $folder->parent_id, 'rank' => 3];
            }
        }
        if ($type === null || $type === 'board') {
            foreach ($user->boards()->get(['id', 'name', 'folder_id']) as $board) {
                $candidates[] = ['type' => 'board', 'id' => $board->id, 'name' => $board->name, 'parent' => $board->folder_id, 'rank' => 2];
            }
        }
        if ($type === null || $type === 'note') {
            foreach ($user->notes()->where('title', '!=', '')->latest('updated_at')->limit(5000)->get(['id', 'title', 'folder_id']) as $note) {
                $candidates[] = ['type' => 'note', 'id' => $note->id, 'name' => $note->title, 'parent' => $note->folder_id, 'rank' => 1];
            }
        }

        $matches = [];
        foreach ($candidates as $candidate) {
            $score = $this->score($needle, $this->normalize($candidate['name']));
            if ($score <= 0) {
                continue;
            }
            // Same score: folders before boards before notes, as the bigger "places".
            $matches[] = [
                'type' => $candidate['type'],
                'id' => $candidate['id'],
                'name' => $candidate['name'],
                'parent' => $candidate['parent'],
                'score' => $score + $candidate['rank'] / 100,
            ];
        }
        usort($matches, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($matches, 0, 8);
    }

    /**
     * Notes whose text contains all the meaningful words – „Notiz über den Ölwechsel“.
     *
     * @return list<array{type: string, id: int, name: string, parent: int|null, score: float}>
     */
    private function searchText(User $user, string $query): array
    {
        $words = array_values(array_filter(
            preg_split('/\s+/u', mb_strtolower($query)) ?: [],
            fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, self::STOPWORDS, true),
        ));
        if ($words === []) {
            return [];
        }

        $notes = $user->notes();
        foreach (array_slice($words, 0, 6) as $word) {
            $notes->containing($word);
        }

        $matches = [];
        foreach ($notes->latest('updated_at')->limit(5)->get(['id', 'title', 'folder_id']) as $note) {
            $matches[] = [
                'type' => 'note',
                'id' => $note->id,
                'name' => $note->title !== '' ? $note->title : 'Neue Notiz',
                'parent' => $note->folder_id,
                'score' => 60.0,
            ];
        }

        return $matches;
    }

    /** 0 = no match, up to 100 = identical. */
    private function score(string $needle, string $name): float
    {
        if ($name === '') {
            return 0;
        }
        if ($name === $needle) {
            return 100;
        }
        if (str_starts_with($name, $needle)) {
            return 90 - min(10, (mb_strlen($name) - mb_strlen($needle)) / 4);
        }
        if (str_contains($name, $needle)) {
            return 80 - min(10, (mb_strlen($name) - mb_strlen($needle)) / 4);
        }

        $words = array_values(array_filter(explode(' ', $needle)));
        $nameWords = array_filter(explode(' ', $name));
        $hits = 0;
        foreach ($words as $word) {
            foreach ($nameWords as $nameWord) {
                if ($nameWord === $word || (mb_strlen($word) >= 4 && (str_starts_with($nameWord, $word) || levenshtein($word, $nameWord) <= 1))) {
                    $hits++;
                    break;
                }
            }
        }
        if ($words !== [] && $hits === count($words)) {
            return 70;
        }

        // Speech recognition often mishears a letter or two.
        similar_text($needle, $name, $percent);
        if ($percent >= 72) {
            return $percent * 0.8;
        }
        if (count($words) >= 2 && $hits / count($words) >= 0.5) {
            return 50 * $hits / count($words);
        }

        return 0;
    }

    /** @param  array{type: string, parent: int|null}  $match */
    private function path(array $match): string
    {
        $path = $this->knowledge?->path($match['parent']) ?? '';

        return $path === '(ohne Ordner)' ? 'Startseite' : $path;
    }

    /** @param  array<int, string>  $parts */
    private function joinList(array $parts): string
    {
        $parts = array_values($parts);

        return count($parts) > 1 ? implode(', ', array_slice($parts, 0, -1)).' und '.end($parts) : ($parts[0] ?? '');
    }

    private function label(string $type): string
    {
        return match ($type) {
            'folder' => 'Ordner',
            'board' => 'Pinwand',
            default => 'Notiz',
        };
    }

    /** Lowercase, no accents, no punctuation, single spaces. */
    private function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii(str_replace(['ß', 'ẞ'], 'ss', $text)));

        return trim((string) preg_replace(['/[^a-z0-9]+/', '/\s+/'], [' ', ' '], $text));
    }

    /**
     * Removes greetings and politeness. For commands punctuation and filler
     * at the end go too; for dictated text ($keepText) they stay.
     */
    private function clean(string $sentence, bool $keepText = false): string
    {
        $text = trim($sentence);
        $text = $keepText
            ? trim((string) preg_replace(['/[„“"»«]+/u', '/[.!?]+$/u', '/^[,;:\s]+/u'], ['', '', ''], $text))
            : (string) preg_replace('/[.!?,;:„“"»«]+/u', ' ', $text);
        $text = (string) preg_replace('/^(?:hey\s+|hallo\s+|ok(?:ay)?\s+)?(?:claude|notes)[,\s]+/iu', '', trim($text));
        $text = (string) preg_replace('/^(?:bitte|kannst\s+du(?:\s+mir)?|könntest\s+du(?:\s+mir)?|und\s+jetzt|jetzt|dann|noch)[,\s]+/iu', '', $text);
        $text = (string) preg_replace($keepText ? '/[,\s]+bitte$/iu' : '/\s+(?:bitte|an|auf|mal)$/iu', '', trim($text));

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Result shape (JSON for the app):
     * - ok, message
     * - command: navigation/view command the app runs right away
     * - perform: a change the app sends to PerformVoiceAction – right away, or
     *   after a „Ja“ when confirm is set (confirm holds the question)
     * - choices: several matches, each with its own command or perform/confirm
     *
     * @param  array{action: string, type: string|null, target_id: int|null, text: string|null}|null  $command
     * @param  array<string, mixed>|null  $perform
     * @param  list<array<string, mixed>>  $choices
     * @return array<string, mixed>
     */
    private function result(bool $ok, string $message, ?array $command = null, ?array $perform = null, ?string $confirm = null, array $choices = []): array
    {
        return ['ok' => $ok, 'message' => $message, 'command' => $command, 'perform' => $perform, 'confirm' => $confirm, 'choices' => $choices];
    }

    private const MONTHS = ['januar' => 1, 'jänner' => 1, 'februar' => 2, 'märz' => 3, 'maerz' => 3, 'april' => 4, 'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'dezember' => 12];

    /**
     * „im Januar“, „Dezember 2027“, „am 24. Dezember“, „24.12.“, „heute“,
     * „morgen“, „nächsten Monat“ → "Y-m" or "Y-m-d" (null = not a date).
     * Months without a year: this year, or the next if already past.
     */
    public static function calendarDate(string $said): ?string
    {
        $said = trim((string) preg_replace('/^(?:im|in|für|fuer|am|vom|ab|zum|zu|an|den|der)\s+/u', '', mb_strtolower(trim($said))));
        $today = now();
        $simple = [
            'heute' => $today->format('Y-m-d'),
            'morgen' => $today->addDay()->format('Y-m-d'),
            'übermorgen' => $today->addDays(2)->format('Y-m-d'),
            'gestern' => $today->subDay()->format('Y-m-d'),
            'diesen monat' => $today->format('Y-m'),
            'nächsten monat' => $today->startOfMonth()->addMonth()->format('Y-m'),
            'nächster monat' => $today->startOfMonth()->addMonth()->format('Y-m'),
            'letzten monat' => $today->startOfMonth()->subMonth()->format('Y-m'),
            'vorigen monat' => $today->startOfMonth()->subMonth()->format('Y-m'),
        ];
        if (isset($simple[$said])) {
            return $simple[$said];
        }
        $months = implode('|', array_keys(self::MONTHS));
        $year = fn (?string $y, int $month) => $y !== null && $y !== '' ? (int) $y : ($month < $today->month ? $today->year + 1 : $today->year);
        if (preg_match('/^('.$months.')(?:\s+(\d{4}))?$/u', $said, $m)) {
            $month = self::MONTHS[$m[1]];

            return sprintf('%04d-%02d', $year($m[2] ?? null, $month), $month);
        }
        if (preg_match('/^(\d{1,2})\.?\s*('.$months.')(?:\s+(\d{4}))?$/u', $said, $m)
            || preg_match('/^(\d{1,2})[.\s]+(\d{1,2})(?:[.\s]+(\d{4}))?\.?$/u', $said, $m)) { // „3.1.2027“ (the dots may be spaces by now)
            $month = is_numeric($m[2]) ? (int) $m[2] : self::MONTHS[$m[2]];
            $y = $year($m[3] ?? null, $month);

            return checkdate($month, (int) $m[1], $y) ? sprintf('%04d-%02d-%02d', $y, $month, (int) $m[1]) : null;
        }

        return null;
    }

    /** "2026-12" → "Dezember 2026", "2026-12-24" → "24.12.2026". */
    public static function calendarLabel(string $when): string
    {
        if (strlen($when) === 7) {
            $name = array_search((int) substr($when, 5, 2), self::MONTHS, true);

            return $name !== false ? mb_convert_case($name, MB_CASE_TITLE).' '.substr($when, 0, 4) : $when;
        }

        return substr($when, 8, 2).'.'.substr($when, 5, 2).'.'.substr($when, 0, 4);
    }

    /** @return array<string, mixed> */
    private function ok(string $message, string $action, ?string $type = null, ?int $id = null, ?string $text = null): array
    {
        return $this->result(true, $message, ['action' => $action, 'type' => $type, 'target_id' => $id, 'text' => $text]);
    }

    /** @return array<string, mixed> */
    private function fail(string $message): array
    {
        return $this->result(false, $message);
    }

    /**
     * @param  array<string, mixed>  $perform
     * @return array<string, mixed>
     */
    private function perform(array $perform, string $message, bool $confirm = false): array
    {
        return $confirm
            ? $this->result(true, $message, perform: $perform, confirm: $message)
            : $this->result(true, $message, perform: $perform);
    }

    /**
     * @param  list<array<string, mixed>>  $choices
     * @return array<string, mixed>
     */
    private function choices(array $choices): array
    {
        return $this->result(false, 'Mehrere passen – welche meinst du? (z. B. „die erste“)', choices: $choices);
    }

    /**
     * @param  array{type: string, id: int, name: string, parent: int|null}  $match
     * @param  array<string, mixed>  $action  command, or perform (+ confirm)
     * @return array<string, mixed>
     */
    private function choice(array $match, array $action): array
    {
        return [
            'label' => $match['name'],
            'detail' => $this->label($match['type']).' · '.$this->path($match),
            'command' => $action['command'] ?? null,
            'perform' => $action['perform'] ?? null,
            'confirm' => $action['confirm'] ?? null,
        ];
    }
}
