<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { destroy } from '@/routes/tasks';
import type { Task } from '@/types';

// The tasks on a daily list, in the order they are given.
const props = defineProps<{
    tasks: Task[];
}>();

const removing = ref(false);
// Read out by screen readers, as the row only disappears.
const removedMessage = ref('');

function removeTask(task: Task, event: MouseEvent): void {
    // The next row moves up into the gap, so the second click of a double click
    // would remove that one too.
    if (removing.value || event.detail > 1) {
        return;
    }

    removing.value = true;
    removedMessage.value = '';

    // The rows to move focus to once this one is gone, nearest first.
    const position = props.tasks.indexOf(task);
    const neighbours = [
        ...props.tasks.slice(position + 1),
        ...props.tasks.slice(0, position).reverse(),
    ];

    router.delete(destroy(task.id), {
        preserveScroll: true,
        onSuccess: () => {
            removedMessage.value = `${task.name} removed.`;
            void moveFocusAfterRemoving(neighbours);
        },
        // Most likely it was already removed in another tab, so show the list
        // as it is now instead of an error page.
        onHttpException: () => {
            toast.error(
                "That task couldn't be removed. It may already be gone.",
            );
            router.reload({
                onSuccess: () => void moveFocusAfterRemoving(neighbours),
            });

            return false;
        },
        onFinish: () => {
            removing.value = false;
        },
    });
}

// A removed task takes its button with it, so focus goes to the next one, the
// one before, or the add button instead of being lost.
async function moveFocusAfterRemoving(neighbours: Task[]): Promise<void> {
    await nextTick();

    // Leave focus alone if it is somewhere else by now.
    if (document.activeElement !== document.body) {
        return;
    }

    const nearest = neighbours.find(({ id }) =>
        props.tasks.some((task) => task.id === id),
    );

    document
        .getElementById(
            nearest ? `remove-task-${nearest.id}` : 'add-task-button',
        )
        ?.focus();
}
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
            <!-- Holding Enter would remove one task after another. -->
            <Button
                :id="`remove-task-${task.id}`"
                variant="ghost"
                size="sm"
                class="text-muted-foreground -my-1 -mr-2 shrink-0"
                :aria-label="`Remove ${task.name}`"
                data-test="remove-task-button"
                @click="removeTask(task, $event)"
                @keydown.enter="$event.repeat && $event.preventDefault()"
            >
                <X />
                <span class="hidden sm:inline">Remove</span>
            </Button>
        </li>
    </ul>

    <p class="sr-only" role="status">{{ removedMessage }}</p>
</template>
