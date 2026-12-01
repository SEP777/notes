<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateFolder;
use App\Mcp\Tools\CreateNote;
use App\Mcp\Tools\DeleteFolder;
use App\Mcp\Tools\DeleteNote;
use App\Mcp\Tools\GetBoard;
use App\Mcp\Tools\GetNote;
use App\Mcp\Tools\LinkNotes;
use App\Mcp\Tools\ListBoards;
use App\Mcp\Tools\ListFolders;
use App\Mcp\Tools\ListNotes;
use App\Mcp\Tools\SearchNotes;
use App\Mcp\Tools\ShowInApp;
use App\Mcp\Tools\UpdateFolder;
use App\Mcp\Tools\UpdateNote;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Notes')]
#[Version('1.2.0')]
#[Instructions(<<<'TXT'
    Zugriff auf die persönlichen Notizen der Person aus der App „Notes“.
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

    Ändern (`create-note`, `update-note`, `create-folder`, `update-folder`, `link-notes`) und
    Löschen (`delete-note`, `delete-folder`) gehen nur, wenn die Person es in Notes
    eingeschaltet hat – sonst kommt eine Fehlermeldung mit dem Weg dorthin. Ändere
    nur, worum die Person gebeten hat; vor dem Ersetzen eines Textes die Notiz lesen,
    vor dem Löschen nachfragen.

    Mit `show-in-app` öffnest oder zeigst du etwas in der gerade geöffneten
    Notes-App der Person (z. B. „Zeig mir den Ordner Technik“ – in der Galaxie
    fliegt die Ansicht dorthin). Die nötige ID vorher per Suche oder Liste holen.
    TXT)]
class NotesServer extends Server
{
    /** @var array<int, class-string<Server\Tool>> */
    protected array $tools = [
        SearchNotes::class,
        GetNote::class,
        ListFolders::class,
        ListNotes::class,
        ListBoards::class,
        GetBoard::class,
        ShowInApp::class,
        CreateNote::class,
        UpdateNote::class,
        DeleteNote::class,
        CreateFolder::class,
        UpdateFolder::class,
        DeleteFolder::class,
        LinkNotes::class,
    ];
}
