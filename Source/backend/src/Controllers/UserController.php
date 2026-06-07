<?php

declare(strict_types=1);

namespace WorkerHub\Controllers;

use WorkerHub\Models\UserModel;
use WorkerHub\Support\Response;

final class UserController
{
    public function __construct(private readonly UserModel $users)
    {
    }

    public function index(): void
    {
        Response::json($this->users->all());
    }

    public function show(string $id): void
    {
        Response::json($this->users->byId($id));
    }

    public function create(): void
    {
        Response::json($this->users->create(Response::body()), 201);
    }
}
