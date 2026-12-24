<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use App\Support\TaskNotifications;
use Livewire\Component;
use Livewire\WithPagination;

class MyTasks extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'portal';

    public bool $denied = false;

    public string $search = '';

    public string $statusFilter = 'open';

    public ?int $editingId = null;

    public string $status = 'pending';

    public string $staff_note = '';

    public string $successMessage = '';

    public int $toastVersion = 0;

    public string $toastType = 'success';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->isOfficeUser()) {
            $this->denied = true;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage('myTasksPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('myTasksPage');
    }

    public function editTask(int $id): void
    {
        if ($this->denied) {
            return;
        }

        $task = Task::query()
            ->where('assigned_to', auth()->id())
            ->find($id);

        if (! $task) {
            return;
        }

        $this->editingId = $task->id;
        $this->status = $task->status;
        $this->staff_note = $task->staff_note ?? '';
        $this->successMessage = '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->status = 'pending';
        $this->staff_note = '';
        $this->resetValidation();
    }

    public function saveTask(): void
    {
        if ($this->denied || ! $this->editingId) {
            return;
        }

        $this->validate([
            'status' => ['required', 'in:pending,in_progress,done'],
            'staff_note' => ['nullable', 'string', 'max:500'],
        ]);

        $task = Task::query()
            ->where('assigned_to', auth()->id())
            ->find($this->editingId);

        if (! $task) {
            return;
        }

        $oldStatus = $task->status;

        $task->status = $this->status;
        $task->staff_note = trim($this->staff_note) !== '' ? trim($this->staff_note) : null;

        if ($this->status === 'done') {
            if (! $task->completed_at) {
                $task->completed_at = now();
            }
        } else {
            $task->completed_at = null;
        }

        $task->save();

        if ($oldStatus !== $task->status) {
            TaskNotifications::statusChanged($task, auth()->user()->name);
        }

        $this->successMessage = 'Task updated.';
        $this->toastType = 'success';
        $this->toastVersion++;
        $this->cancelEdit();
        $this->dispatch('refresh-module-stats');
        $this->js('window.dispatchEvent(new CustomEvent("portal-notify-refresh"))');
    }

    public function render()
    {
        $tasks = null;

        if (! $this->denied) {
            $query = Task::query()
                ->with('assigner')
                ->where('assigned_to', auth()->id())
                ->orderBy('due_date')
                ->orderByDesc('id');

            if ($this->statusFilter === 'open') {
                $query->whereIn('status', ['pending', 'in_progress']);
            } elseif ($this->statusFilter !== '') {
                $query->where('status', $this->statusFilter);
            }

            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', $term)
                        ->orWhere('details', 'like', $term)
                        ->orWhere('staff_note', 'like', $term);
                });
            }

            $tasks = $query->paginate(12, ['*'], 'myTasksPage');
        }

        return view('livewire.tasks.my-tasks', [
            'tasks' => $tasks,
            'statusOptions' => Task::statusOptions(),
        ]);
    }
}
