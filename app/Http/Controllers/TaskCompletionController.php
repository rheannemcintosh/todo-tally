<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskCompletionController extends Controller
{
    /**
     * Tick a task off, or untick it. The page sends which one it wants instead
     * of asking to switch, so the same request twice, such as from two tabs,
     * can't undo itself. A task that is already done keeps its time.
     */
    public function update(Request $request, Task $task): RedirectResponse
    {
        $request->validate(['is_done' => ['required', 'boolean']]);

        $task->update([
            'completed_at' => $request->boolean('is_done') ? $task->completed_at ?? now() : null,
        ]);

        return to_route('daily-lists.show', $task->daily_list_id);
    }
}
