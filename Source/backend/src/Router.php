<?php

declare(strict_types=1);

namespace WorkerHub;

use WorkerHub\Controllers\AuthController;
use WorkerHub\Controllers\UserController;
use WorkerHub\Controllers\WorkerHubController;
use WorkerHub\Support\Response;

final class Router
{
    public function __construct(
        private readonly AuthController $auth,
        private readonly UserController $users,
        private readonly WorkerHubController $workerHub,
    ) {
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = trim((string)parse_url($uri, PHP_URL_PATH), '/');
        $parts = $path === '' ? [] : explode('/', $path);

        try {
            if ($method === 'POST' && $path === 'auth/login') {
                $this->auth->login();
            }
            if ($method === 'POST' && $path === 'auth/register') {
                $this->auth->register();
            }

            if ($method === 'GET' && $path === 'users') {
                $this->users->index();
            }
            if ($method === 'POST' && $path === 'users') {
                $this->users->create();
            }
            if ($method === 'GET' && count($parts) === 2 && $parts[0] === 'users') {
                $this->users->show($parts[1]);
            }

            if ($method === 'GET' && $path === 'brigades') {
                $this->workerHub->brigades();
            }
            if ($method === 'GET' && $path === 'workers') {
                $this->workerHub->workers();
            }
            if ($method === 'POST' && $path === 'workers') {
                $this->workerHub->createWorker();
            }
            if (in_array($method, ['PUT', 'PATCH'], true) && count($parts) === 2 && $parts[0] === 'workers') {
                $this->workerHub->updateWorker($parts[1]);
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'workers') {
                $this->workerHub->deleteWorker($parts[1]);
            }
            if ($method === 'GET' && $path === 'shifts') {
                $this->workerHub->shifts();
            }
            if ($method === 'POST' && $path === 'shifts') {
                $this->workerHub->createShift();
            }
            if (in_array($method, ['PUT', 'PATCH'], true) && count($parts) === 2 && $parts[0] === 'shifts') {
                $this->workerHub->updateShift($parts[1]);
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'shifts') {
                $this->workerHub->deleteShift($parts[1]);
            }
            if ($method === 'GET' && $path === 'tasks') {
                $this->workerHub->tasks();
            }
            if ($method === 'POST' && $path === 'tasks') {
                $this->workerHub->createTask();
            }
            if (in_array($method, ['PUT', 'PATCH'], true) && count($parts) === 2 && $parts[0] === 'tasks') {
                $this->workerHub->updateTask($parts[1]);
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'tasks') {
                $this->workerHub->deleteTask($parts[1]);
            }
            if ($method === 'POST' && count($parts) === 3 && $parts[0] === 'tasks' && $parts[2] === 'complete') {
                $this->workerHub->completeTask($parts[1]);
            }
            if ($method === 'GET' && $path === 'stats/summary') {
                $this->workerHub->summary();
            }
            if ($method === 'GET' && $path === 'stats/worker-schedule') {
                $this->workerHub->workerSchedule();
            }
            if ($method === 'GET' && $path === 'stats/shift-workload') {
                $this->workerHub->shiftWorkload();
            }
        } catch (\Throwable $exception) {
            Response::error($exception->getMessage(), 500);
        }

        Response::error('Маршрут не найден', 404);
    }
}
