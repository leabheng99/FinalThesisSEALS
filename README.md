# School Management System

Vue 3 (JavaScript) + AdminLTE 4 / Bootstrap 5 frontend, Laravel 13 REST API with Sanctum token
authentication, MySQL 8 — all running in Docker.

Modules: **Authentication**, **Dashboard**, **Branch Management**, **Classroom Management**,
**Courses & Levels**, **Academic Terms**, **Teacher Management**, **Teaching Schedule**, **Classes & Student Lists**,
**Student Registration & Enrollment**, **Payments & Invoices**, **Reports**, **User Management**,
**Roles & Permissions**, **School Settings**, **Audit Log**, **Profile**.

The three school courses — Computer (`COMP`), English Language (`ENG`) and Chinese Language (`CHN`) —
are created by the courses migration and can be edited from Course Management.

## Services and ports

| Service | Container | URL |
|---|---|---|
| Vue frontend (Vite dev server) | `school-vuejs-container` | http://localhost:5273 |
| Laravel API | `school-laravel-container` | http://localhost:8100/api |
| MySQL 8 (`school_management_db`) | `school-mysql-container` | internal only (`mysql-service:3306`) |
| phpMyAdmin | `school-phpmyadmin-container` | http://localhost:9100 |

All services share the private `school-network`. Database data lives in the `school_mysql_data` volume.

## First-time setup

```bash
# 1. Docker Compose settings (DB credentials + initial administrator)
cp .env.example .env
#    edit .env: set DB_PASSWORD, DB_ROOT_PASSWORD, ADMIN_USERNAME, ADMIN_PASSWORD
#    (password: 8+ characters with letters and numbers)

# 2. Laravel settings
cp laravel-app/.env.example laravel-app/.env

# 3. Build and start
docker compose up -d --build
```

On start, the Laravel container automatically installs PHP dependencies (first run only), generates
`APP_KEY` if empty, runs migrations, and creates the administrator from `ADMIN_*` (only if that username
does not exist yet; an existing account is never overwritten). The Vue container installs npm
dependencies on first run. The first start takes a few minutes.

Then open http://localhost:5273 and sign in with `ADMIN_USERNAME` (default `admin`) / `ADMIN_PASSWORD`.
Users sign in with a **username** and password (accounts have no e-mail).
You can remove `ADMIN_PASSWORD` from `.env` afterwards.

Create another administrator at any time:

```bash
docker exec -it school-laravel-container php artisan app:create-admin
```

## Everyday commands

```bash
docker compose up -d                 # start
docker compose down                  # stop (data is kept)
docker compose ps                    # status
docker compose logs -f laravel-service
docker exec school-laravel-container php artisan migrate
docker exec school-laravel-container php artisan test   # always uses in-memory SQLite
# Same tests on MySQL (strict mode), in the separate school_management_testing database — never the real one:
docker exec school-laravel-container php vendor/bin/phpunit -c phpunit.mysql.xml
```

`docker compose down -v` **deletes the database volume** — only use it to reset everything.

## Roles

Access is role-based (tables `roles`, `permissions`, `permission_role`). The Director can change the matrix under
*Administration → Roles & Permissions*. Defaults:

| Role | Default access |
|---|---|
| Director | Everything, every branch: courses, terms, users, roles, settings, audit log, all reports |
| Manager | Classrooms, schedule, classes, students, enrollments, payments, refunds, voids, student and financial reports — **own branch** |
| Admin | Register / edit students, enroll, take payments, manage the teaching schedule, student reports — **own branch** |
| Teacher | Own classes and their student lists only (no money columns); must be linked to a teacher record |
| Staff (view only) | Read-only view of classes, students and enrollments — **own branch** |

Every user except the Director must be assigned to one branch (`users.branch_id`). They only see and change that
branch's branches list, classrooms, teaching sessions, classes, students, enrollments, payments, invoices, reports and
dashboard figures, whatever `branch_id` or record id they send (records of other branches answer 404 or 403).
An account without a branch cannot sign in. Only the Director can create, change or delete the Director account.
Disabled accounts cannot sign in and their tokens are revoked immediately. Courses and academic terms are a
school-wide catalogue, readable by everyone.

**Upgrade note (December 2026):** the migration `2026_12_11_000001_restructure_roles_director_manager_admin` renames
*Super Admin → Director*, *Branch Admin → Manager* and *Registrar → Admin*, moves *Accountant* users into *Admin*, and
resets the permissions of the built-in roles to the defaults above. If the school has exactly one branch, accounts
without a branch are assigned to it; otherwise the Director must assign them (they are listed as *Not assigned* under
*User Management*) before they can sign in again. If permissions are added in a later version, run
`docker exec school-laravel-container php artisan app:sync-permissions`.

