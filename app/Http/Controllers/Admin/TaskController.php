<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\Property;
use App\Models\Task;
use App\Models\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Jobs to do. Some are added by hand; others are made automatically
 * (certificates running out, deposits to protect, cleans after a stay)
 * and close themselves once the thing is done.
 */
class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        $mine = $request->query('show') === 'mine';
        $user = $request->user();

        $open = Task::query()->open()->with(['taskable', 'assignee:id,name'])
            ->when($mine, fn ($q) => $q->where(fn ($w) => $w->where('assigned_to', $user->id)->orWhereNull('assigned_to')))
            ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')
            ->get();

        $today = CarbonImmutable::today();
        $groups = [
            'overdue' => ['label' => 'Overdue', 'items' => []],
            'today' => ['label' => 'Today', 'items' => []],
            'week' => ['label' => 'This week', 'items' => []],
            'later' => ['label' => 'Later', 'items' => []],
            'someday' => ['label' => 'No date', 'items' => []],
        ];
        foreach ($open as $task) {
            $group = match (true) {
                $task->due_on === null => 'someday',
                $task->due_on->lt($today) => 'overdue',
                $task->due_on->isSameDay($today) => 'today',
                $task->due_on->lte($today->addDays(7)) => 'week',
                default => 'later',
            };
            $groups[$group]['items'][] = $this->row($task);
        }

        return Inertia::render('admin/Tasks/Index', [
            'groups' => collect($groups)->map(fn ($g, $key) => $g + ['key' => $key])->filter(fn ($g) => $g['items'] !== [])->values(),
            'done' => Task::query()->whereNotNull('done_at')->where('done_at', '>=', now()->subDays(14))
                ->with('taskable')->latest('done_at')->limit(20)->get()->map(fn (Task $t) => $this->row($t)),
            'show' => $mine ? 'mine' : 'all',
            'users' => Lookups::users(),
            'homes' => Lookups::homes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeChanges($request);
        $data = $this->validated($request);
        Task::query()->create(collect($data)->except(['about_type', 'about_id'])->all() + $this->about($data) + ['created_by' => $request->user()->id]);
        $this->toast('Job added.');

        return back();
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeChanges($request);
        $data = $this->validated($request, partial: true);

        if (array_key_exists('done', $data)) {
            $task->done_at = $data['done'] ? ($task->done_at ?? now()) : null;
        }
        $task->fill(collect($data)->except(['done', 'about_type', 'about_id'])->all());
        $task->save();

        $this->toast(array_key_exists('done', $data) ? ($data['done'] ? 'Done. Nice one.' : 'Moved back to the list.') : 'Saved.');

        return back();
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->authorizeChanges($request);
        if ($task->auto_key) {
            // An automatic job would just be made again, so mark it done instead.
            $task->forceFill(['done_at' => now()])->save();
            $this->toast('Marked as done.');
        } else {
            $task->delete();
            $this->toast('Job deleted.');
        }

        return back();
    }

    /** Viewers (such as an accountant) can see the jobs but not change them. */
    private function authorizeChanges(Request $request): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('owner') || $user->getAllPermissions()->contains(fn ($p) => str_starts_with($p->name, 'manage ')), 403);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:200'],
            'details' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'due_on' => ['sometimes', 'nullable', 'date'],
            'assigned_to' => ['sometimes', 'nullable', 'exists:users,id'],
            'done' => ['sometimes', 'boolean'],
            'about_type' => ['sometimes', 'nullable', Rule::in(['property', 'tenancy', 'issue'])],
            'about_id' => ['sometimes', 'nullable', 'integer'],
        ]);
    }

    private function about(array $data): array
    {
        $model = match ($data['about_type'] ?? null) {
            'property' => Property::query()->find($data['about_id'] ?? 0),
            'tenancy' => Tenancy::query()->find($data['about_id'] ?? 0),
            'issue' => Issue::query()->find($data['about_id'] ?? 0),
            default => null,
        };

        return $model ? ['taskable_type' => $model->getMorphClass(), 'taskable_id' => $model->getKey()] : [];
    }

    private function row(Task $t): array
    {
        $about = $t->taskable;

        return [
            'id' => $t->id,
            'title' => $t->title,
            'details' => $t->details,
            'due_on' => $t->due_on?->toDateString(),
            'done' => $t->done_at !== null,
            'doneAt' => $t->done_at?->toIso8601String(),
            'auto' => $t->auto_key !== null,
            'assigned_to' => $t->assigned_to,
            'assignee' => $t->assignee?->name,
            'about' => match (true) {
                $about instanceof Property => ['label' => $about->name, 'url' => route('admin.properties.edit', $about)],
                $about instanceof Tenancy => ['label' => $about->tenant?->fullName().' ('.$about->placeName().')', 'url' => route('admin.tenancies.show', $about)],
                $about instanceof Issue => ['label' => $about->reference.': '.$about->title, 'url' => route('admin.issues.show', $about)],
                default => null,
            },
        ];
    }
}
