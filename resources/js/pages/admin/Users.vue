<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MoreVertical, Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { system, users as usersRoute } from '@/routes/admin';

interface Account {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    is_admin: boolean;
    can_create_types: boolean;
    created_at: string | null;
    last_seen: string | null;
    notes: number;
    me: boolean;
    can_demote: boolean;
    can_delete: boolean;
}

const props = defineProps<{ q: string; users: Account[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'System', href: system() },
            { title: 'Benutzer', href: usersRoute() },
        ],
    },
});

const query = ref(props.q);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(query, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const q = value.trim();
        if (q !== props.q) {
            router.get(usersRoute(), q ? { q } : {}, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            });
        }
    }, 300);
});

const busy = ref(false);
const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

const verify = (u: Account) =>
    router.patch(UserController.verify.url(u.id), {}, options);
const resetPassword = (u: Account) =>
    router.post(UserController.passwordReset.url(u.id), {}, options);
const setAdmin = (u: Account, admin: boolean) =>
    router.patch(UserController.admin.url(u.id), { admin }, options);
const setTypes = (u: Account, allowed: boolean) =>
    router.patch(UserController.types.url(u.id), { allowed }, options);

const deleting = ref<Account | null>(null);
const deleteOpen = ref(false);
function askDelete(u: Account) {
    deleting.value = u;
    deleteOpen.value = true;
}
function confirmDelete() {
    if (!deleting.value) {
        return;
    }
    router.delete(UserController.destroy.url(deleting.value.id), {
        ...options,
        onSuccess: () => (deleteOpen.value = false),
    });
}

const date = (iso: string | null) =>
    iso ? new Date(iso).toLocaleDateString('de-DE') : '–';
const dateTime = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('de-DE', {
              dateStyle: 'short',
              timeStyle: 'short',
          })
        : '–';
</script>

<template>
    <Head title="Benutzer" />

    <div class="mx-auto grid w-full max-w-3xl gap-6 p-4">
        <Heading
            title="Benutzer"
            help="administration"
            description="Alle Konten auf diesem Server. Notizinhalte siehst du hier nicht."
        />

        <label class="relative block">
            <span class="sr-only">Benutzer suchen</span>
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="query"
                type="search"
                placeholder="Name oder E-Mail suchen"
                class="h-11 pl-9 text-base"
                data-user-search
            />
        </label>

        <p v-if="users.length === 0" class="text-sm text-muted-foreground">
            Keine Konten gefunden.
        </p>

        <ul class="grid gap-2">
            <li
                v-for="u in users"
                :key="u.id"
                class="flex items-start gap-3 rounded-xl border p-4"
                :data-user="u.id"
            >
                <div class="grid min-w-0 flex-1 gap-1 text-sm">
                    <p class="flex flex-wrap items-center gap-2 font-semibold">
                        <span class="truncate">{{ u.name }}</span>
                        <span
                            v-if="u.me"
                            class="rounded bg-muted px-1.5 py-0.5 text-xs font-normal"
                            >du</span
                        >
                        <span
                            v-if="u.is_admin"
                            class="rounded bg-amber-100 px-1.5 py-0.5 text-xs font-normal text-amber-900 dark:bg-amber-900/40 dark:text-amber-100"
                            >Admin</span
                        >
                    </p>
                    <p class="truncate text-muted-foreground">
                        {{ u.email }}
                        <span
                            :class="
                                u.verified
                                    ? 'text-green-700 dark:text-green-400'
                                    : 'text-red-700 dark:text-red-400'
                            "
                            >·
                            {{
                                u.verified ? 'bestätigt' : 'nicht bestätigt'
                            }}</span
                        >
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ u.notes }}
                        {{ u.notes === 1 ? 'Notiz' : 'Notizen' }} · angelegt
                        {{ date(u.created_at) }} · zuletzt aktiv
                        {{ dateTime(u.last_seen) }}
                    </p>
                </div>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-11 shrink-0"
                            :aria-label="`Aktionen für ${u.name}`"
                            :disabled="busy"
                        >
                            <MoreVertical />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        <DropdownMenuItem
                            v-if="!u.verified"
                            data-action="verify"
                            @select="verify(u)"
                            >E-Mail als bestätigt markieren</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            data-action="password-reset"
                            @select="resetPassword(u)"
                            >Mail zum Passwort-Zurücksetzen</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            v-if="!u.is_admin"
                            data-action="make-admin"
                            @select="setAdmin(u, true)"
                            >Zum Admin machen</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            v-else-if="u.can_demote"
                            data-action="remove-admin"
                            @select="setAdmin(u, false)"
                            >Admin-Rechte entziehen</DropdownMenuItem
                        >
                        <DropdownMenuItem
                            data-action="toggle-types"
                            @select="setTypes(u, !u.can_create_types)"
                            >{{
                                u.can_create_types
                                    ? 'Eigene Typen sperren'
                                    : 'Eigene Typen erlauben'
                            }}</DropdownMenuItem
                        >
                        <template v-if="u.can_delete">
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                class="text-red-600 dark:text-red-400"
                                data-action="delete"
                                @select="askDelete(u)"
                                >Konto löschen …</DropdownMenuItem
                            >
                        </template>
                    </DropdownMenuContent>
                </DropdownMenu>
            </li>
        </ul>

        <ConfirmDialog
            v-model:open="deleteOpen"
            title="Konto löschen?"
            :description="`${deleting?.name} (${deleting?.email}) wird mit allen Notizen, Ordnern, Pinwänden und Dateien endgültig gelöscht.`"
            confirm-label="Endgültig löschen"
            :processing="busy"
            @confirm="confirmDelete"
        />
    </div>
</template>
