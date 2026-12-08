<?php

namespace App\Mcp\Servers;

use App\Addons\Addons;
use App\Mcp\NotesKnowledge;
use App\Mcp\Tools\AttachFile;
use App\Mcp\Tools\ClaudeContext;
use App\Mcp\Tools\CreateFolder;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\DeleteFolder;
use App\Mcp\Tools\DeleteNote;
use App\Mcp\Tools\GetBoard;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\LinkNotes;
use App\Mcp\Tools\ListBoards;
use App\Mcp\Tools\ListEvents;
use App\Mcp\Tools\ListFolders;
use App\Mcp\Tools\ListNotes;
use App\Mcp\Tools\ReadFile;
use App\Mcp\Tools\SearchNotes;
use App\Mcp\Tools\ShowInApp;
use App\Mcp\Tools\UpdateFolder;
use App\Mcp\Tools\UpdateNote;
use App\Models\User;
use App\Support\Calendar;
use App\Support\NoteTypes;
use App\Support\Registry;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;

#[Name('Notes')]
#[Version('1.3.0')]
#[Instructions(<<<'TXT'
    Zugriff auf die persönlichen Notizen der Person aus der App „Notes“.

    WICHTIG – der Claude-Ordner: Er enthält die festen Anweisungen der Person an
    dich (Regeln, was Begriffe und Wünsche bedeuten, Formate, was du über sie
    wissen sollst) – so wie eine CLAUDE.md. Sein aktueller Inhalt steht unten.
    Halte dich in jedem Chat daran, auch wenn die Person ihn nicht erwähnt. Ist
    er nicht unten zu sehen oder könnte er sich geändert haben, lies ihn mit
    `claude-context`. Sagt die Person „merk dir …“ oder legt fest, wie etwas
    gemeint ist, schreib es als Notiz in den passenden Unterordner des
    Claude-Ordners (braucht die Erlaubnis zum Ändern).
    Die Notizen sind auf Deutsch, in Ordnern und Unterordnern sortiert; Pinwände
    verbinden Notizen mit Fäden (Zusammenhänge). Jedes Konto hat genau eine feste
    „Galaxie-Pinwand“ (ganz oben, enthält alle Notizen, nicht löschbar): ihre
    Fäden sind die Verbindungen in der Galaxie-Ansicht (violett), Fäden anderer
    Pinwände sind rot. Sagt die Person „in der Galaxie verbinden“ oder „auf der
    Galaxie-Pinwand“, ist diese Pinwand gemeint.
    Im Notiztext steht `[[Titel]]` für einen Verweis auf eine andere Notiz; schreibst
    du selbst `[[Titel]]` (exakter Titel einer vorhandenen Notiz), wird daraus ein
    Verweis und ein violetter Faden in der Galaxie. Verweise beim Ändern erhalten.
    Checklisten: Zeilen `- [ ] offen` und `- [x] erledigt` (lesen und schreiben).
    Eine Zeile `📎 [Datei 12: Name]` ist ein Foto oder eine Datei in der Notiz. Ihren
    Inhalt liest du mit `read-file` (id = 12): Text, Tabellen und PDFs als Text,
    Fotos als Bild. Lies eine Datei, wenn die Frage ihren Inhalt braucht. Beim Ersetzen eines Textes diese Zeilen unverändert lassen,
    sonst verschwindet die Datei aus der Notiz.
    Markdown-Blöcke: Zeilen zwischen `:::markdown` und `:::` sind Markdown-Quelltext
    und werden in Notes gerendert (Überschriften, Listen, Tabellen, Code, Links) –
    gut für strukturierte Teile. Beim Ändern die Zäune und den Quelltext erhalten.
    Mit `markdown: true` bei create-note/update-note wird der ganze Text ein Block.
    Notizen verbinden: `link-notes`. Ohne Angabe wählt Notes die nächstliegende
    Pinwand in einem Ordner, auf der beide liegen, sonst die Galaxie-Pinwand.
    Sagt die Person „in der Galaxie“ / „auf der Galaxie-Pinwand“, immer
    board="galaxy"; nennt sie eine Pinwand, deren ID.

    So gehst du vor:
    - Für eine Frage zuerst `search-notes` mit Stichworten, dann die passenden
      Notizen mit `get-note` vollständig lesen.
    - Für einen Überblick `list-folders`, dann `list-notes` für einen Ordner.
    - `get-board` zeigt, welche Notizen auf einer Pinwand verbunden sind.

    Antworte auf Grundlage der Notizen und sage dazu, aus welcher Notiz eine Angabe
    stammt. Steht etwas nicht in den Notizen, sag das, statt es zu erfinden.

    Dateien (Bilder, PDFs, Office-Dokumente, CSV, Text) legst du mit `attach-file`
    in eine Notiz: am besten per öffentlichem Link (`url`), Text-Dateien per
    `text`, kleine Dateien per `base64`. Sie erscheinen unten in der Notiz.

    Ändern (`create-note`, `update-note`, `attach-file`, `create-folder`, `update-folder`, `link-notes`) und
    Löschen (`delete-note`, `delete-folder`) gehen nur, wenn die Person es in Notes
    eingeschaltet hat – sonst kommt eine Fehlermeldung mit dem Weg dorthin. Ändere
    nur, worum die Person gebeten hat; vor dem Ersetzen eines Textes die Notiz lesen,
    vor dem Löschen nachfragen.

    Notizen mit Typ: „Ordner sagen wo, Eigenschaften sagen was.“ Eine Notiz kann
    eine Person (person), ein Termin (event), eine Aufgabe (task) oder ein
    Projekt (project) sein und hat dann Eigenschaften (create-note/update-note
    mit type und properties; get-note zeigt sie, auch als JSON). Dazu kommen
    Systemtypen des Admins (s3) und eigene Typen der Person (u12); Felder mit
    x_ hat der Admin ergänzt. Die Typen und Felder stehen unten – nur die dort
    genannten gibt es für diese Person. Beziehungen wie Freund oder
    Arbeitskollege sind Eigenschaften, keine Ordner.

    Personen: Nennt die Person jemanden namentlich, such zuerst mit
    search-notes (type=person, query=Name). Gibt es ihn, ergänze die Person-Notiz
    mit update-note (properties werden ergänzt) statt eine zweite anzulegen.
    Gibt es ihn nicht und soll er festgehalten werden, frag kurz nach der
    Beziehung (Familie, Freund, Arbeitskollege, Bekannter, Dienstleister –
    mehrere möglich) und lege dann eine Person-Notiz an (title = Name,
    type=person) – in einen Ordner für Personen, wenn es einen gibt, sonst frag.
    Was die Person über jemanden erzählt (Alter → Geburtstag nur, wenn genau
    bekannt; Vorlieben, Arbeitgeber), gehört in die Eigenschaften.

    Termine: Notizen vom Typ event mit start/end (JJJJ-MM-TTTHH:MM, Ortszeit).
    Ganztägig: start (und end = letzter Tag) nur als Datum JJJJ-MM-TT.
    „Trag mir … ein“: create-note mit title, type=event und properties – ohne
    Ende eine Stunde ansetzen, Teilnehmer als Personen-Notiz-IDs. „Was habe
    ich …?“: list-events. Der Kalender in Notes zeigt alle Termine; „Zeig mir
    meine Termine (am …)“: show-in-app mit type="calendar" und optional
    text = Monat (2026-12) oder Tag (2026-12-24).

    Mit `show-in-app` öffnest oder zeigst du etwas in der gerade geöffneten
    Notes-App der Person (z. B. „Zeig mir den Ordner Technik“ – in der Galaxie
    fliegt die Ansicht dorthin). Die nötige ID vorher per Suche oder Liste holen.
    TXT)]
