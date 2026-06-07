<?php

declare(strict_types=1);

namespace WorkerHub\Controllers;

use WorkerHub\Models\JsonStorage;
use WorkerHub\Models\ShiftModel;
use WorkerHub\Models\TaskModel;
use WorkerHub\Models\WorkerModel;
use WorkerHub\Support\Response;
use WorkerHub\Support\Token;

final class WorkerHubController
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly WorkerModel $workers,
        private readonly ShiftModel $shifts,
        private readonly TaskModel $tasks,
    ) {
    }

    public function brigades(): void
    {
        Token::requireUser();
        Response::json($this->storage->brigades());
    }

    public function workers(): void
    {
        Token::requireUser();
        Response::json($this->workers->all());
    }

    public function createWorker(): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->workers->create(Response::body()), 201);
    }

    public function updateWorker(string $id): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->workers->update($id, Response::body()));
    }

    public function deleteWorker(string $id): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->workers->delete($id));
    }

    public function shifts(): void
    {
        Token::requireUser();
        Response::json($this->shifts->all());
    }

    public function createShift(): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->shifts->create(Response::body()), 201);
    }

    public function updateShift(string $id): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->shifts->update($id, Response::body()));
    }

    public function deleteShift(string $id): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->shifts->delete($id));
    }

    public function tasks(): void
    {
        Token::requireUser();
        Response::json($this->tasks->all());
    }

    public function createTask(): void
    {
        $user = Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->tasks->create(Response::body(), $user), 201);
    }

    public function updateTask(string $id): void
    {
        $user = Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->tasks->update($id, Response::body(), $user));
    }

    public function deleteTask(string $id): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        Response::json($this->tasks->delete($id));
    }

    public function completeTask(string $id): void
    {
        $user = Token::requireUser();
        Response::json($this->tasks->complete($id, $user));
    }

    public function summary(): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        $tasks = $this->storage->tasks();
        Response::json([
            'users' => count($this->storage->users()),
            'workers' => count($this->storage->workers()),
            'brigades' => count($this->storage->brigades()),
            'shifts' => count($this->storage->shifts()),
            'activeTasks' => count(array_filter($tasks, static fn (array $task): bool => in_array($task['status'] ?? '', ['NEW', 'IN_PROGRESS'], true))),
            'completedTasks' => count(array_filter($tasks, static fn (array $task): bool => ($task['status'] ?? '') === 'DONE')),
            'auditEvents' => count($this->storage->auditLog()),
        ]);
    }

    public function workerSchedule(): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        $workers = $this->storage->workers();
        $users = $this->storage->users();
        $result = [];

        foreach ($this->storage->shifts() as $shift) {
            $worker = $this->findOptional($workers, $shift['workerId']);
            $account = $worker && !empty($worker['userId']) ? $this->findOptional($users, $worker['userId']) : null;
            $result[] = [
                'shiftId' => $shift['id'],
                'date' => $shift['date'],
                'time' => $shift['startTime'] . '-' . $shift['endTime'],
                'durationHours' => $this->shifts->duration($shift['startTime'], $shift['endTime']),
                'location' => $shift['location'],
                'workerId' => $worker['id'] ?? null,
                'workerName' => $account['name'] ?? ($worker['position'] ?? 'Worker'),
                'status' => $shift['status'],
            ];
        }

        Response::json($result);
    }

    public function shiftWorkload(): void
    {
        Token::requireRole(['ADMIN', 'FOREMAN']);
        $result = [];
        foreach ($this->storage->shifts() as $shift) {
            $tasks = array_values(array_filter($this->storage->tasks(), static fn (array $task): bool => ($task['shiftId'] ?? '') === $shift['id']));
            $result[] = [
                'shiftId' => $shift['id'],
                'date' => $shift['date'],
                'location' => $shift['location'],
                'totalTasks' => count($tasks),
                'activeTasks' => count(array_filter($tasks, static fn (array $task): bool => in_array($task['status'] ?? '', ['NEW', 'IN_PROGRESS'], true))),
                'completedTasks' => count(array_filter($tasks, static fn (array $task): bool => ($task['status'] ?? '') === 'DONE')),
            ];
        }

        Response::json($result);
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
