# WorkerHub

WorkerHub - клиент-серверное web-приложение для учета рабочих, смен и производственных задач.

Проект выполнен по теме варианта 3 "Рабочий" в рамках курсовой работы по разработке клиент-серверных приложений.

## Стек

- Frontend: React, JavaScript, Vite, HTML, CSS.
- Backend: PHP.
- API: REST API.
- Хранение данных: JSON-файлы в папке `Source/backend/data`.
- Клиентское хранилище: `localStorage`.
- Система контроля версий: Git.

## Возможности

- регистрация и вход пользователей;
- разделение доступа по ролям: рабочий, бригадир, администратор;
- просмотр списка пользователей;
- создание пользователя через обязательный endpoint `POST /users`;
- учет рабочих и бригад;
- просмотр и создание смен;
- просмотр, создание и завершение задач;
- сохранение выбранных фильтров интерфейса в `localStorage`;
- запись истории изменений задач в JSON-файл аудита.

## Структура проекта

```text
Source/backend/public/index.php     точка входа backend API
Source/backend/src/Router.php       маршрутизация HTTP-запросов
Source/backend/src/Controllers      контроллеры API
Source/backend/src/Models           работа с JSON-данными и бизнес-логика
Source/backend/src/Support          вспомогательные классы ответов и токенов
Source/backend/data                 JSON-файлы базы данных
Source/frontend                     React-приложение
```

## Запуск проекта

Установить зависимости:

```powershell
npm.cmd install
```

Запустить backend и frontend одновременно:

```powershell
npm.cmd run dev
```

Адрес backend:

```text
http://127.0.0.1:3000
```

Адрес frontend:

```text
http://127.0.0.1:5173
```

Также части проекта можно запускать отдельно:

```powershell
npm.cmd run backend
npm.cmd run frontend
```

## Обязательные endpoints

```text
GET  /users       получение списка пользователей
GET  /users/:id   получение пользователя по идентификатору
POST /users       создание пользователя
```

Пользователь содержит поля:

- `id` - уникальный идентификатор;
- `name` - имя пользователя;
- `email` - адрес электронной почты;
- `age` - возраст.

Поля `name` и `email` обязательны. Email проверяется на корректный формат.

## Основные endpoints WorkerHub

```text
POST       /auth/login
POST       /auth/register
GET        /brigades
GET        /workers
POST       /workers
PUT/PATCH  /workers/:id
DELETE     /workers/:id
GET        /shifts
POST       /shifts
PUT/PATCH  /shifts/:id
DELETE     /shifts/:id
GET        /tasks
POST       /tasks
PUT/PATCH  /tasks/:id
DELETE     /tasks/:id
POST       /tasks/:id/complete
GET        /stats/summary
GET        /stats/worker-schedule
GET        /stats/shift-workload
```

## Тестовые аккаунты

| Роль | Email | Пароль |
| --- | --- | --- |
| Администратор | `admin@workerhub.local` | `admin123` |
| Бригадир | `foreman@workerhub.local` | `foreman123` |
| Рабочий | `worker@workerhub.local` | `worker123` |
