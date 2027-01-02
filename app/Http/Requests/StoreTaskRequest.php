<?php

namespace App\Http\Requests;

use App\Models\TaskTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    /**
     * Anything that is not a whole number stops at the first rule, as SQL
     * Server fails when asked to look for it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'task_template_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('task_templates', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'task_template_id.required' => __('Please choose a template.'),
            'task_template_id.*' => __("That template couldn't be found. It may have been deleted."),
        ];
    }

    /**
     * The user's template to copy the task from.
     */
    public function taskTemplate(): TaskTemplate
    {
        return $this->user()->taskTemplates()->findOrFail($this->integer('task_template_id'));
    }
}
