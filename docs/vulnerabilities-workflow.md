# Vulnerability Workflows & How They Work

This guide explains the workflow of each web vulnerability associated with **SplashWash**—how the flaw works end-to-end, where it appears (or originally appeared before the `FIX` hardening pass), and its current status in the codebase.

---

## Summary Matrix

| Vulnerability | Original / Lab Design | Current Status in Codebase | Key Files |
|---|---|---|---|
| **SQL Injection (SQLi)** | Unparameterized string interpolation in SQL queries | **Mitigated** (PDO prepared statements + regex pre-filter) | `login.php`, `register.php`, `create_service.php`, `create_appointment.php`, `input_security.php` |
| **Cross-Site Scripting (XSS)** | Raw DB values echoed in HTML / `innerHTML +=` | **Mitigated** (`htmlspecialchars` + `textContent`) | `view_services.php`, `services.js`, `admin_view.html`, `view.html`, `technician.html` |
| **Cross-Site Request Forgery (CSRF)** | State-changing forms without anti-CSRF tokens | **Active** (no CSRF tokens; `SameSite=Lax` helps only partially) | `login.php`, `register.php`, `create_service.php`, `create_appointment.php`, `logout.php` |
| **Plaintext Password Storage** | Passwords stored and compared in plaintext | **Partially Mitigated** (`bcrypt` on register; plaintext fallback on login for seed data) | `register.php`, `login.php`, `db/car_wash_db.sql` |
| **Broken Access Control (BAC)** | Unauthenticated/unrestricted endpoints and role escalation | **Mitigated** (session checks, role checks, role whitelist) | `view_services.php`, `create_service.php`, `create_appointment.php`, `register.php`, `admin.php`, `technician.php` |
| **Weak / Default Credentials** | `root` with empty password in local DB config + simple seed passwords | **Active** (local defaults + seed passwords) | `db_connection.php`, `db/car_wash_db.sql` |
| **Session Fixation & Timeout** | Unrotated session IDs / no inactivity expiry | **Mitigated** (`session_regenerate_id(true)`, 30-min rolling timeout) | `login.php`, `session.php` |

---

## 1. SQL Injection (SQLi)

### How the Workflow Works
When user input is concatenated directly into a SQL string, characters like `'`, `"`, or SQL keywords (`OR`, `UNION`, `--`) alter the structure of the query itself rather than being treated as data.

```mermaid
flowchart LR
    A["User submits form input"] --> B["PHP builds raw SQL string"]
    B --> C["Database parses input as SQL syntax"]
    C --> D["Auth bypass / data leak / unauthorized write"]
```

### Where It Appeared in SplashWash
- **`application/php/auth/login.php`** (original query noted in comments):
  `"SELECT * FROM users WHERE username = '$username' AND password = '$password'"`
  - *Workflow*: Submitting a crafted `username` could short-circuit the `WHERE` clause and authenticate as the first user in `users` (e.g., `admin`) without knowing the password.
- **`application/php/auth/register.php`**, **`create_service.php`**, **`create_appointment.php`**:
  - Unquoted integer or string variables (`$user_id`, `$request_id`, `$car_model`, `$notes`) were interpolated directly into `INSERT` statements.

### Current Mitigation
- All database queries now use **PDO prepared statements** (`$pdo->prepare(...)` + `execute([...])`) with `PDO::ATTR_EMULATE_PREPARES => false`, separating SQL structure from data.
- `application/php/config/input_security.php` (`block_sql_injection()`) also runs a regex pre-check for common SQLi patterns (`UNION SELECT`, `OR 1=1`, `--`, `/*`) and returns `400 Bad Request`.

---

## 2. Cross-Site Scripting (XSS — Stored)

### How the Workflow Works
Stored XSS happens when untrusted input is saved to the database and later rendered into a page's HTML without escaping, causing the victim's browser to execute it as JavaScript.

```mermaid
flowchart LR
    A["User submits malicious car_model or description"] --> B["Saved in service_requests table"]
    B --> C["Admin / Technician / Customer opens view"]
    C --> D["Browser renders unescaped HTML/JS"]
    D --> E["Script executes in victim's session"]
```

### Where It Appeared in SplashWash
- **`application/php/services/view_services.php`**: Originally echoed `$r['car_model']`, `$r['username']`, `$r['service_description']`, and `$r['status']` directly into `<div class='service'>` HTML.
- **`application/static/scripts/services.js`** & **`application/views/services/view.html`** & **`application/views/dashboard/admin_view.html`**: Originally used `innerHTML += ...` to insert server values into the DOM.

### Current Mitigation
- **Server-side**: `view_services.php`, `login.php`, and `register.php` encode output with `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
- **Client-side**: `services.js`, `view.html`, `admin_view.html`, and `technician.html` build DOM nodes with `document.createElement()` and assign text via `.textContent` instead of `innerHTML`.

---

## 3. Cross-Site Request Forgery (CSRF) — *Active*

### How the Workflow Works
If a user is logged into SplashWash, their browser automatically attaches the PHP session cookie (`PHPSESSID`) to requests sent to the app's origin. Without a secret per-session/per-form CSRF token, an external site can trigger a state-changing `POST` request on the user's behalf.

```mermaid
flowchart LR
    A["User logs into SplashWash (session cookie set)"] --> B["User visits malicious page"]
    B --> C["Page auto-submits hidden POST form to SplashWash"]
    C --> D["Browser sends PHPSESSID cookie automatically"]
    D --> E["PHP endpoint executes action as the logged-in user"]
