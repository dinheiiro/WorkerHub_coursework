<?php

declare(strict_types=1);

use WorkerHub\Controllers\AuthController;
use WorkerHub\Controllers\UserController;
use WorkerHub\Controllers\WorkerHubController;
use WorkerHub\Models\JsonStorage;
use WorkerHub\Models\TaskModel;
use WorkerHub\Models\UserModel;
use WorkerHub\Models\WorkerModel;
use WorkerHub\Models\ShiftModel;
use WorkerHub\Router;

$origin = $_SERVER['HTTP_ORIGIN'] ?? 'http://localhost:5173';
if (in_array($origin, ['http://localhost:5173', 'http://127.0.0.1:5173'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'WorkerHub\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$storage = new JsonStorage(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
$users = new UserModel($storage);
$workers = new WorkerModel($storage);
$shifts = new ShiftModel($storage);
$tasks = new TaskModel($storage);

$router = new Router(
    new AuthController($users),
    new UserController($users),
    new WorkerHubController($storage, $workers, $shifts, $tasks)
);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
