# Smartly Allocated Seat Project Overview

## Purpose

Smartly Allocated Seat supports UNILAK examination planning and administration. It centralizes academic records, halls, seats, student eligibility, schedules, invigilator availability, examination operations, and reporting.

## Description

The system intelligently allocates exam seats and invigilators for efficient and fair examinations. Examination staff can review and publish arrangements, while students and invigilators access only their relevant examinations and duties.

## User types

| User type | Primary responsibility |
|---|---|
| Examination Officer | Creates schedules, runs allocations, reviews results, publishes arrangements |
| Invigilator | Views duties, records attendance, and reports incidents |
| Lecturer / Staff | Views courses and duties and maintains availability |
| Dean / Head of Department | Reviews departmental arrangements and reports |
| Student | Views published schedules, halls, seats, and examination history |
| System Administrator | Controls users, roles, academic data, infrastructure, and settings |
| ICT Support Officer | Monitors technical operations, backups, imports, and logs |

## Functional modules

| Module | Purpose |
|---|---|
| Dashboard | Summarizes operational statistics and recent activity |
| Examination Management | Creates and manages CAT and final examination sessions |
| Import Management | Imports and validates schedules and academic records |
| Inbox | Displays notifications and pending operational items |
| Hall Allocation | Assigns courses and candidates to suitable halls |
| Seat Allocation | Assigns unique seats while applying spacing and accessibility rules |
| Invigilator Allocation | Assigns conflict-free invigilation duties with workload balancing |
| Student Portal | Displays published examination information to students |
| Invigilator Portal | Displays duties, halls, rosters, and attendance tools |
| Attendance Management | Records present, absent, and late attendance |
| Incident Management | Records malpractice, disruption, illness, and emergencies |
| Examination Completion | Records start/end information and final completion |
| Hall Management | Registers halls, layouts, seats, and availability |
| Student Management | Maintains student records and eligibility |
| Staff Management | Maintains staff records and availability |
| Academic Management | Maintains faculties, departments, programmes, courses, and classes |
| Reports | Produces allocation, attendance, incident, and operational reports |
| System Settings | Stores allocation ratios, spacing, and approval rules |
| Backup and Recovery | Performs controlled database backup and recovery operations |

## Core services

- User Management: authentication, roles, permissions, account status, and login history
- Notifications: in-app and email notification delivery
- File Storage Services: imports and supporting incident evidence
- Audit Logs: records important actions and allocation changes
- Event Bus: coordinates allocation, publication, notification, and completion events

## Allocation principles

- No duplicate seat or student allocation
- No allocation to blocked seats
- Accessible seating for approved needs
- Separation of candidates from the same course where possible
- Configurable checkerboard and empty-seat spacing
- Transaction-safe allocation runs
- Versioned and historical allocation records
- Round-robin workload balancing for invigilators
- Conflict and capacity warnings rather than silent incomplete allocation

## Current implementation status

The workspace currently includes login, role middleware, dashboards, academic and hall management views, examinations, seat allocation, invigilator duties, publication, student and invigilator portal routes, attendance, incidents, reports, settings, audit records, and test scripts.

Import, complete PDF generation, SMS delivery, backup automation, QR seat verification, and approval review screens should be delivered as subsequent implementation slices.

## Testing

- PHP syntax validation
- Password verification and secure-token checks
- 615-candidate capacity and allocation checks
- Duplicate student and seat checks
- Accessibility and blocked-seat checks
- Hall and invigilator coverage checks
- Allocation success and publication checks
- 10-second allocation performance target
