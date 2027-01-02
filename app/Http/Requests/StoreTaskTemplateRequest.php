<?php

namespace App\Http\Requests;

use App\Rules\FitsColumn;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

class StoreTaskTemplateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', new FitsColumn(100), $this->uniqueForUser()],
            'description' => ['nullable', 'string', new FitsColumn(255)],
            'is_every_day' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Please enter a name.'),
            'name.unique' => __('You already have a template with that name.'),
            'is_every_day.boolean' => __('Please tick or untick "Add to every day".'),
        ];
    }

    /**
     * The task template to store, with no description when it is left empty. An
     * unticked checkbox isn't sent at all, so a missing one means not every day.
     *
     * @return array{name: string, description: string|null, is_every_day: bool}
     */
    public function taskTemplateAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->filled('description') ? $this->string('description')->toString() : null,
            'is_every_day' => $this->boolean('is_every_day'),
        ];
    }

    /**
     * The error for a name that was free when it was checked but was taken by
     * another request before this one was saved.
     */
    public function nameTakenException(): ValidationException
    {
        return ValidationException::withMessages(['name' => $this->messages()['name.unique']]);
    }

    /**
     * The name must not match another of the user's templates. The database
     * compares them, so this always agrees with its unique index, which
     * ignores upper and lower case. Spaces at either end are already trimmed.
     */
    protected function uniqueForUser(): Unique
    {
        return Rule::unique('task_templates')->where('user_id', $this->user()->id);
    }
}
