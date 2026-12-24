<div
    class="master-page"
    @if (! $denied)
        wire:poll.10s.visible
    @endif
    @portal-feature-shown.window="
        if ($event.detail && $event.detail.module === 'tasks' && $event.detail.feature === 'my') {
            $wire.$refresh();
        }
    "
>
    @if ($denied)
        <div class="panel empty-card">
            <h3>No access</h3>
            <p>Tasks are only for office users.</p>
        </div>
    @else
        @if ($successMessage !== '')
            <div
                class="portal-toast portal-toast--{{ $toastType }}"
                wire:key="my-tasks-toast-{{ $toastVersion }}"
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

        @if ($editingId)
            <section class="panel master-form-panel">
                <div class="panel__header">
                    <div>
                        <p class="panel__eyebrow">MY TASKS</p>
                        <h3>Update task</h3>
                    </div>
                </div>

                <form class="master-form" wire:submit="saveTask">
                    <label>
                        Status
                        <select wire:model="status">
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Note
                        <textarea class="visitor-textarea" wire:model="staff_note" rows="3" placeholder="Optional update for admin" maxlength="500"></textarea>
                        @error('staff_note') <span class="master-error">{{ $message }}</span> @enderror
                    </label>

                    <div class="master-form__actions">
                        <button type="submit" class="button button--soft">Save update</button>
                        <button type="button" class="button button--ghost" wire:click="cancelEdit">Cancel</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="panel master-list-panel">
            <div class="panel__header">
                <div>
                    <p class="panel__eyebrow">TASKS</p>
                    <h3>My tasks</h3>
                </div>

                <div class="visitors-toolbar">
                    <select class="visitors-toolbar__select" wire:model.live="statusFilter" aria-label="Status filter">
                        <option value="open">Open</option>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In progress</option>
                        <option value="done">Done</option>
                        <option value="">All</option>
                    </select>

                    <label class="master-search">
                        <span class="master-search__icon" aria-hidden="true">
                            @include('partials.icon', ['name' => 'search'])
                        </span>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search tasks..." aria-label="Search my tasks">
                    </label>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>Priority</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Assigned by</th>
                            <th>Note</th>
                            <th class="master-actions-heading">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tasks as $task)
                            <tr wire:key="my-task-{{ $task->id }}">
                                <td>
                                    <strong>{{ $task->title }}</strong>
                                    @if ($task->details)
                                        <div class="muted">{{ $task->details }}</div>
                                    @endif
                                </td>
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
                                <td>{{ $task->assigner?->name ?? '—' }}</td>
                                <td>{{ $task->staff_note ?: '—' }}</td>
                                <td class="master-row-actions">
                                    <button type="button" class="row-action row-action--edit" wire:click="editTask({{ $task->id }})">
                                        @include('partials.icon', ['name' => 'pencil'])
                                        <span>Update</span>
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
