<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import TaskTemplateController from '@/actions/App/Http/Controllers/TaskTemplateController';
import Heading from '@/components/Heading.vue';
import TaskTemplateFormFields from '@/components/TaskTemplateFormFields.vue';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/task-templates';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Task Templates',
                href: index(),
            },
            {
                title: 'New template',
                href: create(),
            },
        ],
    },
});

const name = ref('');
const description = ref('');
const isEveryDay = ref(false);
</script>

<template>
    <Head title="New template" />

    <h1 class="sr-only">New template</h1>

    <div class="mx-auto w-full max-w-3xl p-4">
        <Heading
            title="New template"
            description="Save a task you do often so you only write it out once"
        />

        <Form
            v-bind="TaskTemplateController.store.form()"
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
                    data-test="create-task-template-button"
                >
                    Create template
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