```

### Where It Applies in SplashWash
- **`application/php/services/create_service.php`** (creates a service request as the logged-in user)
- **`application/php/appointments/create_appointment.php`** (schedules/assigns an appointment if an `admin` is logged in)
- **`application/php/auth/logout.php`** (logs the user out)
- **`application/php/auth/register.php`** / **`login.php`**

### Current Status
- **No anti-CSRF tokens** are generated or validated on any form or endpoint.
- `session.php` sets `SameSite=Lax` on the session cookie, which blocks cross-site `POST` cookies in modern browsers, but `create_service.php` / `create_appointment.php` still lack explicit server-side CSRF token verification.

---

## 4. Plaintext Password Storage — *Partially Mitigated*

### How the Workflow Works
Storing passwords in plaintext means anyone with database read access (via SQLi, backup exposure, or shared DB credentials) immediately obtains every user's actual password.

```mermaid
flowchart LR
    A["User registers with password"] --> B["Stored directly without hashing"]
    B --> C["DB leak / phpMyAdmin exposure"]
    C --> D["All user credentials compromised"]
```

### Current Status in SplashWash
- **Registration (`application/php/auth/register.php`)**: **Mitigated** — hashes new passwords using `password_hash($password, PASSWORD_BCRYPT)`.
- **Seed Data (`db/car_wash_db.sql`)**: **Active for demo accounts** — the 8 pre-seeded accounts (`admin`, `tech1`, `tech2`, `john_doe`, etc.) still store plaintext passwords.
- **Login (`application/php/auth/login.php`)**: Uses `password_verify($password, $user['password'])`, but retains a plaintext fallback (`$password === $user['password']`) so the seeded demo accounts can still log in.

---

## 5. Broken Access Control (BAC)

### How the Workflow Works
Broken access control occurs when the server fails to verify **who** the user is (authentication) or **whether their role permits the action** (authorization), or when it trusts client-supplied role/user fields.

```mermaid
flowchart LR
    A["Unauthenticated or low-privilege user"] --> B["Directly requests admin/service endpoint"]
    B --> C{"Server checks session & role?"}
    C -- "No (Vulnerable)" --> D["Unauthorized data access or privilege escalation"]
    C -- "Yes (Fixed)" --> E["401 Unauthorized / 403 Forbidden"]
```

### Where It Appeared in SplashWash
1. **Unauthenticated data exposure (`view_services.php`)**: Previously returned all customers' service requests to any visitor without checking `$_SESSION['user_id']`.
2. **Role escalation on registration (`register.php`)**: A user could tamper with the `role` `POST` parameter (e.g., setting `role=admin`) to register an admin account.
3. **Admin/Technician endpoints (`create_appointment.php`, `admin.php`, `technician.php`)**: Needed strict role enforcement.

### Current Mitigation
- `view_services.php` requires login (`401` if missing) and scopes results: `admin` / `technician` see all requests; `customer` sees only `WHERE sr.user_id = ?`.
- `create_service.php` requires login (`401`) and derives `user_id` strictly from `(int) $_SESSION['user_id']`.
- `create_appointment.php` enforces `$_SESSION['role'] === 'admin'` (`403` otherwise).
- `register.php` whitelists `role` to `['customer', 'technician']`, defaulting any other value (including `'admin'`) to `'customer'`.
- `application/views/dashboard/admin.php` and `technician.php` verify session and role on the server before including `admin_view.html` / `technician_view.html`. *(Note: `application/views/dashboard/technician.html` and `admin_view.html` are static files if accessed directly by URL, though their data comes from the protected PHP endpoints.)*

---

## 6. Weak / Default Credentials — *Active*

### How the Workflow Works
Default database and application credentials allow predictable access in local or misconfigured environments.

- **`application/php/config/db_connection.php`**: Defaults to `$user = 'root'` and `$pass = ''` (standard XAMPP local default) unless overridden by `DB_USER` / `DB_PASS` environment variables.
- **`db/car_wash_db.sql`**: Seeds predictable credentials such as `admin` / `admin123` and `tech1` / `tech123`.

---

## 7. Session Fixation & Missing Expiry

### How the Workflow Works
If a server keeps the same session ID before and after login, an attacker who sets or knows the pre-login `PHPSESSID` can hijack the authenticated session once the victim logs in.

### Current Mitigation
- **`application/php/auth/login.php`**: Calls `session_regenerate_id(true)` immediately after verifying credentials, invalidating the old session ID.
- **`application/php/config/session.php`**: Enforces a 30-minute (`1800` seconds) rolling inactivity timeout and sets `httponly => true` and `samesite => 'Lax'` on session cookies.
