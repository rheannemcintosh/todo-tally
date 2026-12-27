<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rules\Unique;

/**
 * The same checks as creating a task template, except that keeping the
 * template's own name does not count as a duplicate.
 */
class UpdateTaskTemplateRequest extends StoreTaskTemplateRequest
{
    protected function uniqueForUser(): Unique
    {
        return parent::uniqueForUser()->ignore($this->route('taskTemplate'));
    }
}
