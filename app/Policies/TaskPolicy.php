<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    /**
     * Only the user who owns the list a task is on can change it. Anyone else
     * gets a not found page, so they cannot tell it exists.
     */
    public function update(User $user, Task $task): Response
    {
        return $task->dailyList->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Only the user who owns the list a task is on can remove it, on the same
     * terms as changing it.
     */
    public function delete(User $user, Task $task): Response
    {
        return $this->update($user, $task);
    }
}
