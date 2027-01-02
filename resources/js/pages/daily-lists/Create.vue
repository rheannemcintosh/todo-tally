<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import DailyListController from '@/actions/App/Http/Controllers/DailyListController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { nextFreeDate } from '@/lib/dates';
import { create, index } from '@/routes/daily-lists';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Daily Lists',
                href: index(),
            },
            {
                title: 'Start a list',
                href: create(),
            },
        ],
    },
});

const props = defineProps<{
    // The dates from yesterday onwards that already have a list.
    takenDates: string[];
}>();

const date = ref(nextFreeDate(props.takenDates));
</script>

<template>
    <Head title="Start a list" />

    <h1 class="sr-only">Start a list</h1>

    <div class="mx-auto w-full max-w-3xl p-4">
        <Heading
            title="Start a list"
            description="It stays open until you start the next one, even after midnight"
        />

        <Form
            v-bind="DailyListController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="date">Date</Label>
                <Input
                    id="date"
                    v-model="date"
                    name="date"
                    type="date"
                    class="w-fit dark:[color-scheme:dark]"
                    :aria-invalid="errors.date ? true : undefined"
                    :aria-describedby="errors.date ? 'date-error' : undefined"
                />
                <div id="date-error" role="alert">
                    <InputError :message="errors.date" />
                    <Link
                        v-if="errors.existing_list_url"
                        :href="errors.existing_list_url"
                        class="text-sm underline underline-offset-4"
                        data-test="existing-daily-list-link"
                    >
                        Open that list
                    </Link>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="start-daily-list-button"
                >
                    Start list
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="index()" data-test="cancel-daily-list-link">
                        Cancel
                    </Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
