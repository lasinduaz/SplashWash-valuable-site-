# SplashWash — Project Overview

**SplashWash** (`carwash/app`) is a PHP 8.2+ and MySQL 8.0 Car Wash Management web application. Originally structured as a cybersecurity training lab for practicing OWASP Top 10 concepts (SQL injection, XSS, broken access control, plaintext passwords), the codebase has subsequently undergone a **security-hardening pass** across its PHP endpoints, session handling, and frontend views.

---

## Documentation Index

| Document | Description |
|---|---|
| [Architecture & Endpoints](architecture.md) | System architecture, auth/request flow, frontend views, and PHP API endpoints |
| [Database Schema](database.md) | ER diagram, table definitions, foreign keys, indexes, and seed data |
| [Security & Testing](security-and-testing.md) | Hardened security controls, remaining gaps, and PHPUnit / Docker test setup |
| [Vulnerability Workflows](vulnerabilities-workflow.md) | Step-by-step workflow of each vulnerability, how it works, and its current status |

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.2+ (vanilla PHP with PDO `pdo_mysql`, PSR-4 autoloading via Composer) |
| **Frontend** | HTML5, CSS3 (`application/static/styles/main.css`), Bootstrap 5.3.3 (CDN), Vanilla JS (`fetch` + `FormData`) |
| **Database** | MySQL 8.0 / MariaDB (`utf8mb4_unicode_ci`) |
| **Web Server** | Apache (`php:8.2-apache` in Docker, or XAMPP/LAMP locally) |
| **Testing** | PHPUnit 11 (`tests/Unit`, `tests/Feature`) |
| **Containers** | Docker & Docker Compose (`app`, `db`, `phpmyadmin`) |

---

## Repository Structure

```text
SplashWash-valuable-site-/
├── index.html                          # Public landing page
├── composer.json                       # PSR-4 autoload (App\ -> application/php/) & PHPUnit 11
├── phpunit.xml                         # Unit & Feature test suites + test DB env defaults
├── Dockerfile                          # php:8.2-apache image with pdo_mysql & Composer
├── docker-compose.yml                  # Dev stack: app (:8080), db (:3306), phpmyadmin (:8081)
├── docker-compose.test.yml             # CI/test overrides (car_wash_test DB on :3307)
├── db/
│   ├── car_wash_db.sql                 # Schema + seed data (users, service_requests, appointments)
│   └── deletedb.sql                    # Database teardown script
├── docker/
│   └── apache.conf                     # Apache VirtualHost config (/var/www/html)
├── tests/
│   ├── Unit/ServiceRequestTest.php     # Pure logic tests (statuses, roles, dates, passwords)
│   └── Feature/DatabaseTest.php        # PDO integration tests against car_wash_test
├── docs/                               # Project documentation (this folder)
└── application/
    ├── php/
    │   ├── config/
    │   │   ├── db_connection.php       # PDO connection with env var overrides
    │   │   ├── session.php             # Rolling 30-min session timeout & cookie flags
    │   │   └── input_security.php      # Regex-based SQLi pattern blocker
    │   ├── auth/
    │   │   ├── login.php               # Authenticates user, sets session & X-Role-Redirect
    │   │   ├── register.php            # Registers customer/technician with bcrypt hash
    │   │   ├── logout.php              # Destroys session, returns JSON
    │   │   └── session_status.php      # Returns JSON auth state, username, and role
    │   ├── services/
    │   │   ├── create_service.php      # Authenticated POST endpoint to create a request
    │   │   └── view_services.php       # Role-filtered HTML fragment of service requests
    │   └── appointments/
    │       └── create_appointment.php  # Admin-only POST endpoint to schedule appointments
    ├── static/
    │   ├── scripts/
    │   │   ├── auth.js                 # Login & registration form handling
    │   │   ├── session.js              # Polls session_status.php and injects Logout button
    │   │   └── services.js             # Service creation form submission & safe DOM rendering
    │   └── styles/
    │       └── main.css                # Shared application stylesheet
    └── views/
        ├── learn.html                  # Educational security concepts page
        ├── auth/
        │   ├── login.html
        │   └── register.html
        ├── services/
        │   ├── create.html
        │   └── view.html
        ├── scheduling/
        │   └── calendar.html           # Appointment scheduling form
        └── dashboard/
            ├── admin.php               # Server-guarded wrapper -> admin_view.html
            ├── admin_view.html         # Admin dashboard UI
            ├── technician.php          # Server-guarded wrapper -> technician_view.html
            ├── technician_view.html    # Technician dashboard UI
            └── technician.html         # Standalone technician view
```

---

## Core User Roles & Capabilities

| Role | Entry Point (Post-Login) | Capabilities |
|---|---|---|
| **Customer** | `application/views/services/view.html` | Register, log in, create service requests, view their own service requests |
| **Technician** | `application/views/dashboard/technician.php` | Register, log in, view all service requests via `view_services.php` |
| **Admin** | `application/views/dashboard/admin.php` | Log in (seed/DB account), view all service requests, create service requests, schedule appointments (`calendar.html` -> `create_appointment.php`) |

---

## Running the Project

- **Docker Compose**: Run `docker compose up --build` to start Apache/PHP on `http://localhost:8080`, MySQL 8.0 on `localhost:3306`, and phpMyAdmin on `http://localhost:8081`.
  - *Note*: `docker-compose.yml` mounts `./car_wash_db.sql`, which is currently an empty directory in the repo root, whereas the actual SQL schema resides at `db/car_wash_db.sql`.
- **XAMPP / Local LAMP**: Place the repository in your web root (e.g., `/opt/lampp/htdocs/SplashWash-valuable-site-`), import `db/car_wash_db.sql`, and configure credentials in `application/php/config/db_connection.php` (or via `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables).
