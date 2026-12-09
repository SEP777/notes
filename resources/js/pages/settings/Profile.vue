<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profil',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{ newsletter: boolean }>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const savingNewsletter = ref(false);
const setNewsletter = (on: boolean) =>
    router.patch(
        ProfileController.newsletter.url(),
        { newsletter: on },
        {
            preserveScroll: true,
            onStart: () => (savingNewsletter.value = true),
            onFinish: () => (savingNewsletter.value = false),
        },
    );
</script>

<template>
    <Head title="Profil" />

    <h1 class="sr-only">Profil</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profil"
            description="Name und E-Mail-Adresse ändern"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Vor- und Nachname"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">E-Mail-Adresse</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="E-Mail-Adresse"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Deine E-Mail-Adresse ist noch nicht bestätigt.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Bestätigungs-Mail erneut senden.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Wir haben dir einen neuen Bestätigungslink geschickt.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Speichern</Button
                >
            </div>
        </Form>
    </div>

    <section class="flex flex-col space-y-4">
        <Heading
            variant="small"
            title="Newsletter"
            description="Kurze Mail, wenn es in Notes etwas Neues gibt"
        />
        <label
            class="flex min-h-11 cursor-pointer items-start gap-3"
            data-newsletter
        >
            <Checkbox
                class="mt-0.5 size-5"
                :model-value="props.newsletter"
                :disabled="savingNewsletter"
                @update:model-value="(value) => setNewsletter(value === true)"
            />
            <span class="text-sm"
                >Update-Newsletter bekommen (höchstens einmal pro Woche)</span
            >
        </label>
    </section>

    <DeleteUser />
</template>
