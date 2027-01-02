<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/daily-lists/tasks';
import { create as createTaskTemplate } from '@/routes/task-templates';
import type { DailyList, Task, TaskTemplate } from '@/types';

type TemplateChoice = Pick<TaskTemplate, 'id' | 'name'>;

// The add button for a daily list, and the dialog for picking a template. The
// dialog stays open after adding, so several tasks can be added in a row.
const props = defineProps<{
    dailyList: DailyList;
    // The tasks already on the list.
    tasks: Task[];
    // The user's templates, in alphabetical order.
    taskTemplates: TemplateChoice[];
}>();

const open = ref(false);
const search = ref('');
const adding = ref(false);
// What happened to the last template picked.
const message = ref('');

const matches = computed(() => {
    const text = search.value.trim().toLowerCase();

    return props.taskTemplates.filter(({ name }) =>
        name.toLowerCase().includes(text),
    );
});

// How many times each template is on the list.
const counts = computed(() => {
    const counts = new Map<number, number>();

    for (const { task_template_id: id } of props.tasks) {
        if (id !== null) {
            counts.set(id, (counts.get(id) ?? 0) + 1);
        }
    }

    return counts;
});

watch(search, () => {
    message.value = '';
});

function setOpen(value: boolean): void {
    if (value) {
        search.value = '';
        message.value = '';
    }

    open.value = value;
}

function addTask(template: TemplateChoice, event: MouseEvent): void {
    // A double click should only add one, even if the first has been saved by
    // the time of the second.
    if (adding.value || event.detail > 1) {
        return;
    }

    // Safari doesn't focus a button when it is clicked.
    (event.currentTarget as HTMLElement).focus();

    adding.value = true;

    router.post(
        store(props.dailyList.id),
        { task_template_id: template.id },
        {
            preserveScroll: true,
            onSuccess: () => {
                const count = counts.value.get(template.id) ?? 1;

                // The count also makes each message different, as screen readers
                // skip one that hasn't changed.
                message.value =
                    count > 1
                        ? `${template.name} added. It's on this list ${count} times.`
                        : `${template.name} added.`;
            },
            onError: (errors) => showError(errors.task_template_id),
            // Most likely the list was deleted in another tab.
            onHttpException: () => {
                showError(
                    "That task couldn't be added. This list may already be gone.",
                );

                return false;
            },
            onFinish: () => {
                adding.value = false;
            },
        },
    );
}

// The dialog may have been closed while the task was being added.
function showError(error: string): void {
    if (open.value) {
        message.value = error;
    } else {
        toast.error(error);
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="setOpen">
        <DialogTrigger as-child>
            <Button
                id="add-task-button"
                variant="outline"
                data-test="add-task-button"
            >
                <Plus />
                Add a task
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Add a task</DialogTitle>
                <DialogDescription>
                    Pick a template to add it to this list.
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="!taskTemplates.length"
                class="flex flex-col items-center gap-4 rounded-xl border border-dashed p-10 text-center"
                data-test="no-task-templates"
            >
                <p class="font-medium">You have no task templates yet</p>
                <Button as-child>
                    <Link
                        :href="createTaskTemplate()"
                        data-test="create-task-template-link"
                    >
                        <Plus />
                        Create a template
                    </Link>
                </Button>
            </div>

            <template v-else>
                <div class="grid gap-2">
                    <Label for="task-template-search">Search templates</Label>
                    <Input
                        id="task-template-search"
                        v-model="search"
                        type="search"
                        autocomplete="off"
                        data-test="task-template-search"
                    />
                </div>

                <!-- A fixed height, so the dialog doesn't jump while typing. -->
                <div class="-mx-2 h-72 max-h-[40vh] overflow-y-auto px-2 py-1">
                    <ul
                        v-if="matches.length"
                        class="space-y-2"
                        data-test="task-template-choices"
                    >
                        <li v-for="template in matches" :key="template.id">
                            <!-- Not disabled while adding, as that loses focus.
                            Holding Enter would add it again and again. -->
                            <Button
                                variant="outline"
                                class="h-auto min-h-9 w-full justify-between gap-4 text-left whitespace-normal aria-disabled:opacity-50 aria-disabled:delay-200"
                                :aria-disabled="adding || undefined"
                                data-test="task-template-choice"
                                @click="addTask(template, $event)"
                                @keydown.enter="
                                    $event.repeat && $event.preventDefault()
                                "
                            >
                                <span class="min-w-0 wrap-anywhere">
                                    <span class="sr-only">Add </span
                                    >{{ template.name }}
                                </span>
                                <Badge
                                    v-if="counts.has(template.id)"
                                    variant="secondary"
                                    data-test="already-on-list"
                                >
                                    On this list
                                    <template
                                        v-if="counts.get(template.id)! > 1"
                                    >
                                        × {{ counts.get(template.id) }}
                                    </template>
                                </Badge>
                            </Button>
                        </li>
                    </ul>
                    <!-- Always here, as screen readers only read out changes to
                    something that is already on the page. -->
                    <div role="status">
                        <p
                            v-if="!matches.length"
                            class="text-muted-foreground p-10 text-center text-sm"
                            data-test="no-matching-templates"
                        >
                            There are no matching templates.
                        </p>
                    </div>
                </div>

                <p
                    class="min-h-5 text-sm wrap-anywhere"
                    role="status"
                    data-test="add-task-message"
                >
                    {{ message }}
                </p>
            </template>
        </DialogContent>
    </Dialog>
</template>
