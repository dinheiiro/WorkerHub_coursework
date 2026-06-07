<?php

declare(strict_types=1);

namespace WorkerHub\Models;

use WorkerHub\Support\Response;

final class WorkerModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        $users = $this->storage->users();
        $brigades = $this->storage->brigades();

        return array_map(static function (array $worker) use ($users, $brigades): array {
            $worker['user'] = self::findOptional($users, $worker['userId'] ?? null);
            if (is_array($worker['user'])) {
                unset($worker['user']['passwordHash']);
            }
            $worker['brigade'] = self::findOptional($brigades, $worker['brigadeId'] ?? null);
            return $worker;
        }, $this->storage->workers());
    }

    public function create(array $data): array
    {
        $brigadeId = (string)($data['brigadeId'] ?? '');
        $position = trim((string)($data['position'] ?? ''));
        $qualification = trim((string)($data['qualification'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));

        if ($brigadeId === '' || $position === '' || $qualification === '' || $phone === '') {
            Response::error('Укажите бригаду, должность, квалификацию и телефон');
        }

        $this->storage->findById($this->storage->brigades(), $brigadeId, 'Brigade');
        if (!empty($data['userId'])) {
            $this->storage->findById($this->storage->users(), (string)$data['userId'], 'User');
        }

        $now = gmdate('c');
        $worker = [
            'id' => 'worker-' . bin2hex(random_bytes(8)),
            'userId' => $data['userId'] ?: null,
            'brigadeId' => $brigadeId,
            'position' => $position,
            'qualification' => $qualification,
            'phone' => $phone,
            'status' => $data['status'] ?? 'ACTIVE',
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        $workers = $this->storage->workers();
        $workers[] = $worker;
        $this->storage->writeWorkers($workers);

        return $worker;
    }

    public function update(string $id, array $data): array
    {
        $workers = $this->storage->workers();
        foreach ($workers as $index => $worker) {
            if (($worker['id'] ?? '') !== $id) {
                continue;
            }

            $updated = array_merge($worker, array_filter([
                'userId' => array_key_exists('userId', $data) ? ($data['userId'] ?: null) : null,
                'brigadeId' => $data['brigadeId'] ?? null,
                'position' => $data['position'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? null,
            ], static fn (mixed $value): bool => $value !== null));

            if (!empty($updated['userId'])) {
                $this->storage->findById($this->storage->users(), (string)$updated['userId'], 'User');
            }
            $this->storage->findById($this->storage->brigades(), (string)$updated['brigadeId'], 'Brigade');
            foreach (['brigadeId', 'position', 'qualification', 'phone'] as $field) {
                if (trim((string)($updated[$field] ?? '')) === '') {
                    Response::error('Заполните обязательное поле: ' . $field);
                }
            }

            $updated['updatedAt'] = gmdate('c');
            $workers[$index] = $updated;
            $this->storage->writeWorkers($workers);
            return $updated;
        }

        Response::error('Рабочий не найден: ' . $id, 404);
    }

    public function delete(string $id): array
    {
        $workers = $this->storage->workers();
        foreach ($workers as $index => $worker) {
            if (($worker['id'] ?? '') !== $id) {
                continue;
            }

            array_splice($workers, $index, 1);
            $this->storage->writeWorkers($workers);
            return ['deleted' => true, 'id' => $id];
        }

        Response::error('Рабочий не найден: ' . $id, 404);
    }

    private static function findOptional(array $records, mixed $id): ?array
    {
        foreach ($records as $record) {
            if (($record['id'] ?? null) === $id) {
                return $record;
            }
        }

        return null;
    }
}
