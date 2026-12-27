<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ListTodo, Pencil, Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/task-templates';
import type { TaskTemplate } from '@/types';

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

defineProps<{
    // The user's task templates, in alphabetical order.
    taskTemplates: TaskTemplate[];
}>();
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

        <div
            v-if="!taskTemplates.length"
            class="flex flex-col items-center gap-4 rounded-xl border border-dashed p-10 text-center"
            data-test="no-task-templates"
        >
            <ListTodo
                class="text-muted-foreground size-10"
                aria-hidden="true"
            />
            <div class="space-y-1">
                <p class="font-medium">You have no task templates yet</p>
                <p class="text-muted-foreground text-sm">
                    Create your first one for a task you do often.
                </p>
            </div>
            <Button as-child>
                <Link
                    :href="create()"
                    data-test="create-first-task-template-link"
                >
                    <Plus />
                    Create a template
                </Link>
            </Button>
        </div>

        <ul v-else class="space-y-3" data-test="task-templates">
            <li
                v-for="taskTemplate in taskTemplates"
                :key="taskTemplate.id"
                class="flex items-start gap-4 rounded-lg border px-4 py-3"
            >
                <div class="min-w-0 flex-1 space-y-1 wrap-anywhere">
                    <p class="font-medium">{{ taskTemplate.name }}</p>
                    <p
                        v-if="taskTemplate.description"
                        class="text-muted-foreground text-sm whitespace-pre-line"
                    >
                        {{ taskTemplate.description }}
                    </p>
                </div>
                <div class="-my-1 -mr-2 flex shrink-0">
                    <Button variant="ghost" size="sm" as-child>
                        <Link
                            :href="edit(taskTemplate.id)"
                            :aria-label="`Edit ${taskTemplate.name}`"
                            data-test="edit-task-template-link"
                        >
                            <Pencil />
                            <span class="hidden sm:inline">Edit</span>
                        </Link>
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
