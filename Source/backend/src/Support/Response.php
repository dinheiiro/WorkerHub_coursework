<?php

declare(strict_types=1);

namespace WorkerHub\Support;

final class Response
{
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function error(string $message, int $status = 400): void
    {
        self::json([
            'timestamp' => gmdate('c'),
            'status' => $status,
            'error' => ['message' => $message],
        ], $status);
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            self::error('Тело запроса должно быть корректным JSON', 400);
        }

        return $data;
    }
}
