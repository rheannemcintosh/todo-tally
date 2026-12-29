<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/task-templates';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Task Templates',
                href: index(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Task Templates" />

    <h1 class="sr-only">Task Templates</h1>

    <div class="mx-auto w-full max-w-3xl p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                title="Task Templates"
                description="Tasks you do often, saved so you only write them out once"
            />
            <Button as-child>
                <Link :href="create()" data-test="new-task-template-link">
                    <Plus />
                    New template
                </Link>
            </Button>
        </div>
    </div>
</template>
