<div
    class="master-page"
    @if (! $denied)
        wire:poll.10s.visible
    @endif
    @portal-feature-shown.window="
        if ($event.detail && $event.detail.module === 'tasks' && $event.detail.feature === 'list') {
            $wire.$refresh();
        }
    "
>
    @if ($denied)
        <div class="panel empty-card">
            <h3>No access</h3>
            <p>Only admins can assign tasks.</p>
        </div>
    @else
        @if ($successMessage !== '')
            <div
                class="portal-toast portal-toast--{{ $toastType }}"
                wire:key="manage-tasks-toast-{{ $toastVersion }}"
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 5000)"
                x-show="show"
                role="status"
            >
                <span class="portal-toast__copy">
                    <strong>{{ $successMessage }}</strong>
                </span>
            </div>
        @endif

        @if ($formOpen)
            <section class="panel master-form-panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">TASKS</p>
                        <h3>{{ $editingId ? 'Edit task' : 'Assign task' }}</h3>
                    </div>
                </div>

                <form class="master-form" wire:submit="saveTask">
                    <label>
                        Title
                        <input type="text" wire:model="title" maxlength="160">
                        @error('title') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Details
                        <textarea class="visitor-textarea" wire:model="details" rows="3" placeholder="Optional" maxlength="2000"></textarea>
                        @error('details') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Assign to
                        <select wire:model="assigned_to">
                            <option value="">Select staff</option>
                            @foreach ($staffUsers as $staff)
                                <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->roleLabel() }})</option>
                            @endforeach
                        </select>
                        @error('assigned_to') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Priority
                        <select wire:model="priority">
                            @foreach ($priorityOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('priority') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Due date
                        <input type="date" wire:model="due_date">
                        @error('due_date') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    @if ($editingId)
                        <label>
                            Status
                            <select wire:model="status">
                                @foreach ($statusOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <span class="master-error">{{ $message }}</span> @enderror
                        </label>
                    @endif

                    <div class="master-form__actions">
                        <button type="submit" class="button button--soft">{{ $editingId ? 'Save task' : 'Assign task' }}</button>
                        <button type="button" class="button button--ghost" wire:click="cancelForm">Cancel</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="panel master-list-panel">
            <div class="panel__header attendance-month-head">
                <div>
                    <p class="panel__eyebrow">TASKS</p>
                    <h3>All tasks</h3>
                </div>
                <button type="button" class="button button--soft" wire:click="openCreate">
                    Assign task
                </button>
            </div>

            <div class="visitors-toolbar">
                <select class="visitors-toolbar__select" wire:model.live="statusFilter" aria-label="Status filter">
                    <option value="">All statuses</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>

                <select class="visitors-toolbar__select" wire:model.live="staffFilter" aria-label="Staff filter">
                    <option value="">All staff</option>
                    @foreach ($staffUsers as $staff)
                        <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                    @endforeach
                </select>

                <label class="master-search">
                    <span class="master-search__icon" aria-hidden="true">
                        @include('partials.icon', ['name' => 'search'])
                    </span>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search task or staff..." aria-label="Search tasks">
                </label>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Assigned to</th>
                            <th>Priority</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Note</th>
                            <th class="master-actions-heading">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tasks as $task)
                            <tr wire:key="task-{{ $task->id }}">
                                <td>
                                    <strong>{{ $task->title }}</strong>
                                    @if ($task->details)
                                        <div class="muted">{{ $task->details }}</div>
                                    @endif
                                </td>
                                <td>{{ $task->assignee?->name ?? '—' }}</td>
                                <td>
                                    <span class="task-priority task-priority--{{ $task->priority }}">{{ $task->priorityLabel() }}</span>
                                </td>
                                <td>
                                    @if ($task->isOverdue())
                                        <span class="task-due task-due--overdue">{{ $task->due_date->format('d M Y') }}</span>
                                    @else
                                        {{ $task->due_date->format('d M Y') }}
                                    @endif
                                </td>
                                <td>
                                    <span class="status {{ $task->statusClass() }}">{{ $task->statusLabel() }}</span>
                                </td>
                                <td>{{ $task->staff_note ?: '—' }}</td>
                                <td class="master-row-actions">
                                    <button type="button" class="row-action row-action--edit" wire:click="editTask({{ $task->id }})">
                                        @include('partials.icon', ['name' => 'pencil'])
                                        <span>Edit</span>
                                    </button>
                                    <button type="button" class="row-action row-action--delete" wire:click="deleteTask({{ $task->id }})" wire:confirm="Delete this task?">
                                        @include('partials.icon', ['name' => 'trash'])
                                        <span>Delete</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="muted">No tasks found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tasks)
                {{ $tasks->links() }}
            @endif
        </section>
    @endif
</div>
