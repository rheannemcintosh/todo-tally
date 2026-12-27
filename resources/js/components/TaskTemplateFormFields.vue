<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

// The name and description fields shared by the create and edit task template
// forms. The parent wraps them in its own form. The server checks the lengths,
// so nothing typed or pasted is cut short without saying so.
defineProps<{
    errors: Partial<Record<string, string>>;
}>();

const name = defineModel<string>('name', { default: '' });
const description = defineModel<string>('description', { default: '' });
</script>

<template>
    <div class="grid gap-2">
        <Label for="name">Name</Label>
        <Input
            id="name"
            v-model="name"
            name="name"
            autocomplete="off"
            placeholder="Water the plants"
            :aria-invalid="errors.name ? true : undefined"
            :aria-describedby="errors.name ? 'name-error' : undefined"
        />
        <InputError id="name-error" :message="errors.name" />
    </div>

    <div class="grid gap-2">
        <Label for="description">
            Description
            <span class="text-muted-foreground font-normal">(optional)</span>
        </Label>
        <textarea
            id="description"
            v-model="description"
            name="description"
            rows="3"
            placeholder="Kitchen and living room"
            class="placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground dark:bg-input/30 border-input focus-visible:border-ring focus-visible:ring-ring/50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:ring-[3px] md:text-sm"
            :aria-invalid="errors.description ? true : undefined"
            :aria-describedby="
                errors.description ? 'description-error' : undefined
            "
        />
        <InputError id="description-error" :message="errors.description" />
    </div>
</template>
