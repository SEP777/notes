<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Download, FileUp, Upload } from '@lucide/vue';
import { computed, ref } from 'vue';
import TransferController from '@/actions/App/Http/Controllers/Transfer/TransferController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { buildFolderTree, flattenFolderTree } from '@/lib/folders';
import { index as transferIndex } from '@/routes/transfer';

const props = defineProps<{
    counts: { folders: number; notes: number; boards: number };
    /** Preselected target folder (from a folder's menu). */
    target: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Import & Export', href: transferIndex() }],
    },
});

const page = usePage();
const folderOptions = computed(() =>
    flattenFolderTree(buildFolderTree(page.props.folders ?? [])),
);

const form = useForm<{ file: File | null; folder_id: number | null }>({
    file: null,
    folder_id: props.target,
});
const fileInput = ref<HTMLInputElement | null>(null);

function pick(event: Event) {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.clearErrors();
}

function submit() {
    form.submit(TransferController.import(), {
        forceFormData: true,
        onSuccess: () => {
            form.reset('file');
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

const exportUrl = TransferController.export.url();
</script>

<template>
    <Head title="Import & Export" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Import & Export"
            description="Notizen, Ordner und Pinwände als Datei sichern oder aus einer Datei übernehmen."
            help="import-export"
        />

        <section class="grid gap-3 rounded-xl border p-4">
            <h2 class="flex items-center gap-2 font-semibold">
                <Download class="size-5 text-amber-600 dark:text-amber-400" />
                Exportieren
            </h2>
            <p class="text-sm text-muted-foreground">
                Lädt alles als eine Datei herunter:
                {{ counts.folders }} Ordner, {{ counts.notes }} Notizen,
                {{ counts.boards }} Pinwände – mit Farben, Formatierung,
                Anordnung und Fäden. Haben Notizen Fotos oder Dateien, kommt
                alles als ZIP. Einzelne Ordner exportierst du im Ordner über „…“
                → „Ordner exportieren“.
            </p>
            <div>
                <Button as-child size="lg">
                    <a :href="exportUrl" download>
                        <Download />
                        Alles exportieren
                    </a>
                </Button>
            </div>
        </section>

        <section class="grid gap-4 rounded-xl border p-4">
            <h2 class="flex items-center gap-2 font-semibold">
                <Upload class="size-5 text-amber-600 dark:text-amber-400" />
                Importieren
            </h2>
            <p class="text-sm text-muted-foreground">
                Übernimmt eine Exportdatei von Notes. Alles wird
                <strong class="text-foreground">neu angelegt</strong>,
                bestehende Notizen und Ordner bleiben unverändert. Ist die Datei
                fehlerhaft, wird gar nichts importiert.
            </p>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="import-file">Datei (.json oder .zip)</Label>
                    <label
                        for="import-file"
                        class="flex min-h-14 cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 text-sm focus-within:ring-2 focus-within:ring-ring hover:bg-accent"
                    >
                        <FileUp class="size-5 shrink-0 text-muted-foreground" />
                        <span class="min-w-0 truncate">
                            {{
                                form.file ? form.file.name : 'Datei auswählen …'
                            }}
                        </span>
                        <input
                            id="import-file"
                            ref="fileInput"
                            type="file"
                            accept=".json,.zip,application/json,application/zip"
                            class="sr-only"
                            @change="pick"
                        />
                    </label>
                    <InputError :message="form.errors.file" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="import-target">Importieren nach</Label>
                    <select
                        id="import-target"
                        v-model="form.folder_id"
                        class="h-11 rounded-md border bg-background px-3 text-base md:h-9 md:text-sm"
                    >
                        <option :value="null">Ganz oben (ohne Ordner)</option>
                        <option
                            v-for="option in folderOptions"
                            :key="option.id"
                            :value="option.id"
                        >
                            {{ '  '.repeat(option.depth) }}{{ option.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.folder_id" />
                </div>

                <div>
                    <Button
                        type="submit"
                        size="lg"
                        :disabled="!form.file || form.processing"
                    >
                        <Spinner v-if="form.processing" />
                        <Upload v-else />
                        Importieren
                    </Button>
                </div>
            </form>
        </section>
    </div>
</template>
