<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus } from '@lucide/vue';
import { computed } from 'vue';
import AddTaskDialog from '@/components/AddTaskDialog.vue';
import DailyListTasks from '@/components/DailyListTasks.vue';
import DeleteDailyListDialog from '@/components/DeleteDailyListDialog.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { create, index, show } from '@/routes/daily-lists';
import type { DailyList, Task, TaskTemplate } from '@/types';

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

const props = defineProps<{
    dailyList: DailyList;
    // The tasks on the list, in alphabetical order.
    tasks: Task[];
    // The user's templates to add tasks from, in alphabetical order.
    taskTemplates: Pick<TaskTemplate, 'id' | 'name'>[];
    // The lists on either side of this one, or null at either end.
    previousId: number | null;
    nextId: number | null;
    // The list with the latest date, which is the one that opens first.
    currentId: number;
}>();

const heading = computed(() => formatDate(props.dailyList.date));
const doneCount = computed(
    () => props.tasks.filter(({ is_done }) => is_done).length,
);
</script>

<template>
    <Head :title="heading" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-0.5">
                <h1
                    class="text-xl font-semibold tracking-tight"
                    data-test="daily-list-heading"
                >
                    {{ heading }}
                </h1>
                <p
                    v-if="tasks.length"
                    class="text-muted-foreground text-sm"
                    data-test="done-count"
                >
                    {{ doneCount }} of {{ tasks.length }} done
                </p>
            </div>
            <Button as-child>
                <Link :href="create()" data-test="start-daily-list-link">
                    <Plus />
                    Start a list
                </Link>
            </Button>
        </div>

        <nav
            v-if="previousId || nextId"
            aria-label="Daily lists"
            class="flex flex-wrap items-center gap-2"
        >
            <Button v-if="previousId" variant="outline" size="sm" as-child>
                <Link
                    :href="show(previousId)"
                    data-test="previous-daily-list-link"
                >
                    <ChevronLeft />
                    Previous list
                </Link>
            </Button>
            <Button v-if="nextId" variant="outline" size="sm" as-child>
                <Link :href="show(nextId)" data-test="next-daily-list-link">
                    Next list
                    <ChevronRight />
                </Link>
            </Button>
            <Button
                v-if="currentId !== dailyList.id"
                variant="ghost"
                size="sm"
                as-child
            >
                <Link
                    :href="show(currentId)"
                    data-test="current-daily-list-link"
                >
                    Current list
                </Link>
            </Button>
        </nav>

        <div class="flex justify-end">
            <!-- Keyed, so moving to another list never leaves the dialog open. -->
            <AddTaskDialog
                :key="dailyList.id"
                :daily-list="dailyList"
                :tasks="tasks"
                :task-templates="taskTemplates"
            />
        </div>

        <DailyListTasks :tasks="tasks" />

        <div class="flex justify-end">
            <!-- Keyed, so moving to another list never leaves the dialog open. -->
            <DeleteDailyListDialog
                :key="dailyList.id"
                :daily-list="dailyList"
            />
        </div>
    </div>
</template>
