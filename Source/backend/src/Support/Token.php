<?php

declare(strict_types=1);

namespace WorkerHub\Support;

final class Token
{
    private const SECRET = 'workerhub-coursework-secret';

    public static function create(array $payload): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload['exp'] = time() + 86400;

        $head = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_UNICODE));
        $body = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));
        $signature = self::sign($head . '.' . $body);

        return $head . '.' . $body . '.' . $signature;
    }

    public static function readFromHeader(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!str_starts_with($header, 'Bearer ')) {
            return null;
        }

        return self::verify(substr($header, 7));
    }

    public static function requireUser(): array
    {
        $user = self::readFromHeader();
        if ($user === null) {
            Response::error('Требуется токен авторизации', 401);
        }

        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            Response::error('Доступ запрещен', 403);
        }

        return $user;
    }

    private static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$head, $body, $signature] = $parts;
        if (!hash_equals(self::sign($head . '.' . $body), $signature)) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($body), true);
        if (!is_array($payload) || ($payload['exp'] ?? 0) < time()) {
            return null;
        }

        return $payload;
    }

    private static function sign(string $value): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', $value, self::SECRET, true));
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
