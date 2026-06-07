# Backend WorkerHub

Эта папка содержит серверную часть приложения WorkerHub.

Backend написан на PHP и предоставляет REST API для работы с пользователями, рабочими, сменами, задачами, бригадами и статистикой.

## Запуск

Через общий скрипт из корня проекта:

```powershell
npm.cmd run backend
```

Или напрямую через PHP:

```powershell
php -S 127.0.0.1:3000 -t Source/backend/public
```

Если используется XAMPP, можно запустить PHP так:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:3000 -t Source/backend/public
```

## Структура

```text
public/index.php              точка входа API
src/Router.php                маршрутизатор
src/Controllers/AuthController.php
src/Controllers/UserController.php
src/Controllers/WorkerHubController.php
src/Models/JsonStorage.php
src/Models/UserModel.php
src/Models/WorkerModel.php
src/Models/ShiftModel.php
src/Models/TaskModel.php
src/Support/Response.php
src/Support/Token.php
data/*.json                   JSON-хранилище приложения
```

## Основная логика

- `Router.php` сопоставляет HTTP-метод и адрес запроса с нужным контроллером.
- `AuthController.php` отвечает за регистрацию, вход и выдачу токена.
- `UserController.php` реализует обязательные endpoints `GET /users`, `GET /users/:id`, `POST /users`.
- `WorkerHubController.php` обрабатывает рабочих, смены, задачи, бригады и статистику.
- `JsonStorage.php` читает и записывает JSON-файлы.
- Модели содержат правила проверки данных и операции над сущностями.
- `Response.php` формирует JSON-ответы и ошибки.
- `Token.php` создает и проверяет простой токен авторизации.

## Хранение данных

Данные находятся в папке `data`:

```text
roles.json
users.json
workers.json
brigades.json
shifts.json
workTasks.json
taskAuditLog.json
```

Связи между сущностями выполняются через идентификаторы: `roleId`, `workerId`, `brigadeId`, `shiftId`, `assignedTo`.

## Обязательные endpoints

```text
GET  /users
GET  /users/:id
POST /users
```

При создании пользователя проверяются обязательные поля `name`, `email` и корректность email.
