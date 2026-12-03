<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AddonController from '@/actions/App/Http/Controllers/Settings/AddonController';
import Heading from '@/components/Heading.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { show } from '@/routes/addons';

type Addon = {
    id: string;
    name: string;
    description: string;
    permissions: string[];
    enabled: boolean;
};

defineProps<{ addons: Addon[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Erweiterungen', href: show() }] },
});

const saving = ref<string | null>(null);

function toggle(addon: Addon, enabled: boolean) {
    router.patch(
        AddonController.update.url(addon.id),
        { enabled },
        {
            preserveScroll: true,
            onStart: () => (saving.value = addon.id),
            onFinish: () => (saving.value = null),
        },
    );
}
</script>

<template>
    <Head title="Erweiterungen" />

    <div class="space-y-8">
        <Heading
            variant="small"
            title="Erweiterungen"
            description="Zusätzliche Funktionen, die dein Admin installiert hat. Schalte ein, was du nutzen möchtest – nur für dich."
            help="konto-und-sicherheit"
        />

        <p
            v-if="addons.length === 0"
            class="rounded-xl border p-4 text-sm text-muted-foreground"
            data-addons-empty
        >
            Noch keine Erweiterungen verfügbar.
        </p>

        <div v-else class="divide-y overflow-hidden rounded-xl border">
            <label
                v-for="addon in addons"
                :key="addon.id"
                class="flex min-h-14 cursor-pointer items-start gap-3 px-4 py-3"
                :data-addon="addon.id"
            >
                <Checkbox
                    class="mt-0.5 size-5"
                    :model-value="addon.enabled"
                    :disabled="saving === addon.id"
                    @update:model-value="
                        (value) => toggle(addon, value === true)
                    "
                />
                <span class="grid gap-0.5">
                    <span class="text-sm font-medium">{{ addon.name }}</span>
                    <span
                        v-if="addon.description"
                        class="text-xs text-muted-foreground"
                        >{{ addon.description }}</span
                    >
                    <span
                        v-if="addon.permissions.length"
                        class="text-xs text-muted-foreground"
                        >Darf: {{ addon.permissions.join(', ') }}</span
                    >
                </span>
            </label>
        </div>
    </div>
</template>
