<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/daily-lists';

// Only shown to a user with no lists. Anyone else is taken to their current one.
defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Daily Lists',
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Daily Lists" />

    <h1 class="sr-only">Daily Lists</h1>

    <div class="mx-auto w-full max-w-3xl p-4">
        <Heading
            title="Daily Lists"
            description="A list for each day, to tick off as you go"
        />

        <div
            class="flex flex-col items-center gap-4 rounded-xl border border-dashed p-10 text-center"
            data-test="no-daily-lists"
        >
            <CalendarCheck
                class="text-muted-foreground size-10"
                aria-hidden="true"
            />
            <div class="space-y-1">
                <p class="font-medium">You have no daily lists yet</p>
                <p class="text-muted-foreground text-sm">
                    Start your first one for today. It stays open until you
                    start the next, even after midnight.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()" data-test="start-first-daily-list-link">
                    <Plus />
                    Start a list
                </Link>
            </Button>
        </div>
    </div>
</template>
