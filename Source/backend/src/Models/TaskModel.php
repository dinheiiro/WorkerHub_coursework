<?php

declare(strict_types=1);

namespace WorkerHub\Models;

use WorkerHub\Support\Response;

final class TaskModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        $workers = $this->storage->workers();
        $brigades = $this->storage->brigades();
        $shifts = $this->storage->shifts();

        return array_map(function (array $task) use ($workers, $brigades, $shifts): array {
            $task['worker'] = $this->findOptional($workers, $task['assignedTo']);
            $task['brigade'] = $this->findOptional($brigades, $task['brigadeId']);
            $task['shift'] = $this->findOptional($shifts, $task['shiftId']);
            return $task;
        }, $this->storage->tasks());
    }

    public function create(array $data, array $user): array
    {
        foreach (['title', 'description', 'assignedTo', 'brigadeId', 'shiftId'] as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                Response::error('Заполните обязательное поле: ' . $field);
            }
        }

        $this->ensureRelations($data);

        $now = gmdate('c');
        $task = [
            'id' => 'task-' . bin2hex(random_bytes(8)),
            'title' => (string)$data['title'],
            'description' => (string)$data['description'],
            'assignedTo' => (string)$data['assignedTo'],
            'brigadeId' => (string)$data['brigadeId'],
            'shiftId' => (string)$data['shiftId'],
            'priority' => $data['priority'] ?? 'MEDIUM',
            'status' => $data['status'] ?? 'NEW',
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        $tasks = $this->storage->tasks();
        $tasks[] = $task;
        $this->storage->writeTasks($tasks);
        $this->audit($task['id'], 'NEW', $task['status'], (string)($user['sub'] ?? 'system'));

        return $task;
    }

    public function complete(string $id, array $user): array
    {
        $tasks = $this->storage->tasks();
        foreach ($tasks as $index => $task) {
            if (($task['id'] ?? '') !== $id) {
                continue;
            }

            $old = $task['status'];
            $tasks[$index]['status'] = 'DONE';
            $tasks[$index]['updatedAt'] = gmdate('c');
            $this->storage->writeTasks($tasks);
            $this->audit($id, $old, 'DONE', (string)($user['sub'] ?? 'system'));

            return $tasks[$index];
        }

        Response::error('Задача не найдена: ' . $id, 404);
    }

    public function update(string $id, array $data, array $user): array
    {
        $tasks = $this->storage->tasks();
        foreach ($tasks as $index => $task) {
            if (($task['id'] ?? '') !== $id) {
                continue;
            }

            $updated = array_merge($task, array_filter([
                'title' => $data['title'] ?? null,
                'description' => $data['description'] ?? null,
                'assignedTo' => $data['assignedTo'] ?? null,
                'brigadeId' => $data['brigadeId'] ?? null,
                'shiftId' => $data['shiftId'] ?? null,
                'priority' => $data['priority'] ?? null,
                'status' => $data['status'] ?? null,
            ], static fn (mixed $value): bool => $value !== null));

            foreach (['title', 'description', 'assignedTo', 'brigadeId', 'shiftId'] as $field) {
                if (trim((string)($updated[$field] ?? '')) === '') {
                    Response::error('Заполните обязательное поле: ' . $field);
                }
            }

            $this->ensureRelations($updated);
            $oldStatus = (string)$task['status'];
            $updated['updatedAt'] = gmdate('c');
            $tasks[$index] = $updated;
            $this->storage->writeTasks($tasks);
            $this->audit($id, $oldStatus, (string)$updated['status'], (string)($user['sub'] ?? 'system'));
            return $updated;
        }

        Response::error('Задача не найдена: ' . $id, 404);
    }

    public function delete(string $id): array
    {
        $tasks = $this->storage->tasks();
        foreach ($tasks as $index => $task) {
            if (($task['id'] ?? '') !== $id) {
                continue;
            }

            array_splice($tasks, $index, 1);
            $this->storage->writeTasks($tasks);
            return ['deleted' => true, 'id' => $id];
        }

        Response::error('Задача не найдена: ' . $id, 404);
    }

    public function countActiveForWorker(string $workerId): int
    {
        return count(array_filter($this->storage->tasks(), static function (array $task) use ($workerId): bool {
            return ($task['assignedTo'] ?? '') === $workerId
                && in_array($task['status'] ?? '', ['NEW', 'IN_PROGRESS'], true);
        }));
    }

    private function ensureRelations(array $data): void
    {
        $worker = $this->storage->findById($this->storage->workers(), (string)$data['assignedTo'], 'Worker');
        $shift = $this->storage->findById($this->storage->shifts(), (string)$data['shiftId'], 'Shift');
        $this->storage->findById($this->storage->brigades(), (string)$data['brigadeId'], 'Brigade');

        if (($shift['workerId'] ?? '') !== ($worker['id'] ?? '')) {
            Response::error('Смена задачи должна принадлежать выбранному рабочему');
        }
    }

    private function audit(string $taskId, string $oldStatus, string $newStatus, string $userId): void
    {
        if ($oldStatus === $newStatus) {
            return;
        }

        $records = $this->storage->auditLog();
        $records[] = [
            'id' => 'audit-' . bin2hex(random_bytes(8)),
            'taskId' => $taskId,
            'oldStatus' => $oldStatus,
            'newStatus' => $newStatus,
            'changedBy' => $userId,
            'changedAt' => gmdate('c'),
        ];
        $this->storage->writeAuditLog($records);
    }

    private function findOptional(array $records, string $id): ?array
    {
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                return $record;
            }
        }

        return null;
    }
}
