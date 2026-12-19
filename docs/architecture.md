# Architecture & Endpoints

SplashWash follows a **thin-client, server-rendered/API-hybrid architecture**: static HTML views communicate asynchronously with vanilla PHP endpoints using `fetch` and `FormData`, while role-protected dashboards are gated by PHP wrapper scripts (`admin.php`, `technician.php`) before requiring their HTML templates.

---

## Request & Authentication Flow

```mermaid
sequenceDiagram
    actor User
    participant View as HTML/JS View
    participant Auth as auth/*.php
    participant Session as config/session.php
    participant DB as MySQL (PDO)

    User->>View: Submit login form (auth.js)
    View->>Auth: POST /application/php/auth/login.php
    Auth->>Session: start_app_session()
    Auth->>DB: SELECT * FROM users WHERE username = ?
    DB-->>Auth: User record
    Auth->>Auth: Verify password & regenerate session ID
    Auth-->>View: 200 OK + X-Role-Redirect header
    View->>User: Redirect to role dashboard / services view

    Note over View,Session: Subsequent page loads
    View->>Auth: GET /application/php/auth/session_status.php
    Auth->>Session: start_app_session() (30-min rolling timeout)
    Auth-->>View: JSON { authenticated, username, role }
```

---

## Configuration Layer (`application/php/config/`)

| File | Responsibility |
|---|---|
| `db_connection.php` | Creates `$pdo` (`PDO::ERRMODE_EXCEPTION`, `PDO::FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false`, `utf8mb4`). Reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` env vars with local XAMPP defaults (`localhost`, `3306`, `car_wash_db`, `root`, `""`). Hides detailed errors when `APP_ENV=production`. |
| `session.php` | Defines `SESSION_TIMEOUT_SECONDS = 1800` (30 minutes). `start_app_session()` configures `HttpOnly`, `SameSite=Lax`, and `secure` (when HTTPS) cookies, enforces rolling inactivity expiration, and updates `$_SESSION['last_activity']`. `destroy_app_session()` clears session data and expires the cookie. |
| `input_security.php` | Provides `detect_sql_injection()` and `block_sql_injection()`, which inspect string inputs against regex patterns (`UNION SELECT`, `OR 1=1`, `--`, `/*`, `*/`, etc.) and terminate with `400 Bad Request` on match. |

---

## Backend Endpoints (`application/php/`)

### Authentication (`auth/`)

| Endpoint | Method | Auth Required | Behavior |
|---|---|---|---|
| `login.php` | `POST` | No | Validates `username` & `password`, runs `block_sql_injection()`, queries `users` via prepared statement, checks password (`password_verify()` with plaintext fallback for seed users), regenerates session ID, sets `$_SESSION['user_id']`, `username`, `role`, and returns `X-Role-Redirect` header. |
| `register.php` | `POST` | No | Validates `username` (3–100 chars) and `password` (≥ 6 chars), whitelists `role` to `['customer', 'technician']` (defaults to `customer`), hashes password with `PASSWORD_BCRYPT`, inserts via prepared statement. Returns `409` on duplicate username. |
| `logout.php` | `POST` | No | Starts and destroys the session, returning `{"logged_out": true}`. |
| `session_status.php` | `GET` | Yes (returns `401` if not) | Checks active session timeout and `$_SESSION['user_id']`; returns JSON with `authenticated`, `username`, and `role`. |

### Service Requests (`services/`)

| Endpoint | Method | Auth Required | Behavior |
|---|---|---|---|
| `create_service.php` | `POST` | Any logged-in user (`401` if not) | Validates `car_model` (1–255 chars) and `service_description`, runs `block_sql_injection()`, inserts into `service_requests` using `$_SESSION['user_id']`. |
| `view_services.php` | `GET` | Any logged-in user (`401` if not) | Queries `service_requests` joined with `users`. `admin` and `technician` see all requests; `customer` sees only their own (`WHERE sr.user_id = ?`). Outputs escaped HTML `<div class='service'>` blocks. |

### Appointments (`appointments/`)

| Endpoint | Method | Auth Required | Behavior |
|---|---|---|---|
| `create_appointment.php` | `POST` | `admin` only (`403` if not) | Validates `request_id` (int), optional `assigned_to` (int or `null`), `scheduled_for` (`Y-m-d H:i:s` or `Y-m-d\TH:i`), and `notes`. Inserts into `appointments` via prepared statement. |

---

## Frontend Views & Scripts

- **Views (`application/views/`)**:
  - `auth/login.html` & `auth/register.html` — Forms wired to `auth.js`.
  - `services/view.html` & `services/create.html` — Lists services from `view_services.php` and submits new requests via `services.js`.
  - `scheduling/calendar.html` — Appointment scheduling form posting to `create_appointment.php`.
  - `dashboard/admin.php` & `dashboard/technician.php` — Server-side session & role guards that render `admin_view.html` and `technician_view.html`.
  - `learn.html` — Educational reference page.
- **Scripts (`application/static/scripts/`)**:
  - `auth.js` — Handles `loginForm` and `registerForm` submissions, prevents double-submit, displays status messages, and redirects using `X-Role-Redirect`.
  - `services.js` — Submits `createServiceForm` to `create_service.php` and appends the created item using safe DOM nodes (`textContent`).
  - `session.js` — Calls `session_status.php` on page load and dynamically appends a `Log out` button to `.nav` when authenticated.
