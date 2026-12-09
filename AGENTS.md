# Repository Guidelines

## Project Structure & Module Organization

This repository is a Laravel 12 application. Put application code in `app/` (controllers, models, providers, and view components), HTTP routes in `routes/`, and Blade templates plus frontend source in `resources/`. Database migrations, factories, and seeders live in `database/`; automated tests are under `tests/Unit` and `tests/Feature`. Static public files belong in `public/`; Vite compiles CSS and JavaScript from `resources/` into the build output. Configuration is in `config/`, and Laravel bootstrap code is in `bootstrap/`.

## Build, Test, and Development Commands

- `composer install` installs PHP dependencies; `npm install` installs frontend dependencies.
- `composer run setup` runs the project setup script, including environment/key setup, migrations, and frontend build.
- `composer run dev` starts the Laravel server, queue listener, log viewer, Vite development server, and Laravel scheduler worker together.
- `npm run build` creates production frontend assets; `npm run dev` runs Vite in development mode.
- `composer test` clears cached config and runs the Laravel/PHPUnit test suite. Use `php artisan test --filter=ProfileTest` to run a focused test.

## Coding Style & Naming Conventions

Follow `.editorconfig`: UTF-8, LF endings, final newline, and four-space indentation. Use Laravel conventions: PSR-4 `App\\` classes under `app/`, StudlyCase class names, camelCase methods and variables, and snake_case database columns. Name tests descriptively with a `Test` suffix. Format PHP with `vendor/bin/pint` before submitting changes.

## Testing Guidelines

Tests use PHPUnit through Laravel's test runner. Add unit tests for isolated behavior and feature tests for routes, authentication, and database-backed flows. Keep test files in the matching `tests/Unit` or `tests/Feature` directory and run `composer test` before opening a pull request.

## Commit & Pull Request Guidelines

Git history is not available in this workspace, so no existing commit convention could be verified. Use short imperative commit subjects (for example, `Add profile validation`). Pull requests should explain the user-visible change, note relevant setup or migration steps, link related issues, and include screenshots for UI changes. Mention the tests and build commands run.

## Security & Configuration

Keep secrets and machine-specific settings in `.env`; never commit credentials. Use `.env.example` to document new required environment variables. Review migrations for safe defaults and avoid committing generated caches or local logs.

## Helpagen Product Requirements

### Project Overview

Helpagen is a work-hour estimation and task management system for web development, built with Laravel 12, Laravel Breeze (Blade, Tailwind CSS, and Alpine.js), and MySQL (`helpagen`). Use `Asia/Jakarta` as the application timezone. User-facing interface text and validation messages should be in Indonesian.

### Effective Work Hours and Scheduling

- The standard capacity is 8 effective hours per workday and 5 workdays per week (Monday through Friday), or 40 hours per week. Standard work hours are 08:00–16:00 Asia/Jakarta. Schedule `tasks:auto-deduct` each hour from 09:00 through 16:00 Asia/Jakarta; each run accounts for one elapsed effective work-hour.
- Saturdays, Sundays, and dates in the `holidays` table are non-working days and must be skipped when calculating task dates.
- Classifications map to fixed estimates: `minor` = 80 hours (10 effective workdays / 2 weeks); `major` = 240 hours (30 effective workdays / 6 weeks).
- Keep scheduling calculations in `app/Services/WorkHourCalculator.php`.
- Staff scheduling is hour-based. When a staff member has active `pending` or `in_progress` tasks, a newly assigned task starts after the queued `remaining_hours`. `in_review` and `completed` tasks do not consume active queue capacity. Carry unused capacity forward within the final workday so the next task can use the remaining hours of that day.
- At each hourly run from 09:00 through 16:00 on an effective workday, `tasks:auto-deduct` consumes one effective hour (pro-rated to staff `daily_effective_hours`) from eligible `in_progress` tasks in queue order and writes automatic work logs. Make each staff/hour run idempotent. Carry unused capacity within the hourly slot to the next task when the earlier task finishes partway through that slot. When a task's `remaining_hours` reaches zero, set its status to `in_review`; do not mark it completed automatically. Assignment/acceptance puts a task into the staff queue but does not start its actual-duration clock. Record `work_started` when the task first receives work capacity, or at the first timestamped staff update made while it is at the head of its queue. Actual duration counts only the 08:00–16:00 work window on weekdays excluding holidays, and is stored in `tasks.actual_hours` when submitted for review.
- The task status lifecycle is `pending` → `in_progress` → `in_review` → `completed`. Staff can submit an in-progress task for review early, which sets its remaining hours to zero and status to `in_review`. Only the assigned staff member can change `in_review` to `completed`.
- Calculate `estimated_end_date` by advancing through working hours and skipping weekends and recorded holidays.
- When calculating during a working day, use only the capacity remaining between the current Jakarta time and 16:00; before 08:00 use the full day, and at or after 16:00 begin on the next working day.
- Recalculate `start_date` and `estimated_end_date` for the affected staff queue when task `remaining_hours`, staff `daily_effective_hours`, or recorded holidays change. Use each active task's current `remaining_hours` so completed work shortens later estimates.
- Staff may have a configurable `daily_effective_hours` value managed by an admin. Use that value for staff-specific scheduling capacity. The standard monthly capacity display is the actual count of working days in the current month multiplied by 8 hours, as required by the product rules.

