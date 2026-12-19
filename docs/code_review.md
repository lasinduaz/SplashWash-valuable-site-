  Here is a code review of SplashWash based on the current codebase:
  ──────
  High / Critical Issues

  1. Docker Compose volume mounts break DB initialization and root paths
      • docker-compose.yml:42 mounts ./car_wash_db.sql:/docker-entrypoint-initdb.d/01_schema.sql:ro, but car_wash_db.sql in the repo root is an empty directory while the real schema is at
      db/car_wash_db.sql. Fresh MySQL container startup will fail to initialize the schema.
      • docker-compose.yml:21 mounts ./application:/var/www/html, which shadows /var/www/html/index.html and /var/www/html/vendor created by Dockerfile:18-28, and breaks relative links
      like ../../../index.html in application/views/.
  2. No CSRF protection on state-changing endpoints
      • application/php/services/create_service.php, application/php/appointments/create_appointment.php, application/php/auth/register.php, application/php/auth/login.php, and
      application/php/auth/logout.php do not generate or validate anti-CSRF tokens. While application/php/config/session.php:14 sets SameSite=Lax, explicit server-side CSRF tokens should
      still be enforced on POST actions.
  3. Plaintext password fallback & seed data
      • application/php/auth/login.php:36 falls back to $password === $user['password'] so the plaintext seed users in db/car_wash_db.sql:76-84 can log in. Replace seed passwords with
      bcrypt hashes and remove the plaintext comparison.

  ──────
  Medium Issues

  4. Optimistic UI bug in services.js on failed requests
      • In application/static/scripts/services.js:34-54, fetch(...).then(r => r.text()) does not check r.ok. If create_service.php returns 401 (unauthenticated) or 400 (validation error),
      the UI still appends the service card to #result and resets the form.
  5. Incomplete validation & missing read endpoint for appointments
      • application/php/appointments/create_appointment.php:31-55 validates date format, but does not reject past dates (even though tests/Unit/ServiceRequestTest.php:103-114 models that
      rule) and does not verify that assigned_to refers to a valid technician before inserting.

  7. Static dashboard HTML shells are directly reachable
      • application/views/dashboard/admin.php and application/views/dashboard/technician.php enforce session/role checks, but admin_view.html, technician_view.html, and technician.html can
      be loaded directly via URL (data endpoints remain protected, so only the empty UI shell is exposed).
  8. Unit tests don't exercise application code
      • tests/Unit/ServiceRequestTest.php only asserts on inline arrays and DateTime literals rather than testing the actual PHP modules.
  9. Root README.md is out of date
      • README.md:115-127 still describes SQLi, XSS, and broken access control as unmitigated, whereas the codebase has already been hardened against them.

  ──────