<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Inbox } from '@lucide/vue';
import ShareController from '@/actions/App/Http/Controllers/Notes/ShareController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/share';

defineProps<{ title: string; text: string }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'In den Eingang', href: show() }] },
});
</script>

<template>
    <Head title="In den Eingang" />

    <div class="mx-auto grid w-full max-w-2xl gap-6 p-4">
        <Heading
            title="In den Eingang"
            help="notizen"
            description="Wird als neue Notiz im Ordner „Eingang“ gespeichert. Du kannst vorher noch etwas ändern."
        />

        <Form
            v-bind="ShareController.store.form()"
            v-slot="{ errors, processing }"
            class="grid gap-4"
        >
            <div class="grid gap-2">
                <Label for="share-title">Titel (optional)</Label>
                <Input
                    id="share-title"
                    name="title"
                    :default-value="title"
                    maxlength="255"
                    class="h-11 text-base"
                />
                <InputError :message="errors.title" />
            </div>
            <div class="grid gap-2">
                <Label for="share-text">Text</Label>
                <textarea
                    id="share-text"
                    name="text"
                    rows="8"
                    :value="text"
                    :autofocus="!text"
                    placeholder="Was möchtest du festhalten?"
                    class="min-h-40 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                />
                <InputError :message="errors.text" />
            </div>
            <Button
                type="submit"
                class="h-11 justify-self-start px-5"
                :disabled="processing"
                data-action="share-save"
            >
                <Inbox class="size-4" />
                Im Eingang speichern
            </Button>
        </Form>
    </div>
</template>
