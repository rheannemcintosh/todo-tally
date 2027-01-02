<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ListTodo, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { create, destroy, edit, index } from '@/routes/task-templates';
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

const props = defineProps<{
    // The user's task templates, in alphabetical order.
    taskTemplates: TaskTemplate[];
}>();

// The template the delete dialog names. It is kept when the dialog closes, so
// the name stays there while the dialog fades out.
const templateToDelete = ref<TaskTemplate | null>(null);
const deleteDialogOpen = ref(false);
const deleteForm = useForm({});

function askToDelete(taskTemplate: TaskTemplate, event: MouseEvent): void {
    // Closing the dialog returns focus to whatever had it before, and Safari
    // doesn't focus a button when it is clicked.
    (event.currentTarget as HTMLElement).focus();

    templateToDelete.value = taskTemplate;
    deleteDialogOpen.value = true;
}

// Once deleting has started it is too late to cancel, so the dialog stays open
// until it is done.
function setDeleteDialogOpen(open: boolean): void {
    if (!deleteForm.processing) {
        deleteDialogOpen.value = open;
    }
}

function deleteTemplate(): void {
    if (!templateToDelete.value) {
        return;
    }

    deleteForm.submit(destroy(templateToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialogOpen.value = false;
        },
        // Most likely it was already deleted in another tab, so show the list
        // as it is now instead of an error page.
        onHttpException: () => {
            deleteDialogOpen.value = false;
            toast.error(
                "That template couldn't be deleted. It may already be gone.",
            );
            router.reload();

            return false;
        },
    });
}

// A deleted template takes its delete button with it, so focus goes to the new
// template button instead of being lost.
function moveFocusAfterDeleting(event: Event): void {
    const kept = props.taskTemplates.some(
        ({ id }) => id === templateToDelete.value?.id,
    );

    if (!kept) {
        event.preventDefault();
        document.getElementById('new-task-template-link')?.focus();
    }
}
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
                <Link
                    id="new-task-template-link"
                    :href="create()"
                    data-test="new-task-template-link"
                >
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
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <p class="min-w-0 font-medium">
                            {{ taskTemplate.name }}
                        </p>
                        <Badge
                            v-if="taskTemplate.is_every_day"
                            variant="secondary"
                            data-test="every-day-badge"
                        >
                            Every day
                        </Badge>
                    </div>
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
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                        :aria-label="`Delete ${taskTemplate.name}`"
                        data-test="delete-task-template-button"
                        @click="askToDelete(taskTemplate, $event)"
                    >
                        <Trash2 />
                        <span class="hidden sm:inline">Delete</span>
                    </Button>
                </div>
            </li>
        </ul>

        <Dialog :open="deleteDialogOpen" @update:open="setDeleteDialogOpen">
            <DialogContent
                v-if="templateToDelete"
                @close-auto-focus="moveFocusAfterDeleting"
            >
                <DialogHeader class="space-y-3 wrap-anywhere">
                    <DialogTitle class="px-4 leading-snug sm:pl-0">
                        Delete {{ templateToDelete.name }}?
                    </DialogTitle>
                    <DialogDescription data-test="delete-description">
                        This will permanently delete the
                        {{ templateToDelete.name }} template. This can't be
                        undone.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            variant="secondary"
                            :disabled="deleteForm.processing"
                        >
                            Cancel
                        </Button>
                    </DialogClose>
                    <!-- Off while the dialog fades out, so a late click can't delete. -->
                    <Button
                        variant="destructive"
                        :disabled="deleteForm.processing || !deleteDialogOpen"
                        data-test="confirm-delete-button"
                        @click="deleteTemplate"
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
