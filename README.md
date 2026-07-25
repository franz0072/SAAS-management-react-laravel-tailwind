# FlowBoard

Multi-tenant **project management SaaS** built with **Laravel 13**, **Sanctum REST APIs**, **React**, and **Tailwind CSS**.

Designed as a portfolio / GitHub / resume project that demonstrates workspace tenancy, RBAC, Kanban boards, and clean API + SPA architecture.

## Stack

| Layer | Tech |
|-------|------|
| API | Laravel 13 · Sanctum (Bearer tokens) · Eloquent · Policies · Service layer |
| SPA | React 19 · TypeScript · Vite · React Router · Axios · Tailwind 4 |
| DB | SQLite by default (MySQL-ready) |

## Features (v1)

- Auth: register, login, logout, profile update
- Multi-tenant workspaces (owner creates workspace on signup)
- Roles: `owner` · `admin` · `member`
- Team invites (token-based accept flow)
- Projects CRUD + search + archive status
- Tasks with priority, assignee, due date
- Kanban board (`backlog` → `todo` → `in_progress` → `done`)
- Task comments + file attachments
- Dashboard stats + activity feed
- Dark mode toggle
- Feature tests for auth and workspace isolation

## Repo layout

```
flowboard/
├── api/          # Laravel REST API
├── web/          # React SPA
├── README.md
└── .gitignore
```

## Quick start

### 1. API

```bash
cd api
composer install
copy .env.example .env   # Windows
php artisan key:generate
# ensure database/database.sqlite exists (or configure MySQL)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API: `http://127.0.0.1:8000`

### 2. Web

```bash
cd web
npm install
npm run dev
```

App: `http://127.0.0.1:5173`

### Demo login

After seeding:

- **Email:** `demo@flowboard.test`
- **Password:** `password`

Member account: `alex@flowboard.test` / `password`

## Architecture notes

```
Browser (React)
    │  Bearer token + JSON
    ▼
Laravel Sanctum
    ▼
Controllers → Services → Models
         ↘ Policies (RBAC)
```

- Every authenticated request (except workspace list/create/switch) runs through `EnsureWorkspaceMember`
- Projects/tasks are scoped by `workspace_id`
- Policies guard create/update/delete
- `WorkspaceService`, `InvitationService`, and `TaskService` keep controllers thin

## API overview

| Method | Path | Notes |
|--------|------|-------|
| POST | `/api/register` | Creates user + workspace |
| POST | `/api/login` | Returns Sanctum token |
| GET | `/api/dashboard` | Stats + activity |
| CRUD | `/api/projects` | Workspace-scoped |
| GET | `/api/projects/{id}/board` | Kanban columns |
| CRUD-ish | `/api/tasks` + `/move` | Status moves |
| POST | `/api/workspace/invitations` | Invite member |

## Tests

```bash
cd api
php artisan test
```

## Resume bullets

> Built FlowBoard, a multi-tenant project management SaaS with Laravel Sanctum APIs and a React + Tailwind SPA — workspaces, RBAC, Kanban boards, invites, and activity tracking.

> Designed workspace isolation with policies and middleware so projects/tasks never leak across tenants.

> Implemented service-layer flows for workspace creation, invitations, and Kanban task moves with feature tests covering auth and isolation.

## Roadmap

- Email notifications for invites / assignments
- Redis queues + cached dashboard
- S3 attachments
- Stripe subscription plans
- Docker + GitHub Actions CI
- AWS EC2 / Nginx deploy guide

## License

MIT — portfolio demo project.
