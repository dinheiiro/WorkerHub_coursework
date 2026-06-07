<?php

declare(strict_types=1);

namespace WorkerHub\Models;

use WorkerHub\Support\Response;

final class ShiftModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        $workers = $this->storage->workers();
        $brigades = $this->storage->brigades();

        return array_map(function (array $shift) use ($workers, $brigades): array {
            $shift['durationHours'] = $this->duration($shift['startTime'], $shift['endTime']);
            $shift['worker'] = $this->findOptional($workers, $shift['workerId']);
            $shift['brigade'] = $this->findOptional($brigades, $shift['brigadeId']);
            return $shift;
        }, $this->storage->shifts());
    }

    public function create(array $data): array
    {
        foreach (['workerId', 'brigadeId', 'date', 'startTime', 'endTime', 'location'] as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                Response::error('Заполните обязательное поле: ' . $field);
            }
        }

        $this->storage->findById($this->storage->workers(), (string)$data['workerId'], 'Worker');
        $this->storage->findById($this->storage->brigades(), (string)$data['brigadeId'], 'Brigade');
        $this->validateTime((string)$data['startTime'], (string)$data['endTime']);
        $this->ensureNoOverlap($data);

        $now = gmdate('c');
        $shift = [
            'id' => 'shift-' . bin2hex(random_bytes(8)),
            'workerId' => (string)$data['workerId'],
            'brigadeId' => (string)$data['brigadeId'],
            'date' => (string)$data['date'],
            'startTime' => (string)$data['startTime'],
            'endTime' => (string)$data['endTime'],
            'location' => (string)$data['location'],
            'status' => $data['status'] ?? 'PLANNED',
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        $shifts = $this->storage->shifts();
        $shifts[] = $shift;
        $this->storage->writeShifts($shifts);

        return $shift;
    }

    public function update(string $id, array $data): array
    {
        $shifts = $this->storage->shifts();
        foreach ($shifts as $index => $shift) {
            if (($shift['id'] ?? '') !== $id) {
                continue;
            }

            $updated = array_merge($shift, array_filter([
                'workerId' => $data['workerId'] ?? null,
                'brigadeId' => $data['brigadeId'] ?? null,
                'date' => $data['date'] ?? null,
                'startTime' => $data['startTime'] ?? null,
                'endTime' => $data['endTime'] ?? null,
                'location' => $data['location'] ?? null,
                'status' => $data['status'] ?? null,
            ], static fn (mixed $value): bool => $value !== null));

            foreach (['workerId', 'brigadeId', 'date', 'startTime', 'endTime', 'location'] as $field) {
                if (trim((string)($updated[$field] ?? '')) === '') {
                    Response::error('Заполните обязательное поле: ' . $field);
                }
            }

            $this->storage->findById($this->storage->workers(), (string)$updated['workerId'], 'Worker');
            $this->storage->findById($this->storage->brigades(), (string)$updated['brigadeId'], 'Brigade');
            $this->validateTime((string)$updated['startTime'], (string)$updated['endTime']);
            $this->ensureNoOverlap($updated, $id);

            $updated['updatedAt'] = gmdate('c');
            $shifts[$index] = $updated;
            $this->storage->writeShifts($shifts);
            return $updated;
        }

        Response::error('Смена не найдена: ' . $id, 404);
    }

    public function delete(string $id): array
    {
        $shifts = $this->storage->shifts();
        foreach ($shifts as $index => $shift) {
            if (($shift['id'] ?? '') !== $id) {
                continue;
            }

            array_splice($shifts, $index, 1);
            $this->storage->writeShifts($shifts);
            return ['deleted' => true, 'id' => $id];
        }

        Response::error('Смена не найдена: ' . $id, 404);
    }

    public function duration(string $startTime, string $endTime): float
    {
        return round(($this->toMinutes($endTime) - $this->toMinutes($startTime)) / 60, 1);
    }

    private function validateTime(string $startTime, string $endTime): void
    {
        if ($this->toMinutes($startTime) >= $this->toMinutes($endTime)) {
            Response::error('Время окончания смены должно быть позже времени начала');
        }
    }

    private function ensureNoOverlap(array $data, ?string $excludeId = null): void
    {
        $start = $this->toMinutes((string)$data['startTime']);
        $end = $this->toMinutes((string)$data['endTime']);

        foreach ($this->storage->shifts() as $shift) {
            if ($excludeId !== null && ($shift['id'] ?? '') === $excludeId) {
                continue;
            }
            if ($shift['workerId'] !== $data['workerId'] || $shift['date'] !== $data['date']) {
                continue;
            }

            if ($start < $this->toMinutes($shift['endTime']) && $end > $this->toMinutes($shift['startTime'])) {
                Response::error('У рабочего уже есть смена в это время');
            }
        }
    }

    private function toMinutes(string $time): int
    {
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            Response::error('Время должно быть указано в формате ЧЧ:ММ');
        }
        [$hours, $minutes] = array_map('intval', explode(':', $time));
        if ($hours > 23 || $minutes > 59) {
            Response::error('Укажите корректное время');
        }
        return $hours * 60 + $minutes;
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
