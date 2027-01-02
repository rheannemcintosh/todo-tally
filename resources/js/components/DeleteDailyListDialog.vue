<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { formatDate } from '@/lib/dates';
import { destroy } from '@/routes/daily-lists';
import type { DailyList } from '@/types';

// The delete button for a daily list, and the dialog that asks to confirm.
const props = defineProps<{
    dailyList: DailyList;
}>();

const open = ref(false);
const form = useForm({});

// Once deleting has started it is too late to cancel, so the dialog stays open
// until it is done.
function setOpen(value: boolean): void {
    if (!form.processing) {
        open.value = value;
    }
}

function deleteList(): void {
    form.submit(destroy(props.dailyList.id), {
        onSuccess: () => {
            open.value = false;
        },
        // Most likely it was already deleted in another tab.
        onHttpException: () => {
            open.value = false;
            toast.error(
                "That list couldn't be deleted. It may already be gone.",
            );

            return false;
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="setOpen">
        <DialogTrigger as-child>
            <Button
                variant="ghost"
                size="sm"
                class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                data-test="delete-daily-list-button"
            >
                <Trash2 />
                Delete list
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogHeader class="space-y-3">
                <DialogTitle class="px-4 leading-snug sm:pl-0">
                    Delete the list for {{ formatDate(dailyList.date) }}?
                </DialogTitle>
                <DialogDescription>
                    This will permanently delete the list and the tasks on it.
                    Your task templates are kept. This can't be undone.
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="secondary" :disabled="form.processing">
                        Cancel
                    </Button>
                </DialogClose>
                <!-- Off while the dialog fades out, so a late click can't delete. -->
                <Button
                    variant="destructive"
                    :disabled="form.processing || !open"
                    data-test="confirm-delete-button"
                    @click="deleteList"
                >
                    Delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