### Roles and Access

Protect `/admin`, `/staff`, and `/customer` route prefixes with `RoleMiddleware` and enforce role checks on server-side actions.

- **Admin (`role = 'admin'`):** create and edit staff, configure `daily_effective_hours`, manage holidays manually or sync national holidays from `https://api-harilibur.pages.dev/api?year={year}` with the GitHub calendar fallback documented below, review customer submissions, adjust classification, assign staff, see estimated start/end dates, and view each staff member's real working-hour capacity for the current month. Admin pages use a left sidebar for navigation; hide Admin navigation links from the shared header.
- **Staff (`role = 'staff'`):** see a Dashboard with task counts and a task board for their own service category. Accepting an unassigned task assigns it and changes it to `in_progress`; Admin assignment does the same. Actual work starts when the task reaches the head of the staff member's shared queue and receives work capacity. There is no separate Start action. Staff can write timestamped activity logs or submit for review only when the task is at the head of their queue, and complete their own task after review.
- **Customer (`role = 'customer'`):** submit a `new_program` ticket to create a project and its initial task, or a `modification` ticket for an existing project they own. They can view submission status, assigned staff, and `estimated_end_date`.


### Holiday Sync Sources

- The `holidays:sync {year?}` command uses the Cloudflare Pages endpoint `https://api-harilibur.pages.dev/api?year={year}` as its primary source. It returns rows with `holiday_date`, `holiday_name`, and `is_national_holiday`; store national rows in `holidays` without duplicates. The Admin holiday page shows the current month by default and refreshes when the Jakarta date changes; its sync button always syncs the current server year, including after New Year.
- If the primary endpoint fails, times out, or provides no valid national rows, fall back to `https://raw.githubusercontent.com/guangrei/APIHariLibur_V2/main/calendar.json`. This calendar is keyed by ISO date; import only dates in the requested year with `holiday = true`, and use the `summary` values as the holiday description.
### Category-Based Requests and Staff Assignment

- Categories represent service areas such as `WiFi`, `Web Development`, `Jaringan`, and `Database`. A staff member may belong to multiple categories through the `category_user` pivot. Their `daily_effective_hours` capacity is shared across all categories, and their assigned tasks must be scheduled sequentially in one queue. Customer projects and tasks each reference one service category.
- The customer submission page has two primary choices:
  1. **Ajukan Proyek Baru:** collect category, project/task title, description, and `minor` or `major` classification. On submit, create a project and its initial task with `type = 'new_program'` and the same category.
  2. **Modifikasi / Chain Proyek yang Sudah Ada:** let the customer choose only a project they own; take the category from that project, collect modification title, description, and classification, then create a task on the existing project with `type = 'modification'` and the inherited category.
