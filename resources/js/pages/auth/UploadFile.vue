<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ACCEPT } from '@/lib/attachments';

// One-time upload link from Claude: a plain multipart form to the signed URL.
defineProps<{ noteTitle: string; action: string; used: boolean }>();

defineOptions({
    layout: {
        title: 'Datei hochladen',
        description: 'Claude hat dir diesen Link für eine Notiz gegeben.',
    },
});

const errors = usePage().props.errors as Record<string, string>;
const sending = ref(false);
</script>

<template>
    <Head title="Datei hochladen" />

    <p v-if="used" class="text-center text-sm text-muted-foreground">
        Dieser Link wurde schon benutzt. Bitte Claude um einen neuen.
    </p>
    <form
        v-else
        :action="action"
        method="post"
        enctype="multipart/form-data"
        class="space-y-6"
        @submit="sending = true"
    >
        <p class="text-center text-sm">
            Die Datei kommt unten in die Notiz
            <strong>{{ noteTitle }}</strong
            >.
        </p>
        <div class="grid gap-2">
            <input
                type="file"
                name="file"
                required
                :accept="ACCEPT"
                aria-label="Datei auswählen"
                class="block min-h-11 w-full rounded-md border bg-background px-3 py-2 text-base file:mr-3 file:rounded file:border-0 file:bg-muted file:px-3 file:py-1.5"
            />
            <InputError :message="errors.file" />
        </div>
        <Button type="submit" class="h-11 w-full" :disabled="sending">
            <Spinner v-if="sending" />
            Hochladen
        </Button>
    </form>
</template>
