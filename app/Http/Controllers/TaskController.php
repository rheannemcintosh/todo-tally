<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Models\DailyList;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

class TaskController extends Controller
{
    /**
     * Add a task to a list from one of the user's templates. The same template
     * can be added more than once. The page says what was added, so there is no
     * toast.
     */
    public function store(StoreTaskRequest $request, DailyList $dailyList): RedirectResponse
    {
        $dailyList->addTaskFrom($request->taskTemplate());

        return to_route('daily-lists.show', $dailyList);
    }

    /**
     * Take a task off its list. The template it was copied from is kept.
     */
    public function destroy(Task $task): RedirectResponse
    {
        $task->delete();

        return to_route('daily-lists.show', $task->daily_list_id);
    }
}
