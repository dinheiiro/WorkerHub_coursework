<?php

declare(strict_types=1);

namespace WorkerHub\Controllers;

use WorkerHub\Models\UserModel;
use WorkerHub\Support\Response;

final class AuthController
{
    public function __construct(private readonly UserModel $users)
    {
    }

    public function login(): void
    {
        $body = Response::body();
        $email = (string)($body['email'] ?? '');
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::error('Укажите почту и пароль');
        }

        Response::json($this->users->login($email, $password));
    }

    public function register(): void
    {
        $body = Response::body();
        $user = $this->users->create($body, 'WORKER');
        Response::json($this->users->login($user['email'], (string)($body['password'] ?? 'worker123')), 201);
    }
}
