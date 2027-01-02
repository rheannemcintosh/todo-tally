<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

// The fields shared by the create and edit task template forms. The parent wraps
// them in its own form. The server checks the lengths, so nothing typed or
// pasted is cut short without saying so.
defineProps<{
    errors: Partial<Record<string, string>>;
}>();

const name = defineModel<string>('name', { default: '' });
const description = defineModel<string>('description', { default: '' });
const isEveryDay = defineModel<boolean>('isEveryDay', { default: false });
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

    <div class="grid gap-2">
        <div class="flex items-start gap-3">
            <Checkbox
                id="is_every_day"
                v-model="isEveryDay"
                name="is_every_day"
                value="1"
                :aria-invalid="errors.is_every_day ? true : undefined"
                :aria-describedby="
                    errors.is_every_day
                        ? 'is_every_day-hint is_every_day-error'
                        : 'is_every_day-hint'
                "
            />
            <div class="grid gap-1.5">
                <Label for="is_every_day" class="leading-4">
                    Add to every day
                </Label>
                <p id="is_every_day-hint" class="text-muted-foreground text-sm">
                    Applies from the next list you start. Lists you already have
                    stay as they are.
                </p>
            </div>
        </div>
        <InputError id="is_every_day-error" :message="errors.is_every_day" />
    </div>
</template>