class NotesServer extends Server
{
    /** @var array<int, class-string<Server\Tool>> */
    protected array $tools = [
        ClaudeContext::class,
        SearchNotes::class,
        GetNote::class,
        ListFolders::class,
        ListNotes::class,
        ListBoards::class,
        GetBoard::class,
        ListEvents::class,
        ShowInApp::class,
        CreateNote::class,
        UpdateNote::class,
        AttachFile::class,
        ReadFile::class,
        DeleteNote::class,
        CreateFolder::class,
        UpdateFolder::class,
        DeleteFolder::class,
        LinkNotes::class,
    ];

    /** Further tools, e.g. from an addon; each must check the user's rights itself (see WriteTool). */
    public static function register(string $tool): void
    {
        Registry::add('mcp-tools', $tool, $tool);
    }

    protected function boot(): void
    {
        /** @var array<string, class-string<Server\Tool>> $added */
        $added = Registry::get('mcp-tools');
        $user = auth()->user();
        $addons = app(Addons::class);
        $mine = array_filter($added, fn (string $tool) => $addons->allows($user instanceof User ? $user : null, Registry::owner('mcp-tools', $tool)));
        $this->tools = array_values(array_unique([...$this->tools, ...array_values($mine)]));
    }

    /**
     * The instructions carry the current Claude folder, so Claude knows the
     * person's rules in every chat without being told. The folder is made
     * (or taken over) on the first request after connecting.
     */
    public function createContext(): ServerContext
    {
        $context = parent::createContext();
        $user = auth()->user();
        if ($user instanceof User) {
            $context->instructions .= "\n\n## Typen und Felder\n\n".NoteTypes::describe($user)
                ."\nHeute ist ".Calendar::germanDay(now()->toDateString(), long: true).'.'
                ."\n\n## Inhalt des Claude-Ordners\n\n"
                .(new NotesKnowledge($user))->claudeContext(12000);
        }

        return $context;
    }
}
