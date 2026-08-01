# Task Management API

A RESTful API for managing projects and tasks, built with Laravel 11 and Sanctum.

## Features

- Token authentication (Sanctum): register, login, logout
- Projects: CRUD, scoped to the authenticated user, soft deletes
- Tasks: CRUD nested under a project, filter by status/priority, search by title, soft deletes
- Dashboard endpoint with project/task totals
- Authorization via policies (a user can only see/manage their own data)
- Form Request validation, API Resources, pagination
- Service layer for business logic (controllers stay thin)
- Queue job that notifies a project owner when one of their tasks becomes overdue
- Feature test suite (PHPUnit)
- OpenAPI 3.0 spec (`openapi.yaml`) and a Postman collection (`postman_collection.json`)
- Docker Compose setup (app + nginx + mysql + queue worker)

## Tech stack

Laravel 11, PHP 8.2+, Sanctum, MySQL 8.

## Installation

### Option A: Docker

> The Docker config (Dockerfile, docker-compose.yml, entrypoint script) was written and syntax-validated but **not build-tested end-to-end**, since no Docker daemon was available in the environment this was built in. Please report back if `docker compose up` needs any fixes.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

The API is then available at `http://localhost:8000/api`. A queue worker container is already running and will process the overdue-task notification job (see below).

### Option B: Local PHP

Requirements: PHP 8.2+, Composer, MySQL (or any Laravel-supported DB).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and point `DB_*` at your database (defaults to MySQL, database `task_management`), then:

```bash
php artisan migrate --seed
php artisan serve
```

The API is now available at `http://localhost:8000/api`.

## Demo credentials

The seeder creates a demo account plus several other users, each with their own projects/tasks (including some overdue ones, to populate the dashboard):

```
email:    dev.karimgouda@gmail.com
password: password
```

## Running tests

Feature tests run against an in-memory SQLite database (configured in `phpunit.xml`), independent of whatever DB you configured in `.env`:

```bash
php artisan test
```

## The overdue-task notification job (bonus)

`php artisan app:mark-overdue-tasks` finds tasks whose due date has passed (and that haven't been notified yet), and dispatches a queued job that emails the project's owner, then stamps the task so it isn't notified twice. It's scheduled to run hourly (`routes/console.php`).

To run it locally:

```bash
php artisan app:mark-overdue-tasks   # dispatch notifications for currently-overdue tasks
php artisan queue:work               # process the queue (or queue:work --stop-when-empty for a one-off run)
```

Mail is sent via the `log` driver by default, so notifications land in `storage/logs/laravel.log` instead of a real inbox — convenient for reviewing without SMTP setup. To actually run the scheduler continuously, run `php artisan schedule:work` alongside the queue worker.

## API documentation

- [`openapi.yaml`](openapi.yaml) — full OpenAPI 3.0 spec (import into Swagger UI / Redoc / Postman)
- [`postman_collection.json`](postman_collection.json) — ready-to-import Postman collection. The `base_url` collection variable defaults to `http://localhost:8000/api`; login/register requests auto-save the returned token into the `token` variable, and creating a project/task auto-saves `project_id`/`task_id`.

### Endpoint summary

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/register` | Register a new user |
| POST | `/api/login` | Log in, get a token |
| POST | `/api/logout` | Revoke the current token |
| GET | `/api/user` | Current authenticated user |
| GET | `/api/dashboard` | Project/task totals for the current user |
| GET | `/api/projects` | List your projects (paginated) |
| POST | `/api/projects` | Create a project |
| GET | `/api/projects/{project}` | View a project |
| PUT/PATCH | `/api/projects/{project}` | Update a project |
| DELETE | `/api/projects/{project}` | Delete a project (soft delete, cascades to its tasks) |
| GET | `/api/projects/{project}/tasks` | List a project's tasks (paginated; `?status=`, `?priority=`, `?search=`) |
| POST | `/api/projects/{project}/tasks` | Create a task |
| GET | `/api/projects/{project}/tasks/{task}` | View a task |
| PUT/PATCH | `/api/projects/{project}/tasks/{task}` | Update a task |
| DELETE | `/api/projects/{project}/tasks/{task}` | Delete a task |

All routes except register/login require `Authorization: Bearer <token>`.

## Design notes

- **Service layer, no repository layer.** `ProjectService`/`TaskService`/`DashboardService` hold the query/business logic; controllers just validate (via Form Requests), authorize (via policies), and delegate. A repository layer on top of Eloquent was left out intentionally — Eloquent models already are the data-access abstraction, and adding another layer over them here would just be indirection without a corresponding benefit.
- **Authorization** is enforced by `ProjectPolicy`/`TaskPolicy` (a task's ownership resolves through its project), checked either in the Form Request's `authorize()` method or explicitly in the controller for actions without a body (`show`, `destroy`).
- **Soft deletes** cascade manually: deleting a project soft-deletes its tasks too (see `Project::booted()`), since a DB-level `ON DELETE CASCADE` wouldn't fire for a soft delete.
- **Task routes are scoped** (`Route::apiResource('projects.tasks', ...)->scoped(...)`) so a task ID that doesn't belong to the project in the URL 404s, even if both belong to the same user.
