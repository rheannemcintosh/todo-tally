<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import TaskTemplateController from '@/actions/App/Http/Controllers/TaskTemplateController';
import Heading from '@/components/Heading.vue';
import TaskTemplateFormFields from '@/components/TaskTemplateFormFields.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/task-templates';
import type { TaskTemplate } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Task Templates',
                href: index(),
            },
            {
                // The last breadcrumb is not a link, so it needs no URL with
                // the template in it.
                title: 'Edit template',
                href: index(),
            },
        ],
    },
});

const props = defineProps<{
    // The task template being changed, as it is now.
    taskTemplate: TaskTemplate;
}>();

const name = ref(props.taskTemplate.name);
const description = ref(props.taskTemplate.description ?? '');
const isEveryDay = ref(props.taskTemplate.is_every_day);
</script>

<template>
    <Head title="Edit template" />

    <h1 class="sr-only">Edit template</h1>

    <div class="mx-auto w-full max-w-3xl p-4">
        <Heading
            title="Edit template"
            description="Change its name or description to match how you do the task"
        />

        <!-- Saving takes this page out of the browser's history, as going back to
        it would show the old values and saving those would undo the change. -->
        <Form
            v-bind="TaskTemplateController.update.form(props.taskTemplate.id)"
            :options="{ replace: true }"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <TaskTemplateFormFields
                v-model:name="name"
                v-model:description="description"
                v-model:is-every-day="isEveryDay"
                :errors="errors"
            />

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-task-template-button"
                >
                    Save changes
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="index()" data-test="cancel-task-template-link">
                        Cancel
                    </Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
