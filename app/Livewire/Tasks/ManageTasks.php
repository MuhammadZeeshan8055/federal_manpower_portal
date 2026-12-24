<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Support\TaskNotifications;
use Livewire\Component;
use Livewire\WithPagination;

class ManageTasks extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'portal';

    public bool $denied = false;

    public bool $formOpen = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $details = '';

    public string $assigned_to = '';

    public string $priority = 'medium';

    public string $due_date = '';

    public string $status = 'pending';

    public string $search = '';

    public string $statusFilter = '';

    public string $staffFilter = '';

    public string $successMessage = '';

    public int $toastVersion = 0;

    public string $toastType = 'success';

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->isAdmin()) {
            $this->denied = true;

            return;
        }

        $this->due_date = now()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage('tasksPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('tasksPage');
    }

    public function updatedStaffFilter(): void
    {
        $this->resetPage('tasksPage');
    }

    public function openCreate(): void
    {
        if ($this->denied) {
            return;
        }

        $this->clearForm();
        $this->formOpen = true;
    }

    public function editTask(int $id): void
    {
        if ($this->denied) {
            return;
        }

        $task = Task::query()->find($id);

        if (! $task) {
            return;
        }

        $this->editingId = $task->id;
        $this->title = $task->title;
        $this->details = $task->details ?? '';
        $this->assigned_to = (string) $task->assigned_to;
        $this->priority = $task->priority;
        $this->due_date = $task->due_date->toDateString();
        $this->status = $task->status;
        $this->formOpen = true;
        $this->successMessage = '';
        $this->resetValidation();
    }

    public function cancelForm(): void
    {
        $this->formOpen = false;
        $this->clearForm();
    }

    public function saveTask(): void
    {
        if ($this->denied) {
            return;
        }

        $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'details' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['required', 'integer'],
            'priority' => ['required', 'in:high,medium,low'],
            'due_date' => ['required', 'date'],
            'status' => ['required', 'in:pending,in_progress,done'],
        ]);

        $staff = User::query()
            ->officeUsers()
            ->whereKey($this->assigned_to)
            ->first();

        if (! $staff) {
            $this->addError('assigned_to', 'Please select a staff member.');

            return;
        }

        if ($this->editingId) {
            $this->updateTask();
        } else {
            $this->createTask();
        }

        $this->formOpen = false;
        $this->clearForm();
        $this->resetPage('tasksPage');
        $this->dispatch('refresh-module-stats');
        $this->js('window.dispatchEvent(new CustomEvent("portal-notify-refresh"))');
    }

    public function deleteTask(int $id): void
    {
        if ($this->denied) {
            return;
        }

        $task = Task::query()->find($id);

        if (! $task) {
            return;
        }

        $task->delete();

        if ($this->editingId === $id) {
            $this->cancelForm();
        }

        $this->successMessage = 'Task deleted.';
        $this->toastType = 'danger';
        $this->toastVersion++;
        $this->resetPage('tasksPage');
        $this->dispatch('refresh-module-stats');
    }

    public function render()
    {
        $tasks = null;
        $staffUsers = collect();

        if (! $this->denied) {
            $query = Task::query()
                ->with('assignee')
                ->orderBy('due_date')
                ->orderByDesc('id');

            if ($this->statusFilter !== '') {
                $query->where('status', $this->statusFilter);
            }

            if ($this->staffFilter !== '') {
                $query->where('assigned_to', (int) $this->staffFilter);
            }

            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('title', 'like', $term)
                        ->orWhere('details', 'like', $term)
                        ->orWhereHas('assignee', function ($userQuery) use ($term) {
                            $userQuery->where('name', 'like', $term);
                        });
                });
            }

            $tasks = $query->paginate(12, ['*'], 'tasksPage');
            $staffUsers = User::query()->officeUsers()->orderBy('name')->get();
        }

        return view('livewire.tasks.manage-tasks', [
            'tasks' => $tasks,
            'staffUsers' => $staffUsers,
            'statusOptions' => Task::statusOptions(),
            'priorityOptions' => Task::priorityOptions(),
        ]);
    }

    private function createTask(): void
    {
        $task = new Task();
        $task->title = trim($this->title);
        $task->details = trim($this->details) !== '' ? trim($this->details) : null;
        $task->assigned_to = (int) $this->assigned_to;
        $task->assigned_by = auth()->id();
        $task->priority = $this->priority;
        $task->due_date = $this->due_date;
        $task->status = 'pending';
        $task->save();

        TaskNotifications::assigned($task);

        $this->successMessage = 'Task assigned.';
        $this->toastType = 'success';
        $this->toastVersion++;
    }

    private function updateTask(): void
    {
        $task = Task::query()->find($this->editingId);

        if (! $task) {
            return;
        }

        $oldAssignedTo = $task->assigned_to;
        $oldStatus = $task->status;

        $task->title = trim($this->title);
        $task->details = trim($this->details) !== '' ? trim($this->details) : null;
        $task->assigned_to = (int) $this->assigned_to;
        $task->priority = $this->priority;
        $task->due_date = $this->due_date;
        $task->status = $this->status;

        if ($this->status === 'done') {
            if (! $task->completed_at) {
                $task->completed_at = now();
            }
        } else {
            $task->completed_at = null;
        }

        $task->save();

        if ($oldAssignedTo != $task->assigned_to) {
            TaskNotifications::assigned($task);
        } elseif ($oldStatus !== $task->status) {
            TaskNotifications::statusChanged($task, auth()->user()->name);
        }

        $this->successMessage = 'Task updated.';
        $this->toastType = 'success';
        $this->toastVersion++;
    }

    private function clearForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->details = '';
        $this->assigned_to = '';
        $this->priority = 'medium';
        $this->due_date = now()->toDateString();
        $this->status = 'pending';
        $this->resetValidation();
    }
}
