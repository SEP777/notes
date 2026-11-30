<?php

declare(strict_types=1);

use App\Models\Note;

it('takes the first non-empty line as title', function () {
    expect(Note::titleFrom("\n  \n  Einkauf  \nMilch"))->toBe('Einkauf')
        ->and(Note::titleFrom(''))->toBe('')
        ->and(Note::titleFrom("Zeile\r\nzwei"))->toBe('Zeile');
});

it('shortens very long titles', function () {
    expect(mb_strlen(Note::titleFrom(str_repeat('a', 500))))->toBe(198);
});
