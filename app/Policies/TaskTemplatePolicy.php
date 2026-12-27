<?php

namespace App\Policies;

use App\Models\TaskTemplate;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskTemplatePolicy
{
    /**
     * Only the user who owns a task template can change it. Anyone else gets a
     * not found page, so they cannot tell it exists.
     */
    public function update(User $user, TaskTemplate $taskTemplate): Response
    {
        return $taskTemplate->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
