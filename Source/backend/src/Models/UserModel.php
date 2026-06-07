<?php

declare(strict_types=1);

namespace WorkerHub\Models;

use WorkerHub\Support\Response;
use WorkerHub\Support\Token;

final class UserModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        return array_map(fn (array $user) => $this->publicUser($user), $this->storage->users());
    }

    public function byId(string $id): array
    {
        return $this->publicUser($this->storage->findById($this->storage->users(), $id, 'User'));
    }

    public function create(array $data, string $defaultRole = 'WORKER'): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? 'worker123');
        $roleName = (string)($data['role'] ?? $defaultRole);
        $age = isset($data['age']) && $data['age'] !== '' ? (int)$data['age'] : null;

        if (strlen($name) < 2) {
            Response::error('Имя должно содержать не менее 2 символов');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Почта должна быть корректной');
        }
        if (strlen($password) < 6) {
            Response::error('Пароль должен содержать не менее 6 символов');
        }
        if ($age !== null && $age < 14) {
            Response::error('Возраст должен быть не меньше 14');
        }

        $users = $this->storage->users();
        foreach ($users as $user) {
            if (strtolower((string)$user['email']) === $email) {
                Response::error('Пользователь с такой почтой уже существует', 409);
            }
        }

        $role = $this->roleByName($roleName);
        $now = gmdate('c');
        $user = [
            'id' => 'user-' . bin2hex(random_bytes(8)),
            'name' => $name,
            'email' => $email,
            'age' => $age,
            'passwordHash' => $this->hashPassword($password),
            'roleId' => $role['id'],
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        $users[] = $user;
        $this->storage->writeUsers($users);

        return $this->publicUser($user);
    }

    public function login(string $email, string $password): array
    {
        foreach ($this->storage->users() as $user) {
            if (strtolower((string)$user['email']) === strtolower($email)
                && ($user['passwordHash'] ?? '') === $this->hashPassword($password)) {
                $public = $this->publicUser($user);
                return [
                    'token' => Token::create([
                        'sub' => $public['id'],
                        'email' => $public['email'],
                        'role' => $public['role'],
                        'name' => $public['name'],
                    ]),
                    'user' => $public,
                ];
            }
        }

        Response::error('Неверная почта или пароль', 401);
    }

    public function publicUser(array $user): array
    {
        $role = $this->storage->findById($this->storage->roles(), (string)$user['roleId'], 'Role');
        unset($user['passwordHash']);
        $user['role'] = $role['name'];
        return $user;
    }

    public function hashPassword(string $password): string
    {
        return hash('sha256', $password);
    }

    private function roleByName(string $roleName): array
    {
        foreach ($this->storage->roles() as $role) {
            if (($role['name'] ?? '') === $roleName) {
                return $role;
            }
        }

        Response::error('Указанная роль не существует: ' . $roleName, 409);
    }
}
