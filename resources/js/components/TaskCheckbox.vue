<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Checkbox } from '@/components/ui/checkbox';
import { update } from '@/routes/tasks/completion';
import type { Task } from '@/types';

// A task's tick box with its name and description. All of it is the label, so
// it is easy to tap on a phone.
const props = defineProps<{
    task: Task;
}>();

const saving = ref(false);

function notSaved(): false {
    toast.error(`${props.task.name} wasn't saved. Please try again.`);

    return false;
}

// Shows the change straight away. Inertia puts the task back as it was if it
// can't be saved.
function setDone(isDone: boolean): void {
    // Two changes sent together could arrive in the wrong order.
    if (saving.value) {
        return;
    }

    const { id } = props.task;
    saving.value = true;

    router
        .optimistic<{ tasks: Task[] }>(({ tasks }) => ({
            tasks: tasks.map((task) =>
                task.id === id ? { ...task, is_done: isDone } : task,
            ),
        }))
        .put(
            update(id),
            { is_done: isDone },
            {
                preserveScroll: true,
                preserveState: true,
                onError: notSaved,
                onNetworkError: notSaved,
                // The task may have been removed in another tab, so show the
                // list as it is now.
                onHttpException: () => {
                    router.reload();

                    return notSaved();
                },
                onFinish: () => {
                    saving.value = false;
                },
            },
        );
}
</script>

<template>
    <label
        :for="`task-${task.id}`"
        class="flex min-w-0 flex-1 cursor-pointer items-start gap-3 px-4 py-3"
    >
        <Checkbox
            :id="`task-${task.id}`"
            :model-value="task.is_done"
            class="mt-0.5 size-5"
            :aria-labelledby="`task-${task.id}-name`"
            :aria-describedby="
                task.description ? `task-${task.id}-description` : undefined
            "
            data-test="task-checkbox"
            @update:model-value="setDone($event === true)"
        />
        <span class="min-w-0 flex-1 space-y-1 wrap-anywhere">
            <span
                :id="`task-${task.id}-name`"
                class="block font-medium"
                :class="{ 'text-muted-foreground line-through': task.is_done }"
            >
                {{ task.name }}
            </span>
            <span
                v-if="task.description"
                :id="`task-${task.id}-description`"
                class="text-muted-foreground block text-sm whitespace-pre-line"
            >
                {{ task.description }}
            </span>
        </span>
    </label>
</template>
