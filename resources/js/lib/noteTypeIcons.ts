import {
    CalendarClock,
    FolderKanban,
    Mail,
    Shapes,
    SquareCheckBig,
    UserRound,
} from '@lucide/vue';
import type { Component } from 'vue';

/** Small symbol per note type (App\Support\NoteTypes). */
export const TYPE_ICONS: Record<string, Component> = {
    person: UserRound,
    event: CalendarClock,
    email: Mail,
    task: SquareCheckBig,
    project: FolderKanban,
};

/** Symbol of a type; own and addon types without one get a generic shape. */
export const typeIcon = (type: string): Component => TYPE_ICONS[type] ?? Shapes;
