# BEL SBU Project Management Portal (v2 — Ghaziabad Unit Edition)

A clean, stable, offline-first **Laravel 13 + PHP 8.3/8.4 + MySQL 8.4 + Bootstrap 5** enterprise portal styled after the official corporate visual identity of **Bharat Electronics Limited (BEL), Ghaziabad Unit** (Site IV, Sahibabad Industrial Area, Ghaziabad – 201010 U.P.) — Cerulean `#00AEEF`, deep navy `#0B1F3A`, crisp white surfaces, and zero external CDNs.

> **Disclaimer:** Placeholder vector emblem is used (`public/images/bel-emblem.svg`). All demo records are fictional and non-confidential. The 15-minute lockout duration is a configurable default assumption, not an official BEL policy.

## Modules Included (Exact Core Scope)
1. Foundation & Readiness (`/design-system`, `/health`)
2. BEL Corporate Landing Page (`/`)
3. Unified Auth Flow (`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/change-password`, `/profile`, `/logout`)
4. Server-Side RBAC & SBU/Dept Isolation (`Super Admin`, `SBU Admin`, `HOD`, `Project Manager`, `Employee`)
5. Organisation Management (6 SBUs, Departments, Employees, CSV Import, Pending Sign-Up Approval)
6. Projects & Project Members
7. Milestones Timeline
8. Tasks, Progress History, Private Vault Attachments & Server-Recorded Task Timer (`task_time_logs`)
9. Internal Intranet Mail (zero SMTP)
10. Notifications & Poll-Safe Live Badges (`X-BEL-Background-Poll: 1`)
11. Minimalist Role-Based Dashboards
12. Reports & Formula-Safe CSV Export
13. Immutable Audit Logs
14. Security Settings, Account Unlock, Reset Queue & Dynamic Permissions Matrix

## Local Setup & Run Commands (Laragon / XAMPP)

```powershell
# 1. Start MySQL 8.4 (Laragon -> Start All) and create database:
#    CREATE DATABASE bel_sbu_portal_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 2. Configure environment
cd C:\laragon\www\bel-sbu-portal-v2
copy .env.example .env
php artisan key:generate

# 3. Migrate & seed (with BEL_DEMO_MODE=true for demo data)
php artisan migrate:fresh --seed

# 4. Run automated verification tests
php artisan test --filter=CompleteV2FlowTest

# 5. Start the application
php artisan serve --host=127.0.0.1 --port=8001
```
Open **`http://127.0.0.1:8001`** in your browser.

## Demo Login Credentials (when `BEL_DEMO_MODE=true`)
Password for all demo accounts: **`BelDemo@2026`** (configurable via `BEL_DEMO_PASSWORD`)

| Role | Employee ID | Scope |
|---|---|---|
| Super Admin | `BEL-SA-001` | All 6 SBUs, Security Settings, Permissions, Audit Logs |
| SBU Admin (Radar) | `BEL-RDR-002` | Radar SBU only |
| SBU Admin (Antenna) | `BEL-ANT-002` | Antenna SBU only (cross-SBU test) |
| HOD (Radar Systems) | `BEL-RDR-003` | Radar Systems department |
| Project Manager | `BEL-RDR-004` | Assigned Radar projects |
| Employee (Radar) | `BEL-RDR-101` | Own tasks, timer, mail |
| Employee (Pending) | `BEL-RDR-109` | Locked until approved in `/organisation` |

**Production Mode (No Demo Data):** Set `BEL_DEMO_MODE=false` and `APP_ENV=production` in `.env`, run `php artisan migrate --seed`, then create your real Super Admin interactively via `php artisan bel:create-super-admin`.
