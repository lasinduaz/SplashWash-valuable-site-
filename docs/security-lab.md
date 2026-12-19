# Safe SQL Injection and XSS Checks

Use these checks only against a local SplashWash instance that you own, for example `http://localhost:8080`. These are non-destructive probes: they must not dump data, modify records, or execute JavaScript.

## How to read the results

SQL injection (SQLi) attempts try to change the meaning of a database query by inserting SQL syntax into an input field. In this application, the expected result is a `400` response saying `Suspicious input detected.` or a normal validation error. The input must not log in, bypass a required field, reveal database data, or create a record.

XSS attempts try to make a browser execute markup or JavaScript that was submitted as data. In this application, the expected result is that the text appears literally, or is rejected/escaped. No alert, redirect, cookie display, or other script execution should occur.

## Page-by-page checks

| Page | Input to test | Expected SQLi result | Expected XSS result |
|---|---|---|---|
| `views/auth/login.html` | Username: `' OR '1'='1`; password: `anything` | Login fails; the request is rejected as suspicious or returns `401`. | The username is never rendered back as HTML or executed; the login fails safely. |
| `views/auth/register.html` | Username: `test' OR '1'='1`; password: `safe123`; then try a unique username | SQLi probe is rejected. With a normal username, registration succeeds and the password is stored as a hash. | Username such as `<script>alert('xss')</script>` is rejected by the input guard or returned as text; no alert runs. |
| `views/services/create.html` | Car model: `' OR '1'='1`; description: `test` | The request is rejected with `400`; no service request is inserted. | Use car model `<img src=x onerror=alert('xss')>`; it must not execute when the result is shown. |
| `views/services/view.html` | First create a service using `<script>alert('xss')</script>` as a value, then open the page | Not a write endpoint; it only displays authorized rows. | The submitted value is shown as text or safely escaped; no alert runs. |
| `views/dashboard/admin.php` | In the New Service modal, test the same service fields | The request is rejected with `400`; no row is created. | Markup in the car model/description is rendered with `textContent`; no script executes. |
| `views/scheduling/calendar.html` | Request ID: `1`; assigned technician: `1 OR 1=1`; notes: `test` | The assigned technician field fails integer validation; no appointment is created. | Use notes `<svg onload=alert('xss')>`; it must never be executed or rendered as active markup. |
| `views/dashboard/technician.php` | Load after signing in as `tech1` | No user-controlled SQL is accepted by the appointment read endpoint. | Appointment fields are inserted with `textContent`; stored markup remains inert. |

The direct `.html` dashboard shells (`admin_view.html`, `technician_view.html`, and `technician.html`) should return `403` when requested directly. Use the authenticated `.php` wrappers for the normal test.

## Browser procedure

1. Start the local application with Docker Compose or the project’s normal XAMPP setup.
2. Open the page in a private browser window and sign in where required.
3. Enter one probe at a time into the named field and submit the form.
4. Confirm the HTTP result in the browser’s Network panel and confirm the database did not gain an unexpected row.
5. For XSS, confirm that no alert appears and that the value is visible only as text. Never replace these probes with payloads intended to steal cookies or alter data.

## Command-line checks with `curl`

Run these commands from the project machine only. They assume the Docker app is available at `http://localhost:8080`, `curl` is installed, and `jq` is available. Do not point them at a public or third-party site.

Set up a cookie jar and helper for the session CSRF token:

```sh
BASE='http://localhost:8080'
COOKIE_JAR="$(mktemp)"

csrf_token() {
  curl -fsS -c "$COOKIE_JAR" -b "$COOKIE_JAR" "$BASE/application/php/auth/csrf_token.php" \
    | jq -r '.csrf_token'
}
```

### Login page

The SQLi probe must fail; it must not authenticate:

```sh
TOKEN="$(csrf_token)"
curl -i -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode "username=' OR '1'='1" \
  --data-urlencode 'password=anything' \
  "$BASE/application/php/auth/login.php"
```

Expected result: HTTP `400` with `Suspicious input detected.` or HTTP `401` with `Invalid credentials.`. It must not return `Login successful`.

The XSS probe must be treated as username text and must not execute in a browser:

```sh
TOKEN="$(csrf_token)"
curl -i -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode "username=<script>alert('xss')</script>" \
  --data-urlencode 'password=anything' \
  "$BASE/application/php/auth/login.php"
```

Expected result: a failed login; no script is returned as executable HTML.

### Registration page

```sh
TOKEN="$(csrf_token)"
curl -i -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode "username=test' OR '1'='1" \
  --data-urlencode 'password=safe123' \
  --data-urlencode 'role=customer' \
  "$BASE/application/php/auth/register.php"
```

Expected result: HTTP `400` and `Suspicious input detected.`. For the XSS check, replace the username with `xss_<script>alert(1)</script>` and use a unique username; the response must escape the username and no alert may run.

### Service creation page and admin modal

First log in locally with the seeded admin account, then fetch a fresh token:

```sh
TOKEN="$(csrf_token)"
curl -fsS -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode 'username=admin' \
  --data-urlencode 'password=admin123' \
  "$BASE/application/php/auth/login.php"

TOKEN="$(csrf_token)"
curl -i -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode "car_model=' OR '1'='1" \
  --data-urlencode 'service_description=test' \
  "$BASE/application/php/services/create_service.php"
```

Expected result: HTTP `400`; no service request is inserted. For XSS, replace `car_model` with `<img src=x onerror=alert(1)>`. Expected result: no alert; any displayed value is inert text.

The same two payloads can be entered into the New Service modal on `admin.php`; the browser should show an error for the SQLi probe and a safe, non-executing value for the XSS probe.

### Scheduling page

This endpoint requires an admin session. The SQLi probe is placed in the numeric technician field:

```sh
TOKEN="$(csrf_token)"
curl -i -b "$COOKIE_JAR" \
  -H "X-CSRF-Token: $TOKEN" \
  --data-urlencode 'request_id=1' \
  --data-urlencode 'scheduled_for=2099-01-01 10:00:00' \
  --data-urlencode 'assigned_to=1 OR 1=1' \
  --data-urlencode 'notes=test' \
  "$BASE/application/php/appointments/create_appointment.php"
```

Expected result: HTTP `400` stating that the technician ID must be a positive integer; no appointment is inserted. For XSS, use `notes=<svg onload=alert(1)>`; expected result is no script execution and no unsafe HTML rendering.

### Read-only pages and protected dashboards

`services/view.html`, `learn.html`, and the home page have no user-controlled form fields, so there is no direct SQLi/XSS submission command for them. Verify their network requests return only the current user’s authorized data.

The direct dashboard shells must be denied:

```sh
curl -i "$BASE/application/views/dashboard/admin_view.html"
curl -i "$BASE/application/views/dashboard/technician_view.html"
curl -i "$BASE/application/views/dashboard/technician.html"
```

Expected result: HTTP `403`. The authenticated `admin.php` and `technician.php` wrappers are the supported routes.

Clean up the temporary cookie file after testing:

```sh
rm -f "$COOKIE_JAR"
```

## Why the checks are safe

- PDO prepared statements keep input separate from SQL syntax.
- `block_sql_injection()` rejects common SQLi probes early, while prepared statements remain the primary defense.
- Server responses escape database values with `htmlspecialchars()`.
- Client-side rendering uses `textContent` instead of assigning untrusted values to `innerHTML`.
- CSRF tokens are fetched for browser requests that change state.
