<?php

namespace App\Http\Controllers;

use App\Actions\Task\CompleteTask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\DeleteTask;
use App\Actions\Task\MarkTaskIncomplete;
use App\Actions\Task\UpdateTask;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $perPage = $this->perPage($request);

        $tasks = $request->user()->tasks()
            ->with('stakeholder')
            ->orderBy('is_completed')
            ->orderBy('due_at')
            ->paginate($perPage);

        return view('tasks.index', ['tasks' => $tasks, 'perPage' => $perPage]);
    }

    public function create(): View
    {
        return view('tasks.create');
    }

    public function store(Request $request, CreateTask $createTask): RedirectResponse
    {
        $validated = $this->validated($request);

        $createTask->execute($request->user(), $validated);

        return redirect()->route('tasks.index')->with('status', 'Task created.');
    }

    public function show(Task $task): RedirectResponse
    {
        $this->authorize('view', $task);

        return redirect()->route('tasks.edit', $task);
    }

    public function edit(Task $task): View
    {
        $this->authorize('update', $task);

        return view('tasks.edit', compact('task'));
    }

    public function update(Request $request, Task $task, UpdateTask $updateTask): RedirectResponse
    {
        $this->authorize('update', $task);

        $validated = $this->validated($request, forUpdate: true);

        $updateTask->execute($task, $validated);

        return redirect()->route('tasks.index')->with('status', 'Task updated.');
    }

    public function destroy(Task $task, DeleteTask $deleteTask): RedirectResponse
    {
        $this->authorize('delete', $task);

        $deleteTask->execute($task);

        return redirect()->route('tasks.index')->with('status', 'Task deleted.');
    }

    public function complete(Task $task, CompleteTask $completeTask): RedirectResponse
    {
        $this->authorize('update', $task);

        $completeTask->execute($task);

        return back()->with('status', 'Task marked complete.');
    }

    public function incomplete(Task $task, MarkTaskIncomplete $markTaskIncomplete): RedirectResponse
    {
        $this->authorize('update', $task);

        $markTaskIncomplete->execute($task);

        return back()->with('status', 'Task marked incomplete.');
    }

    private function validated(Request $request, bool $forUpdate = false): array
    {
        $dueAtRules = ['required', 'date'];

        if (! $forUpdate) {
            $dueAtRules[] = 'after_or_equal:now';
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'resource_url' => ['nullable', 'url', 'max:2048'],
            'due_at' => $dueAtRules,
            'remind_before_minutes' => ['nullable', 'integer', 'min:0'],
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
        ]);
    }
}
