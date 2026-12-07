# AI-Driven Hostel & Room Management Platform

A web platform that moves university hostel admission and management online, with an
**AI room-recommendation engine** that helps wardens allocate rooms fairly. Built with
**PHP 8 and MySQL** (no framework), so it runs on **XAMPP**. Based on the CSE-315 Software
Engineering project at Daffodil International University.

![AI recommendations](docs/ai-recommendations.png)

## Features

**Students**
- Register, sign in and apply for a room online (room type, floor, budget, AC/bath needs,
  sleep schedule and study style)
- See AI-suggested rooms with the reasons behind each suggestion
- Live bed availability per hostel
- Report maintenance problems and follow their status
- Notifications for allocation decisions, complaint updates and visitors

**Wardens**
- Overview of pending applications, occupancy, open complaints and visitors inside
- Review applications with the top 5 AI-ranked rooms and allocate in one click, or reject with a note
- Colour-coded occupancy map of every room, with resident check-out
- Manage complaints (open → in progress → resolved) with responses to students
- Digital visitor entry/exit log

**Admins**
- Everything a warden can do, plus reports (occupancy, applications, complaints by category)
  with CSV export, adding hostels and rooms, and managing staff accounts

## How the AI recommendation works

`includes/recommender.php` is written in plain PHP with no external libraries. It scores every
room that has a free bed in a hostel of the right gender:

| Signal | Weight | Method |
|---|---|---|
| Preference match | 50% | Student wishes and room features become numeric vectors (type, floor, fee, AC, bath), compared with **cosine similarity** |
| Roommate compatibility | 30% | Share of current occupants with the same sleep schedule and study style |
| Learned from history | 20% | **k-nearest neighbours** (Euclidean distance) finds the 5 most similar past approved students and checks how often they got rooms of this type and floor |

Rooms over budget are penalised but still shown as a fallback. Every suggestion lists
plain-language reasons ("On preferred floor 2", "Compatible roommates", …), and the warden
always makes the final decision.

## Run it with XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\hostel-management`.
3. Open http://localhost/phpmyadmin, click **New**, and create a database named `hostel_db`
   (collation `utf8mb4_general_ci`).
4. Open http://localhost/hostel-management/install.php. It creates the tables and loads demo data.
   Delete `install.php` afterwards.
5. Open http://localhost/hostel-management and sign in:

| Role | Email | Password |
|---|---|---|
| Student (pending application) | `abidur@student.test` | `student123` |
| Warden | `warden@hostel.test` | `warden123` |
| Admin | `admin@hostel.test` | `admin123` |

Database settings are in `config.php` (XAMPP defaults: user `root`, no password).

**Without MySQL:** set the environment variable `DB_DRIVER=sqlite`, run
`php database/seed.php`, then `php -S localhost:8000`.

## Tests

```bash
php tests/run_tests.php
```

15 tests cover password hashing, registration checks, the recommendation ranking, the
one-application rule, bed allocation, the gender rule for hostels, full rooms, roommate
compatibility, rejection, complaints, visitors and check-out. They use a temporary SQLite
database, so MySQL is not needed.

## Security

- Passwords hashed with `password_hash()` (bcrypt)
- All SQL uses PDO prepared statements (no SQL injection)
- All output escaped with `htmlspecialchars()` (no XSS)
- CSRF token on every form
- Role checks on every page; allocations run inside a database transaction

## Database

8 tables: `users`, `hostels`, `rooms`, `applications`, `allocations`, `complaints`,
`visitors`, `notifications`. See `database/schema_mysql.sql`.

## Project structure

```
index.php, login.php, register.php, logout.php, notifications.php, install.php
config.php                Database settings
includes/
  bootstrap.php           Loads everything; starts the session
  db.php                  PDO connection and query helpers
  auth.php                Login, roles, CSRF protection
  services.php            Business rules (applications, allocations, complaints, visitors)
  recommender.php         AI room-recommendation engine
  helpers.php, partials.php, header.php, footer.php
student/                  Student pages
warden/                   Warden pages
admin/                    Admin pages (reports, CSV export, rooms, users)
database/                 MySQL and SQLite schemas, seed script
tests/run_tests.php       Tests
assets/style.css          Styles
```

## Screenshots

| Student dashboard | Occupancy map | Reports |
|---|---|---|
| ![](docs/student-dashboard.png) | ![](docs/occupancy.png) | ![](docs/reports.png) |

## Team

Designed as a team project for CSE-315 Software Engineering: Abidur Rahman, Tasnim Ahmed,
Fatin Israk Sakib, S.H.M Shazib and Mostofa Al Hossain. Supervised by Abdus Sattar,
Associate Professor, Dept. of CSE, DIU.
