<script setup lang="ts">
import type { Task } from '@/types';

// The tasks on a daily list, in the order they are given.
defineProps<{
    tasks: Task[];
}>();
</script>

<template>
    <p
        v-if="!tasks.length"
        class="text-muted-foreground rounded-xl border border-dashed p-10 text-center text-sm"
        data-test="no-tasks"
    >
        There are no tasks on this list.
    </p>

    <ul v-else class="space-y-3" data-test="tasks">
        <li
            v-for="task in tasks"
            :key="task.id"
            class="flex items-start gap-4 rounded-lg border px-4 py-3"
        >
            <div class="min-w-0 flex-1 space-y-1 wrap-anywhere">
                <p class="font-medium">{{ task.name }}</p>
                <p
                    v-if="task.description"
                    class="text-muted-foreground text-sm whitespace-pre-line"
                >
                    {{ task.description }}
                </p>
            </div>
        </li>
    </ul>
</template>
