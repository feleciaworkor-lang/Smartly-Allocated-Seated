# Smartly Allocated Seat

UNILAK's examination management platform for academic records, hall and seat allocation, invigilation, attendance, incident reporting, publication, and examination reports.

## Product overview

Smartly Allocated Seat is a PHP 8+ and MySQL web application that helps university staff plan and administer examinations. It manages academic records, examination halls and seats, schedules, staff availability, student eligibility, attendance, incidents, and operational history.

The allocation engine assigns students to halls and seats, assigns invigilators to duties, supports draft and published allocation versions, and preserves audit records for accountability.

## User types

- Examination Officer
- Invigilator
- Lecturer / Staff
- Dean / Head of Department
- Student
- System Administrator
- ICT Support Officer

## Modules

- Dashboard
- Examination Management
- Import Management
- Inbox
- Hall Allocation
- Seat Allocation
- Invigilator Allocation
- Student Portal
- Invigilator Portal
- Attendance Management
- Incident Management
- Examination Completion
- Hall Management
- Student Management
- Staff Management
- Academic Management
- Reports
- System Settings
- Backup and Recovery

## Core services

- User Management
- Notifications
- File Storage Services
- Audit Logs
- Event Bus

The current workspace provides authentication, dashboards, academic and hall management views, examination scheduling, allocation, publication, student and invigilator portals, attendance, incidents, reports, settings, and database audit support.

## Local setup

1. Start Apache and MySQL in XAMPP.
2. Import `database/schema.sql` in phpMyAdmin or MySQL.
3. Import `database/extensions.sql` for permissions and operational tables.
4. Run `C:\xampp\php\php.exe seed.php` from the project root to seed sample data.
5. Start the PHP server:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8090 -t public
```

6. Open `http://127.0.0.1:8090/index.php/login`.
7. Sign in with:

- Email: `admin@unilak.ac.rw`
- Password: `Admin@2026`

Change the seeded credentials before production deployment.

## Demo role accounts

Run `C:\xampp\php\php.exe RoleTestSeed.php` to create local role test accounts. The password for every demo role account is `Portal@2026`, except the administrator which uses `Admin@2026`.

| Role | Email |
|---|---|
| System Administrator | `admin@unilak.ac.rw` |
| Examination Officer | `officer@unilak.ac.rw` |
| Dean / Head of Department | `dean@unilak.ac.rw` |
| Lecturer / Staff | `lecturer@unilak.ac.rw` |
| Invigilator | `invigilator@unilak.ac.rw` |
| Student | `student@unilak.ac.rw` |
| ICT Support Officer | `ict@unilak.ac.rw` |

## Database configuration

The defaults in `config/database.php` use the local XAMPP MySQL account:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `smartly_allocated_seat`
- Username: `root`
- Password: empty

Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` environment variables when the local database differs.

## Security

The application foundation uses:

- PDO prepared statements
- Password hashing and verification
- CSRF tokens on sensitive forms
- Session regeneration after login
- HTTP-only, SameSite session cookies
- Server-side role checks
- Transaction-safe allocation operations
- Allocation versions and audit history

## Testing

Run the PHP syntax task or:

```powershell
C:\xampp\php\php.exe SyntaxCheck.php
C:\xampp\php\php.exe FeatureTest.php
C:\xampp\php\php.exe SecurityTest.php
```

The feature suite verifies the seeded 615-candidate allocation, seat uniqueness, student uniqueness, accessibility, blocked seats, hall allocation, invigilator coverage, publication, and the 10-second performance target.
