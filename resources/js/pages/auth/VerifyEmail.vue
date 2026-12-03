<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'E-Mail bestätigen',
        description:
            'Bitte bestätige deine E-Mail-Adresse über den Link, den wir dir gerade geschickt haben.',
    },
});

defineProps<{
    status?: string;
    mailFailed?: boolean;
}>();
</script>

<template>
    <Head title="E-Mail bestätigen" />

    <div
        v-if="mailFailed"
        role="alert"
        class="mb-4 text-center text-sm font-medium text-red-600 dark:text-red-400"
    >
        Die Bestätigungs-Mail konnte gerade nicht gesendet werden. Bitte
        versuche es in ein paar Minuten erneut.
    </div>

    <div
        v-else-if="status === 'verification-link-invalid'"
        role="alert"
        class="mb-4 text-center text-sm font-medium text-red-600 dark:text-red-400"
    >
        Dieser Bestätigungslink ist abgelaufen oder veraltet. Fordere unten
        einen neuen an.
    </div>

    <div
        v-else-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        Wir haben dir einen neuen Bestätigungslink geschickt.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Bestätigungs-Mail erneut senden
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Abmelden
        </TextLink>
    </Form>
</template>
