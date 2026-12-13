<div align="center">

<img src="docs/portfolio/banner.svg" alt="CampusFix — Smart Campus Issue Reporting and Resolution Management" width="100%" />

# CampusFix

**Smart Campus Issue Reporting & Resolution Management System**

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Frontend-Blade%20%2B%20Bootstrap-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Tests](https://img.shields.io/badge/Tests-54%20passed-238636?style=flat-square)
![Type](https://img.shields.io/badge/Project-Academic%20MVP-155E75?style=flat-square)

**[Features](#key-features-and-workflows) · [Screenshots](#screenshots) · [Architecture](#system-architecture) · [Setup](#installation-on-windows-with-xampp-and-mysql) · [Testing](#automated-tests) · [Contributors](#collaboration-and-contributors)**

</div>

## 🌐 Live Demo

Explore the deployed CampusFix web application.

**[Launch CampusFix →](https://campusfix-bilayet.alwaysdata.net/)**

Hosted on Alwaysdata.
## Project Overview

CampusFix is a responsive, server-rendered **Laravel 12** application that turns fragmented campus maintenance complaints into traceable, role-aware workflows. Students and teachers can report issues and monitor updates, while assigned maintenance staff and administrators coordinate resolution through controlled dashboards.

**Problem:** Informal issue reporting often lacks consistent assignment, progress visibility and accountability.

**Solution:** Structured reporting, priority and status tracking, permission-scoped workspaces, protected evidence uploads and auditable issue history — implemented with Laravel MVC, Blade, Bootstrap and relational storage.

| Report access | Roles | Verified test result* | Image evidence |
|:---:|:---:|:---:|:---:|
| Ownership- and assignment-scoped | **4**: Student, Teacher, Staff, Admin | **54 tests · 504 assertions** | **Up to 5 images/report** |

*As reported in the project's existing documentation using in-memory SQLite; not an independently rerun test or production certification.*

> **Scope:** Academic final project for **CSE 416 — Web Engineering Lab** at Daffodil International University. This repository does not claim official university deployment or endorsement.

## Application Preview

<p align="center"><img src="docs/portfolio/landing.webp" alt="CampusFix responsive landing page" width="95%" /></p>

<table>
<tr><th align="center">Student Dashboard</th><th align="center">Administrator Dashboard</th></tr>
<tr><td><img src="docs/portfolio/student-dashboard.webp" alt="Student dashboard with report statistics and recent reports" width="100%" /></td><td><img src="docs/portfolio/admin-dashboard.webp" alt="Administrator dashboard with report analytics and activity" width="100%" /></td></tr>
</table>

## Engineering Highlights

| Area | Implemented engineering capability |
|---|---|
| **Identity & access** | Session authentication, protected role entry points, approval-gated Teacher/Staff registration, role ceilings and per-record authorization |
| **Issue lifecycle** | Submitted → Under Review → In Progress → Resolved → Closed, with rejection/reopening and auditable history |
| **Operational workflows** | Reporter-specific reports, staff assignment-scoped work, admin triage, assignments, priorities and public/private notes |
| **Data integrity** | Eloquent ORM, Form Request validation, row locks, transactional status-history updates and relational constraints |
| **Evidence security** | Limited image uploads, private attachment storage and authorized file streaming |
| **Quality checks** | PHPUnit feature and regression suite covering authentication, access boundaries, workflow, upload security and data visibility |

## High-Level Architecture

```mermaid
flowchart LR
    Browser[Browser] --> UI[Blade / Bootstrap / JavaScript]
    UI --> Routes[Laravel Web Routes & Middleware]
    Routes --> Auth[Session Auth & Role Permissions]
    Auth --> Controllers[Controllers / Form Requests / Policies]
    Controllers --> Models[Eloquent Models & Transactions]
    Models --> DB[(MySQL / SQLite)]
    Controllers --> Files[(Private Attachments)]
```

The architecture is a **server-rendered Laravel MVC application**, not a React SPA. See the detailed [system architecture](#system-architecture), [database design](#database-design) and [security](#security) sections below.

---

## Table of contents

- [Problem statement and objectives](#problem-statement-and-objectives)
- [Key features and workflows](#key-features-and-workflows)
- [Roles and feature permissions](#roles-and-feature-permissions)
- [Technology stack](#technology-stack)
- [System architecture](#system-architecture)
- [Main modules](#main-modules)
- [Database design](#database-design)
- [Prerequisites](#prerequisites)
- [Installation on Windows with XAMPP and MySQL](#installation-on-windows-with-xampp-and-mysql)
- [Optional SQLite setup](#optional-sqlite-setup)
- [Local development](#local-development)
- [Local troubleshooting](#local-troubleshooting)
- [Local-only demo data](#local-only-demo-data)
- [Security](#security)
- [Screenshots](#screenshots)
- [Automated tests](#automated-tests)
- [Collaboration and contributors](#collaboration-and-contributors)
- [Limitations and future improvements](#limitations-and-future-improvements)
- [Academic project information](#academic-project-information)

## Problem statement and objectives

Campus maintenance concerns are often reported through informal channels, making them difficult to classify, assign, track, and audit. Reporters may not know whether an issue has been reviewed, while operations teams can lack a consistent view of priorities and outstanding work.

CampusFix addresses that problem by providing one structured workflow with these objectives:

- make issue submission clear and accessible on desktop and mobile;
- capture consistent category, building, room, priority, description, and image evidence;
- let reporters follow their own issues and resolution updates;
- give authorized personnel searchable, filterable operational views;
- preserve a status history for accountability;
- separate internal administrative notes from reporter-visible resolution updates; and
- enforce access at both the route and record-ownership levels.

## Key features and workflows

### Reporter workflow

1. An administrator provisions and activates a Student or Teacher account.
2. The reporter signs in and is redirected to the reporter dashboard.
3. The reporter submits an issue with a category, building, room or area, description, optional priority, and up to five supporting images.
4. The reporter searches or filters their own reports and opens a detail page to view status, assignment, attachments, and public history updates.
5. Resolution notes remain visible to the reporter after operational work is completed.

### Maintenance Staff workflow

1. Maintenance Staff sign in to a dedicated assigned-work dashboard, not the Administrator portal.
2. Staff can search and filter only issues whose `assigned_to` value matches their account.
3. For an assigned issue, staff can move `under_review` to `in_progress`, then `in_progress` to `resolved`, and add a reporter-visible progress or resolution note.
4. Priority is displayed read-only. Staff cannot assign work, edit original report data, read private administrator notes, close/reject issues, or retain access after reassignment.
5. Staff updates lock the issue row and save the workflow change and public history record in one database transaction.

### Administrator workflow

1. An authorized Administrator reviews all reports and campus-wide statistics.
2. The Administrator moves a submitted report under review, sets priority, and assigns active Maintenance Staff.
3. Administrators can perform documented status corrections, review resolved work, close or reopen issues, reject reports, write private notes, and publish resolution information according to their effective permissions.
4. Administrators manage buildings, rooms, accounts, roles, activation, and role-appropriate feature restrictions.
5. Workflow, priority, assignment, public resolution, and private-note audit events are written transactionally.

### Issue lifecycle

| Type | Supported values |
|---|---|
| Status | `submitted`, `under_review`, `in_progress`, `resolved`, `closed`, `rejected` |
| Priority | `low`, `medium`, `high`, `urgent` |

Normal transitions are:

```text
Reporter:       new report -> submitted
Administrator:  submitted -> under_review or rejected
Assigned staff: under_review -> in_progress -> resolved
Administrator:  resolved -> closed; resolved/closed -> in_progress when reopened
```

Administrators also have a limited correction/review transition set. Invalid transitions are rejected with a validation error; unchanged status is permitted when recording an appropriate update.

## Roles and feature permissions

Roles are hard security ceilings. Stored feature permissions may restrict a role further, but they cannot elevate it. Policies add record-level ownership or assignment checks. The legacy `manage_issues` database value is interpreted only within the existing account's role boundary so older accounts remain usable; it is no longer offered in the access editor.

| Role | Default access |
|---|---|
| Student | Reporter dashboard, own reports, and new issue submission |
| Teacher | Reporter dashboard, own reports, and new issue submission |
| Maintenance Staff | Dedicated dashboard, assigned issues only, restricted work-status updates |
| Administrator | Administrator dashboard, all authorized issues, workflow/priority/assignment controls, locations, and users |

Implemented feature permissions:

| Permission | Capability |
|---|---|
| `view_student_portal` | Open the reporter dashboard and track personal reports |
| `create_issues` | Submit new reports with supporting images |
| `view_admin_dashboard` | View campus-wide statistics, distributions, and recent activity |
| `view_all_issues` | View every report and authorized administrative detail |
| `manage_issue_workflow` | Perform Administrator status transitions and publish resolution notes |
| `manage_issue_priority` | Set or change issue priority after submission |
| `manage_issue_assignment` | Assign, reassign, or remove active Maintenance Staff |
| `manage_admin_notes` | Read and edit private Administrator notes |
| `view_assigned_issues` | View only work assigned to the Maintenance Staff account |
| `update_assigned_issues` | Record progress and use the restricted assigned-work workflow |
| `manage_locations` | Add buildings and rooms used by the reporting form |
| `manage_users` | Create/edit accounts, activate/deactivate users, and manage permissions |

| Role | Maximum effective permissions |
|---|---|
| Student / Teacher | `view_student_portal`, `create_issues` |
| Maintenance Staff | `view_assigned_issues`, `update_assigned_issues` |
| Administrator | `view_admin_dashboard`, all granular Administrator issue permissions, `manage_locations`, `manage_users` |

The access editor shows only permissions relevant to the selected role. Server validation rejects invalid combinations and permission dependencies. It also prevents self-lockout and removal of the final active Administrator with user-management access.

Public self-registration supports Student, Teacher, and Maintenance Staff accounts. Students receive immediate portal access after registration. Teacher and Maintenance Staff requests receive no role permissions until an Administrator approves them. Email verification is not part of the final-project authentication flow. Administrator accounts can only be created or promoted through protected Admin user management or the secure initial-Administrator command.

## Technology stack

| Layer | Technologies |
|---|---|
| Backend | PHP 8.2+ (PHP 8.3 recommended), Laravel 12, Eloquent ORM, Form Requests, middleware, policies, database transactions |
| Frontend | Blade templates and components, Bootstrap 5.3, CSS, vanilla JavaScript |
| Assets | Vite 7, npm, Popper.js |
| Database | MySQL/MariaDB for the primary setup; SQLite supported for local development and tests |
| Storage | Laravel private local filesystem with authorized attachment delivery |
| Testing | PHPUnit 11 through Laravel's test runner |

No client-side application framework such as React, Vue, or Livewire is required.

## System architecture

CampusFix is a server-rendered Laravel MVC application:

```text
Browser
  -> Laravel web routes
  -> session authentication
  -> active-account and feature-permission middleware
  -> Form Request authorization and validation
  -> controllers and database transactions
  -> Eloquent models, policies, MySQL/SQLite, private file storage
  -> Blade layouts/components + Vite-built Bootstrap/CSS/JavaScript
```

Important architectural boundaries:

- named web routes are grouped by authentication and feature permission;
- policies enforce reporter ownership, current staff assignment, and Administrator issue access for both issues and attachments;
- controllers eager-load relationships and paginate list screens;
- Form Requests normalize and validate incoming data;
- issue updates and status-history creation are transactional;
- attachments remain private and are streamed through an authorized controller;
- local preview routes are loaded only when `APP_ENV=local`.

## Main modules

| Module | Implemented functionality |
|---|---|
| Public website | Responsive landing page, feature overview, workflow explanation, and login entry point |
| Authentication | Public role registration, approval-gated Teacher/Staff access, login throttling, role-aware redirects, and secure logout |
| Reporter dashboard | Personal report statistics, recent reports, activity, tips, and empty states |
| Issue reporting | Guided validated form, building/room selection, category and priority, description, accuracy confirmation, and image previews |
| My reports | Ownership-scoped search, status/category filters, pagination, responsive cards/table, and issue details |
| Staff dashboard | Assigned, pending, in-progress, and resolved work totals plus assignment-scoped activity |
| Administrator dashboard | Campus-wide status totals plus status, priority, and category distributions and recent activity |
| Assigned work | Staff-only search, details, protected attachments, read-only priority, progress updates, and restricted transitions |
| Administrator issue management | Search/filters, staff assignment, priority/workflow controls, private notes, public resolution notes, and audit history |
| Location management | Protected creation of buildings and rooms used by reporter forms |
| Account management | Protected user listing, creation/editing, pending Teacher/Staff approval or rejection, activation, roles, and feature-level access |
| Frontend previews | GET-only sample screens under `/preview/*`, available exclusively in the local environment |

## Database design

### Core entities and relationships

| Entity | Purpose and principal relationships |
|---|---|
| `departments` | Organizes users; one department has many users |
| `users` | Authenticated account with role, permission list, active state, optional department, reported issues, and assigned issues |
| `categories` | Classifies issues; one category has many issues |
| `buildings` | Contains campus rooms/areas through a one-to-many relationship with locations |
| `locations` | Represents a room or area and belongs to a building; one location has many issues |
| `issues` | Belongs to a reporter, category, and location; optionally belongs to an assignee; has attachments and status histories |
| `issue_attachments` | Belongs to an issue and uploader; stores private disk metadata rather than a public file path |
| `issue_status_histories` | Belongs to an issue and optional actor; records old/new status, title, note, explicit public visibility, and timestamp |

Laravel also supplies the `sessions`, cache, jobs, failed jobs, and password-reset-token tables. Issues use soft deletion at the model and schema level. Foreign-key behavior protects referenced categories, buildings, and locations while cleaning up issue-owned history and attachment records when appropriate.

## Prerequisites

- Git
- Composer 2
- PHP 8.2 or newer with `fileinfo`, `mbstring`, `openssl`, `pdo`, and the selected database extension enabled
- PHP 8.3 recommended for the project environment
- Node.js compatible with Vite 7 (Node.js 20.19+ or 22.12+ recommended) and npm
- XAMPP with a compatible PHP/MySQL or MariaDB version for the Windows setup

Check the command-line tools before installation:

```powershell
php -v
composer --version
node --version
npm --version
```

If Windows uses XAMPP's PHP, ensure `C:\xampp\php` is on `PATH`, or run PHP using its full executable path.

## Installation on Windows with XAMPP and MySQL

### 1. Obtain the project and install dependencies

```powershell
git clone https://github.com/bilayet5821/campusfix-web.git
cd campusfix-web
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Never commit the generated `.env` file or share real database credentials.

### 2. Create a database safely

Start **MySQL** from the XAMPP Control Panel. Apache is optional when using `php artisan serve`.

Create an empty database in phpMyAdmin or the MySQL client:

```sql
CREATE DATABASE campusfix
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Do not drop an existing database. If `campusfix` already contains important data, use another database name or take a backup before continuing.

### 3. Configure `.env`

Set the local connection values to match your XAMPP installation:

```dotenv
APP_NAME=CampusFix
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campusfix
DB_USERNAME=your_local_mysql_user
DB_PASSWORD=your_local_mysql_password
```

XAMPP installations often use a local `root` account with an empty password, but use the credentials actually configured on your machine. Do not copy private credentials into documentation or source control.

After editing `.env`, clear cached configuration:

```powershell
php artisan config:clear
```

### 4. Create tables and optional local demo data

For a new local database with the provided reference and demo data:

```powershell
php artisan migrate --seed
```

`migrate --seed` applies pending migrations without deleting existing tables. Do not use `migrate:fresh` as a routine setup command because it drops all tables.

For an existing CampusFix database, take a verified backup and review pending SQL before applying the V2.0 migration manually:

```powershell
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
```

The V2.0 schema change is additive: `2026_12_09_000001_add_public_visibility_to_issue_status_histories.php` adds an indexed `is_public` boolean with a safe default of `false`. Existing history notes are conservatively redacted from reporters and staff unless they can be safely derived from the issue's public resolution note. Do not run `migrate:fresh`, `migrate:reset`, `db:wipe`, destructive seeders, or key regeneration against an existing review database. No migration was automatically run against `campusfix_review_db` during this development task.

To initialize only the reference data and omit demo accounts/issues, run migrations and the three base seeders explicitly:

```powershell
php artisan migrate
php artisan db:seed --class=DepartmentSeeder
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=LocationSeeder
```

### 5. Build and run

```powershell
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>. If serving through Apache instead, configure the web root to the Laravel `public` directory—never expose the repository root.

> CampusFix accepts at most five JPG, PNG, or WebP images per report, with a 5 MB limit per image. For multi-image uploads, XAMPP's `php.ini` may require larger `upload_max_filesize` and `post_max_size` values. Restart Apache or the PHP process after changing `php.ini`.

## Optional SQLite setup

SQLite is convenient for local review and automated tests. Ensure PHP's `pdo_sqlite` extension is enabled.

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate

if (!(Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite
}
```

Use this database setting in `.env` and remove or comment out MySQL-specific values:

```dotenv
APP_ENV=local
DB_CONNECTION=sqlite
```

Then initialize and run the application:

```powershell
php artisan config:clear
php artisan migrate --seed
npm run build
php artisan serve
```

## Local development

Run the Laravel server and Vite watcher in separate terminals:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Alternatively, the repository's Composer script starts the server, queue listener, log viewer, and Vite together:

```powershell
composer run dev
```

Useful maintenance and inspection commands:

```powershell
php artisan route:list --except-vendor
php artisan migrate:status
php artisan config:clear
php artisan view:clear
npm run build
```

No public storage link is required for issue images; files are intentionally served from private storage through the authorized attachment route.

## Production deployment on alwaysdata FREE

Use the dedicated [alwaysdata FREE deployment runbook](docs/alwaysdata-free-deployment.md). It includes the PHP 8.5 and extension audit, exact public document root, production environment template, local Vite artifact workflow, safe migration procedure, secure first-administrator command, HTTPS/proxy configuration, resource limits, and first/subsequent SSH deployment commands.

For the final authentication workflow, also follow the [registration and approval deployment checklist](docs/v2.1-registration-deployment.md). It explains the retained backward-compatible schema and approval-state checks.

Production must use `.env.alwaysdata.example` only as a template. Keep the real `.env` at mode `600`, never commit it, never regenerate an established `APP_KEY`, and never expose a database or administrator password in a command argument.

## Local troubleshooting

- **`SQLSTATE[HY000] [2002] Connection refused`:** confirm MySQL is running in XAMPP and that `.env` host, port, database, and local credentials match the service. This is normally an unavailable database service, not a Laravel defect.
- **Slow request or PHP execution timeout:** verify MySQL connectivity first, inspect `storage/logs`, and confirm the request is not waiting on a stopped service. Do not increase execution limits before identifying the blocked or slow operation.
- **Laravel 419 Page Expired:** open a fresh login page, verify cookies are enabled, keep `@csrf` on every state-changing form, and confirm the session driver/storage is writable. Clear stale browser cookies when switching application URLs. Do not regenerate `APP_KEY` on an existing installation.
- **Text appears as symbols:** CampusFix uses a local system-font stack (`Inter`, `Segoe UI`, Roboto, Helvetica, Arial, sans-serif) and does not depend on an external web font. Check browser font overrides/extensions, Windows font settings, cached assets, and the browser console/network panel; then run `npm run build` and hard-refresh. Treat this as application CSS only if the problem reproduces in a clean browser profile.
- **Cached configuration or views:** run `php artisan optimize:clear`, then rebuild frontend assets. This is non-destructive and does not alter application data.

## Local-only demo data

Demo seeding is intentionally restricted to the `local` and `testing` environments. In production, `DatabaseSeeder` loads only reference departments, categories, buildings, and locations. Direct execution of either demo seeder is also guarded and cannot create or reset demo accounts in production.

With `APP_ENV=local`, load or refresh all reference and demo data using:

```powershell
php artisan db:seed
```

The following credentials are **known demonstration credentials for local/testing use only**:

| Role | Demo account | Email | Password |
|---|---|---|---|
| Administrator | Nadia Karim | `admin@campusfix.edu` | `Admin@12345` |
| Teacher | Dr. Kamrul Islam | `teacher@campusfix.edu` | `Teacher@12345` |
| Maintenance Staff | Mahmudul Hasan (Facilities) | `facilities@campusfix.edu` | `Admin@12345` |
| Maintenance Staff | Farhana Akter (IT Support) | `itsupport@campusfix.edu` | `Admin@12345` |
| Student | Ariana Rahman | `student@campusfix.edu` | `Student@12345` |
| Student | Tanvir Ahmed | `student2@campusfix.edu` | `Student@12345` |

> **Never use these accounts or passwords in production.** Do not change `APP_ENV` merely to force demo data into a shared or production database. Re-running the local demo user seeder intentionally restores these known demo passwords.

Local-only, read-only frontend previews are also available under `/preview/*`, including login, reporter, issue, and administrator screens. They provide sample presentation data only and do not authenticate users or accept writes.

## Security

Implemented safeguards include:

- session-based authentication with session regeneration after login;
- login throttling after repeated failures;
- secure logout with session invalidation and CSRF-token regeneration;
- CSRF protection on state-changing forms;
- active-account enforcement on login and protected requests;
- rate-limited public registration with an explicit non-Administrator role allowlist;
- approval-gated Teacher and Maintenance Staff permissions with transactional Administrator decisions;
- role-ceiling feature permissions that reject privileges outside the account type;
- ownership/assignment policies for issue details, dashboards, filters, aggregates, and attachments;
- server-side Form Request authorization and validation;
- password hashing through Laravel's hashed cast;
- assignment restricted to active Maintenance Staff;
- private attachment storage and authorized streaming with `nosniff` and private cache headers;
- image count, size, extension, MIME type, and decoded-image validation;
- Eloquent parameter binding and escaped Blade output;
- row locking and database transactions for workflow updates and history creation;
- explicit status-transition allowlists for Administrators and assigned Maintenance Staff;
- strict staff field allowlists that reject forged priority, assignment, reporter, category, location, title, description, resolution-note, and admin-note fields before any write;
- private `admin_note` handling, public `resolution_note` handling, and explicit history visibility;
- immediate loss of staff detail/update/attachment access after reassignment;
- self-lockout and final-usable-Administrator protection;
- hidden sensitive model attributes and guarded demo seeders; and
- automated regression coverage for ownership, unauthorized access, upload spoofing, XSS, filtering, pagination, and internal-note leakage.

Security-related limitations:

- password recovery and two-factor authentication are not implemented;
- attachments use the local filesystem rather than external object storage or malware scanning;
- operational history from older free-text records may be conservatively redacted from reporters when it cannot be safely distinguished from internal content; and
- production deployment, TLS, backups, monitoring, mail delivery, and server hardening remain deployment responsibilities outside this repository.

## Screenshots

The following screenshots show real application interfaces supplied for this portfolio update. The public landing-page illustration is a UI preview, not evidence of live issue records; the student dashboard shows an empty state, while the administrator dashboard shows populated sample data.

| Public landing page | Student portal |
|:---:|:---:|
| ![CampusFix public landing page](docs/portfolio/landing.webp) | ![CampusFix student dashboard with empty report state](docs/portfolio/student-dashboard.webp) |

<p align="center"><strong>Administrator operations dashboard</strong></p>
<p align="center"><img src="docs/portfolio/admin-dashboard.webp" alt="CampusFix administrator dashboard showing example issue totals, submissions and activity" width="94%" /></p>

Additional screens worth documenting later: reporting form, issue detail/history, staff assignment dashboard and role-permission editor. No fabricated images have been included.

## Automated tests

Run the complete suite with:

```powershell
php artisan test
```

Additional submission checks:

```powershell
composer validate
npm run build
php artisan view:cache
php artisan route:list --except-vendor
```

Verified final result:

```text
54 tests passed (504 assertions)
```

The feature suite covers authentication and role-specific redirects, immediate Student access, approval-gated Teacher/Staff registration, registration throttling, Administrator approval/rejection, mass-assignment and role-escalation resistance, inactive/pending/rejected account blocking, role ceilings, invalid role-permission combinations, account protections, Student/Teacher ownership, staff assignment scoping, attachment authorization, reassignment revocation, forged staff fields, workflow transitions, private-note redaction, upload security, filtering/pagination, location validation, seeder safety, XSS escaping, and local-only previews.

The result above was produced with Laravel's in-memory SQLite test configuration. Browser-driven end-to-end, cross-browser, assistive-technology, and live MySQL workflow testing remain manual verification tasks.

Tests use Laravel's isolated test environment and `RefreshDatabase`; they must not be pointed at a real production database.

## Collaboration and contributors

| Contributor | Responsibility |
|---|---|
| **Md. Bilayet Hossain** | Frontend & Integration |
| **Mobin Mohtadi Tasin** | Backend |

Development is organized across frontend, backend, and integration work. Future changes should continue through focused branches and reviewed pull requests rather than direct unreviewed changes to `main`.

## Limitations and future improvements

Current limitations and suitable next steps include:

- add password reset and optional two-factor authentication;
- add email or in-app notifications for assignments and status changes;
- add configurable service-level targets, escalation rules, and richer audit reporting;
- add category/department editing and broader location lifecycle management;
- move attachments to managed object storage with antivirus scanning for production use;
- provide CSV/PDF exports and longer-term analytics;
- add an API and mobile client if required;
- add browser-based end-to-end and accessibility automation; and
- prepare environment-specific deployment, backup, observability, and disaster-recovery procedures.

## Academic project information

| Item | Details |
|---|---|
| Project | CampusFix — Smart Campus Issue Reporting and Resolution Management System |
| Course | CSE 416 — Web Engineering Lab |
| Project type | Final academic web engineering project |
| Application style | Full-stack, server-rendered Laravel application |
| Status | CampusFix V2.0 implemented on a feature branch; not represented as publicly deployed or production-certified |

This repository demonstrates full-stack web engineering practices for an academic submission. It does not claim a production deployment, institutional adoption, or official university endorsement.
