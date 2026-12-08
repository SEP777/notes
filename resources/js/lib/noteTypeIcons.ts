import {
    CalendarClock,
    FolderKanban,
    Mail,
    SquareCheckBig,
    UserRound,
} from '@lucide/vue';
import type { Component } from 'vue';

/** Small symbol per note type (App\Support\NoteTypes); unknown types have none. */
export const TYPE_ICONS: Record<string, Component> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
    task: SquareCheckBig,
    project: FolderKanban,
};