- Customer project selection must be restricted server-side to projects owned by the authenticated customer. Never trust a submitted category for a modification; derive it from the selected project.
- The customer sees their submissions, status, assigned Staff, estimated completion date, and a Tracking modal on the same page. The modal shows a timeline whose events include submission, Admin assignment or Staff acceptance, work start, timestamped daily Staff updates, automatic progress, review submission, and final completion. Display all event times in `Asia/Jakarta`.
- The customer sees a simple status label: unassigned `pending` maps to **Menunggu Admin**, `in_progress` maps to **Dikerjakan oleh [Nama Staff]**, `in_review` maps to **Sedang Diperiksa**, and `completed` maps to **Selesai**. Admin and Customer only see review status; only the assigned Staff sees the final completion action.
- When assigning a ticket, the admin staff selector should filter or visibly identify staff whose category membership matches the task/project category. Enforce category compatibility in server-side assignment validation as well as in the interface.
- The Admin task board combines tasks from all categories and statuses in one table sorted by creation time, newest first; only unassigned pending tasks have the Admin assignment action. The Staff task board has two tables: **Tugas Masuk** lists pending tasks for the Staff category, sorted newest to oldest; **Tugas Staff** lists only tasks assigned to that Staff member, across active, in-review, and completed statuses, including completed-task actual effective hours. Staff may accept only unassigned pending tasks in their category.
- Staff acceptance must be atomic so a task can be claimed only once. Gather near-simultaneous claims in a short 250 ms arbitration window: the earliest claim wins; claims in the same millisecond go to the claimant with the lowest total active `remaining_hours` (`pending` plus `in_progress`), breaking equal loads by the lowest user ID. Store transient claims in `task_claims` and clear them after assignment.
- The assigned Staff gets a **Detail** action beside the task action. Its page contains the activity timeline and, while `in_progress` and at the head of the staff queue, a form to add a daily update with an explicit date/time and message. Only the assigned Staff may view that internal detail page or add updates.

### Data Model Requirements

Use these fields and constraints when implementing or changing the corresponding schema; follow existing Laravel conventions and add foreign keys/indexes where appropriate.

- `users`: `name`, `email`, `password`, `role` (`admin`, `staff`, `customer`), and `daily_effective_hours` (default 8). Staff specialization is many-to-many through `category_user` (`user_id`, `category_id`); the nullable `users.category_id` column is retained only as a legacy single-category mirror and must not be used for filtering, assignment, or scheduling.
- `categories`: `id`, `name`, and `description`.
- `holidays`: unique `holiday_date` and `description`.
- `projects`: `customer_id` (FK to users), required `category_id` (FK to categories), `title`, `description`, and `status` (`active`, `completed`).
- `tasks`: `project_id` (FK to projects), required `category_id` (FK to categories), nullable `staff_id` (FK to users), `type` (`new_program`, `modification`), `classification` (`minor`, `major`), `title`, `description`, `estimated_hours`, nullable `actual_hours`, `remaining_hours`, nullable `start_date`, nullable `estimated_end_date`, and `status` (`pending`, `in_progress`, `in_review`, `completed`).
- `work_logs`: `task_id`, `staff_id`, `work_date`, `hours_spent`, and `notes`.
- `task_claims`: temporary staff claim attempts with `task_id`, `staff_id`, and microsecond `requested_at`; enforce uniqueness for each task/staff pair and delete claims once a task is assigned.
- `task_activity_logs`: task timeline entries with nullable `actor_id`, event `type`, `message`, and timestamp `happened_at`.

### Migration and Seed Data Rules

- Do not delete Laravel's three default migrations for `users`, `cache`, and `jobs`. Keep `categories` available before adding category foreign keys; create migrations for Helpagen tables: `categories`, `holidays`, `projects`, `tasks`, `work_logs`, `task_claims`, and `task_activity_logs`. Create the `category_user` staff membership pivot only after both `users` and `categories` exist.
- After adding or changing migrations and seeders, run `php artisan migrate:fresh --seed` when the local database is available, and report the result. This command drops and recreates local tables, so confirm the configured database is the intended development database before running it.


### Development Seed Accounts

`DatabaseSeeder` creates these local demo accounts; every account uses the password `password`:

- Admin: `admin@gmail.com`
- Staff 1 (Budi Santoso): `bud@gmail.com`
- Staff 2 (Siti Rahma): `siti@gmail.com`
- Staff 3 (Andi Wijaya): `andi@gmail.com`
- Customer 1 (PT Maju Jaya): `majujaya@gmail.com`
- Customer 2 (PT Mundur Jaya): `mundurjaya@gmail.com`
### Evolving Project Instructions

Helpagen requirements may be added or changed over time. Treat the latest explicit user direction as authoritative, update this file when the user asks to record a lasting project rule, and keep it consistent with the implemented schema and behavior. If new requirements conflict with existing rules, identify the conflict and follow the user's latest direction; update or remove obsolete guidance rather than letting this file become contradictory. Do not assume today's requirements are permanent when the user later changes them.
