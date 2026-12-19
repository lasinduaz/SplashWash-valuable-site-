# Security Posture & Testing

## Security Posture

The codebase has been hardened for local development testing. The guide in [`security-lab.md`](security-lab.md) documents harmless SQL injection and XSS probes and the expected blocked or escaped results.

### Implemented Controls

| Area | Control Implemented | Location |
|---|---|---|
| **SQL Injection** | Parameterized PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) + regex pre-filter (`block_sql_injection()`) | All PHP endpoints & `input_security.php` |
| **Cross-Site Scripting (XSS)** | Server-side `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` and client-side `textContent` DOM construction | `view_services.php`, `login.php`, `register.php`, `services.js`, `admin_view.html`, `view.html`, `technician.html` |
| **Authentication & Sessions** | `session_regenerate_id(true)` on login, 30-minute rolling inactivity timeout, `HttpOnly` & `SameSite=Lax` cookies | `session.php`, `login.php` |
| **Password Storage** | `password_hash(..., PASSWORD_BCRYPT)` on registration; `password_verify()` on login | `register.php`, `login.php` |
| **Access Control** | Server-side session & role checks on endpoints and dashboard PHP wrappers (`admin.php`, `technician.php`), role whitelist (`customer`, `technician`) on registration | `view_services.php`, `create_service.php`, `create_appointment.php`, `register.php`, `admin.php`, `technician.php` |

### Verification Notes

- CSRF tokens are required for login, registration, service creation, appointment creation, and logout.
- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- Appointment creation rejects past dates and unknown technician IDs.
- Dashboard shells are included through authenticated PHP wrappers and denied as direct browser requests.

---

## Testing Setup

Tests are configured in [`phpunit.xml`](../phpunit.xml) using **PHPUnit 11** (`composer test` -> `phpunit --configuration phpunit.xml`).

### Test Suites

1. **Unit Suite (`tests/Unit/ServiceRequestTest.php`)**
   - Pure logic tests with no database dependency.
   - Covers status validation (`open`, `in_progress`, `closed`), input trimming/escaping, role validation (`admin`, `technician`, `customer`), appointment date comparison, and minimum password length (6 chars).
2. **Feature Suite (`tests/Feature/DatabaseTest.php`)**
   - Integration tests against MySQL (`car_wash_test` on `127.0.0.1:3306` by default, or overridden via `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
   - Creates `users` and `service_requests` tables, truncates between tests, and verifies user insertion, unique username enforcement, user lookup, service request creation, and default `open` status.

### Docker Test Environment

`docker-compose.test.yml` overrides `docker-compose.yml` for isolated CI/test runs:
- Database: `car_wash_test`
- Credentials: `test_user` / `test_pass`
- Host port: `3307` (mapped to container `3306` to avoid colliding with a local dev MySQL instance)
