<?php

namespace App\Support;

use App\Models\Task;
use App\Models\UserNotification;

class TaskNotifications
{
    public static function assigned(Task $task): void
    {
        UserNotification::query()->create([
            'user_id' => $task->assigned_to,
            'type' => 'task_assigned',
            'title' => 'New task: '.$task->title,
            'body' => self::body($task),
            'module_key' => 'tasks',
            'feature_key' => (string) $task->id,
            'read_at' => null,
        ]);
    }

    public static function statusChanged(Task $task, string $actorName): void
    {
        // No one to tell, or the assigner is the same person
        if (! $task->assigned_by || $task->assigned_by === $task->assigned_to) {
            return;
        }

        // Admin changed the status themselves — skip self notice
        if ((int) $task->assigned_by === (int) auth()->id()) {
            return;
        }

        $type = 'task_updated';
        $title = 'Task '.$task->statusLabel().': '.$task->title;

        if ($task->status === 'done') {
            $type = 'task_done';
            $title = 'Task done: '.$task->title;
        }

        UserNotification::query()->create([
            'user_id' => $task->assigned_by,
            'type' => $type,
            'title' => $title,
            'body' => $actorName.' — '.self::body($task),
            'module_key' => 'tasks',
            'feature_key' => (string) $task->id,
            'read_at' => null,
        ]);
    }

    private static function body(Task $task): string
    {
        $text = $task->priorityLabel().' priority · Due '.$task->due_date->format('d M Y');

        if ($task->staff_note) {
            $text .= ' · '.$task->staff_note;
        }

        return $text;
    }
}
