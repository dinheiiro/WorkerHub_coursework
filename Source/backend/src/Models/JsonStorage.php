<?php

declare(strict_types=1);

namespace WorkerHub\Models;

use WorkerHub\Support\Response;

final class JsonStorage
{
    public function __construct(private readonly string $dataDir)
    {
    }

    public function roles(): array
    {
        return $this->read('roles');
    }

    public function users(): array
    {
        return $this->read('users');
    }

    public function workers(): array
    {
        return $this->read('workers');
    }

    public function brigades(): array
    {
        return $this->read('brigades');
    }

    public function shifts(): array
    {
        return $this->read('shifts');
    }

    public function tasks(): array
    {
        return $this->read('workTasks');
    }

    public function auditLog(): array
    {
        return $this->read('taskAuditLog');
    }

    public function writeUsers(array $records): void
    {
        $this->write('users', $records);
    }

    public function writeWorkers(array $records): void
    {
        $this->write('workers', $records);
    }

    public function writeShifts(array $records): void
    {
        $this->write('shifts', $records);
    }

    public function writeTasks(array $records): void
    {
        $this->write('workTasks', $records);
    }

    public function writeAuditLog(array $records): void
    {
        $this->write('taskAuditLog', $records);
    }

    public function findById(array $records, string $id, string $entity): array
    {
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                return $record;
            }
        }

        Response::error('Запись не найдена: ' . $entity . ' ' . $id, 404);
    }

    private function read(string $name): array
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            return [];
        }

        $content = file_get_contents($path);
        $records = json_decode($content ?: '[]', true);
        return is_array($records) ? $records : [];
    }

    private function write(string $name, array $records): void
    {
        $path = $this->path($name);
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($records, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL);
        rename($tmp, $path);
    }

    private function path(string $name): string
    {
        return $this->dataDir . DIRECTORY_SEPARATOR . $name . '.json';
    }
}