## API

All endpoints except `POST /api/signin` require `Authorization: Bearer <token>`.

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/signin` (5 attempts/min) | public |
| POST | `/api/signout` · GET `/api/verify` · PUT `/api/profile` · PUT `/api/change/password` | signed in |
| GET | `/api/dashboard` | signed in |
| GET | `/api/branches` · `/api/branches/options` · `/api/branches/{id}` | signed in |
| POST · PUT · PATCH · DELETE | `/api/branches` · `/api/branches/{id}` · `/api/branches/{id}/status` | `branches.manage` |
| GET | `/api/classrooms` · `/api/classrooms/{id}` (incl. current occupancy and classes) | signed in |
| POST · PUT · PATCH · DELETE | `/api/classrooms` · `/api/classrooms/{id}` · `/api/classrooms/{id}/status` | `classrooms.manage` (own branch) |
| GET | `/api/classrooms/options` · `/api/courses…` (incl. `/{id}/levels`) · `/api/teachers…` · `/api/terms…` (incl. `/options`) | signed in |
| POST · PUT · PATCH · DELETE | `/api/courses…` (incl. levels) · `/api/teachers…` · `/api/terms…` | `courses.manage` · `teachers.manage` · `terms.manage` |
| GET | `/api/schedules` (filters: `course_id`, `teacher_id`, `classroom_id`, `branch_id`, `day` 1–7, `status`, `keyword`) · `/api/schedules/timetable` · `/api/schedules/{id}` | signed in |
| POST · PUT · PATCH · DELETE | `/api/schedules` · `/api/schedules/{id}` · `/api/schedules/{id}/status` | `schedules.manage` |
| GET | `/api/classes` (filters: `branch_id`, `course_id`, `academic_term_id`, `classroom_id`, `teacher_id`, `status`, `availability=full\|available`) · `/api/classes/options` · `/api/classes/{id}` (with student list) | `classes.view` |
| POST · PUT · PATCH · DELETE | `/api/classes…` | `classes.manage` |
| GET · POST · PUT · PATCH · DELETE | `/api/students…` (POST may include an `enrollment` object: register + enroll in one transaction) | `students.view` / `students.manage` |
| GET · POST · PUT · PATCH · DELETE | `/api/enrollments…` | `enrollments.view` / `enrollments.manage` |
| POST | `/api/enrollments/{id}/payments` (requires `idempotency_key`) · `/api/enrollments/{id}/refunds` | `payments.create` / `payments.refund` |
| GET · POST | `/api/payments` · `/api/payments/{id}` · `/api/payments/{id}/void` | `payments.view` / `payments.void` |
| GET | `/api/invoices` · `/api/invoices/{id}` — read-only, there is no update or delete route | `payments.view` |
| GET | `/api/reports/students` · `/api/reports/class-capacity` | `reports.students` |
| GET | `/api/reports/payments` (`group=day\|month\|year`, `type`, `method`) · `/api/reports/balances` (`payment_status`) | `reports.financial` |
| GET · POST · PUT · PATCH · DELETE | `/api/users…` · GET `/api/roles` | `users.manage` |
| PUT | `/api/roles/{id}/permissions` | `roles.manage` |
| GET · PUT | `/api/settings` (GET: signed in) · GET `/api/audit-logs` | `settings.manage` · `audit_logs.view` |

List endpoints accept `keyword`, `page`, `per_page` (10, 25, 50, 100) and filters
and return `{ <items>, meta: { current_page, last_page, per_page, total } }`. Reports also accept `date_from`,
`date_to`, `branch_id`, `course_id`, `classroom_id`, `class_id`, `academic_term_id`, `sort`, `direction`, and
`all=1` (every row, max 5,000) for export and printing.

## Business rules

- A classroom belongs to exactly one branch; classroom codes are unique per branch; capacity > 0
  (validated in the API and enforced by MySQL constraints).
- An inactive branch cannot receive new classrooms (including moving a classroom into it).
- A branch cannot be deleted while it still has classrooms (API returns 409; the foreign key is `RESTRICT`).
- A classroom is *available* only if its status is `available` **and** its branch is active.
- A teaching session = course + teacher + classroom + weekdays (1 = Mon … 7 = Sun) + start/end time.
  An active session needs an active course and teacher, and a classroom that is available/occupied in an active branch.
- No double-booking: a classroom, or a teacher, cannot have two active sessions on the same weekday with
  overlapping times (back-to-back, e.g. 17:30–19:00 then 19:00–20:30, is allowed). Re-activating a session is re-checked.
- Courses, teachers and classrooms cannot be deleted while teaching sessions or classes use them (409) — deactivate them instead.
- Branches cannot be deleted while they have classrooms, classes, students or users. Records with history
  (classes / students with enrollments, enrollments with payments, terms with classes) are never deleted —
  change their status instead.
- Every create / update / delete, sign-in, payment, void, refund, capacity override and permission change is
  written to the append-only audit log.

### Classes, enrollment and capacity

- A **class** = course (+ optional level) + branch + academic term + optional classroom and teacher + capacity +
  fee (per month or per course) + dates inside the term + study days / time.
- The classroom must belong to the **same branch** as the class and the class capacity cannot exceed the room
  capacity. Seats available = min(class capacity, room capacity).
- Two open classes cannot use the same classroom or teacher at overlapping times on the same weekday during
  overlapping dates.
- A class capacity cannot go below its enrolled students; a classroom capacity cannot go below its current
  occupancy (largest open class in it). Branch / course of a class cannot change once students are enrolled.
- **Enrollment** needs an active student, an open class in an active term and course, an enrollment date not after
  the class end, and a class matching the chosen branch / course. The class row is locked while seats are counted,
  so two registrars can never take the last seat.
- A **FULL** class rejects enrollments. Only users with `enrollments.override_capacity` can override, with a
  reason; the override is stored on the enrollment and in the audit log.
- One **active** enrollment per student per class (also enforced by a unique index on a generated column);
  withdrawn / completed enrollments stay in history.
- Students are enrolled in classes of their own branch unless "allow another branch" is ticked by a user with
  `enrollments.cross_branch`.
- Students get an automatic code (`STU-000001`). Same name + same date of birth or phone is flagged as a possible
  duplicate and needs confirmation. Phones: 8–15 digits (spaces / dashes allowed, stored normalised); a student or
  guardian phone is required.

### Payments and invoices

- Fees are a snapshot taken at enrollment: unit price × months (or 1 per course) − discount (percent or amount),
  calculated in integer cents.
- A payment must be > 0 and ≤ the outstanding balance (no advance payments). Bank / mobile transfers need a
  transaction reference, which cannot be recorded twice. Each payment carries an `idempotency_key`, so a double
  click or retried request is recorded once.
- Payment status is recalculated from the payments table in the same transaction: Unpaid, Partially Paid, Paid,
  Refunded.
- Each payment issues one invoice (`INV-2026-000001`, numbered per year from a locked counter) with its lines,
  previous balance, amount paid, remaining balance, method, exchange rate and a snapshot of the student / class /
  branch details. Totals are verified before the transaction commits.
- Payments and invoices are **never edited or deleted** (enforced in the models; no routes exist). Mistakes are
  corrected by **voiding** (reason required; the invoice is marked VOID); money given back is a **refund**
  (reason required, ≤ amount paid). Users who received money cannot be deleted — disable them.
- Print page `/invoices/{id}/print`: bilingual Khmer / English layout, total in riel, student and school
  representative signatures, A4 or 80 mm receipt. "Save as PDF" from the print dialog renders Khmer correctly.

### Reports and exports

Class student lists and every report export to **Excel (.xlsx)** (generated in the browser, no extra package) and
print or save as **PDF** through the print dialog. Reports: students (by branch / course / classroom / status),
class capacity, payments (daily / monthly / annual; by branch / course / method), outstanding / partially paid /
fully paid balances, and refunds.

### Getting started after upgrading

1. Restart the containers (`docker compose up -d`) — the new migrations run automatically.
2. *School Settings*: school name, logo, phone and the riel exchange rate.
3. *Academic Terms*: create the current term.
4. *Courses & Levels*: set categories, standard fees and levels.
5. *Classes*: create classes (branch, course, term, room, teacher, capacity, fee, study time).
6. *Users*: give each staff member a role (and a branch for branch-limited staff).

## Notes

- `laravel-app/vendor` is stored in the `school_vendor` Docker volume because reading it over a
  Windows/macOS bind mount made each request take ~3 s. A host copy is only useful for IDE autocompletion.
- Tests run on in-memory SQLite (`phpunit.xml`) or on a MySQL database whose name ends in `_testing`
  (`phpunit.mysql.xml`); a guard in `tests/TestCase.php` refuses any other database, so the real data is never touched.
  The MySQL run matters: MySQL is stricter (types, `ONLY_FULL_GROUP_BY`) and caught bugs SQLite did not.
  Create the test database once with
  `docker exec school-mysql-container sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS school_management_testing; GRANT ALL ON school_management_testing.* TO \"$MYSQL_USER\"@\"%\";"'`.
