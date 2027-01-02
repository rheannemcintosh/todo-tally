<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDailyListRequest;
use App\Models\DailyList;
use App\Models\Task;
use App\Models\TaskTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DailyListController extends Controller
{
    /**
     * Open the user's current list, which is the one with the latest date. It
     * doesn't depend on today's date, so a day that runs past midnight stays
     * open until the next list is started.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $current = $request->user()->currentDailyList();

        return $current
            ? to_route('daily-lists.show', $current)
            : Inertia::render('daily-lists/Index');
    }

    /**
     * Show the form for starting a list. Only the browser knows what today's
     * date is where the user is, so it picks the date to fill in, and needs the
     * ones that are taken. Yesterday is included for users behind the server.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('daily-lists/Create', [
            'takenDates' => $request->user()->dailyLists()
                ->where('date', '>=', now()->subDay()->toDateString())
                ->orderBy('date')
                ->get(['date'])
                ->map(fn (DailyList $dailyList): string => $dailyList->date->toDateString()),
        ]);
    }

    /**
     * Start a list with a task from each of the user's every day templates. They
     * are saved together, so a list is never left with only some of them.
     */
    public function store(StoreDailyListRequest $request): RedirectResponse
    {
        $date = $request->string('date')->toString();

        // The unique index decides, so two requests at once can't both succeed.
        try {
            $dailyList = DB::transaction(function () use ($request, $date): DailyList {
                $dailyList = $request->user()->dailyLists()->create(['date' => $date]);

                $request->user()->taskTemplates()
                    ->where('is_every_day', true)
                    ->get()
                    ->each(fn (TaskTemplate $taskTemplate): Task => $dailyList->addTaskFrom($taskTemplate));

                return $dailyList;
            });
        } catch (UniqueConstraintViolationException) {
            throw $request->dateTakenException(
                $request->user()->dailyLists()->where('date', $date)->firstOrFail(),
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Daily list started.')]);

        return to_route('daily-lists.show', $dailyList);
    }

    /**
     * Show a list with its tasks, the templates more can be added from, and the
     * lists on either side of it. Days without a list are skipped.
     */
    public function show(Request $request, DailyList $dailyList): Response
    {
        $date = $dailyList->date->toDateString();
        $dailyLists = $request->user()->dailyLists();

        return Inertia::render('daily-lists/Show', [
            'dailyList' => $dailyList->only(['id']) + ['date' => $date],
            'tasks' => $dailyList->tasks()->alphabetical()
                ->get(['id', 'task_template_id', 'name', 'description', 'completed_at'])
                ->map(fn (Task $task): array => [
                    ...$task->only(['id', 'task_template_id', 'name', 'description']),
                    'is_done' => $task->completed_at !== null,
                ]),
            'taskTemplates' => $request->user()->taskTemplates()->orderBy('name')->orderBy('id')->get(['id', 'name']),
            'previousId' => $dailyLists->clone()->where('date', '<', $date)->orderByDesc('date')->value('id'),
            'nextId' => $dailyLists->clone()->where('date', '>', $date)->orderBy('date')->value('id'),
            'currentId' => $request->user()->currentDailyList()?->id,
        ]);
    }

    public function destroy(DailyList $dailyList): RedirectResponse
    {
        $dailyList->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Daily list deleted.')]);

        return to_route('daily-lists.index');
    }
}
