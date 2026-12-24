<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $fillable = [
        'title',
        'details',
        'assigned_to',
        'assigned_by',
        'priority',
        'due_date',
        'status',
        'staff_note',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            'pending' => 'Pending',
            'in_progress' => 'In progress',
            'done' => 'Done',
        ];
    }

    public static function priorityOptions(): array
    {
        return [
            'high' => 'High',
            'medium' => 'Medium',
            'low' => 'Low',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function priorityLabel(): string
    {
        return self::priorityOptions()[$this->priority] ?? $this->priority;
    }

    public function statusClass(): string
    {
        if ($this->status === 'done') {
            return 'status--ready';
        }

        if ($this->status === 'in_progress') {
            return 'status--interview';
        }

        return 'status--screening';
    }

    public function isOverdue(): bool
    {
        if ($this->status === 'done') {
            return false;
        }

        if (! $this->due_date) {
            return false;
        }

        return $this->due_date->lt(now()->startOfDay());
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
