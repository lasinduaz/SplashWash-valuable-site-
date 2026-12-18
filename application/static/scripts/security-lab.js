// Displays harmless, local-only SQLi/XSS verification guidance on each page.
(function () {
  const profiles = {
    login: {
      title: 'Login security checks',
      probe: "SQLi username: ' OR '1'='1 | XSS username: <script>alert('xss')</script>",
      command: "curl -i -H \"X-CSRF-Token: $TOKEN\" --data-urlencode \"username=' OR '1'='1\" --data-urlencode 'password=anything' http://localhost:8080/application/php/auth/login.php",
      expected: 'Login must fail with 400/401. No login bypass, script execution, redirect, or cookie output should occur.'
    },
    register: {
      title: 'Registration security checks',
      probe: "SQLi username: test' OR '1'='1 | XSS username: xss_<script>alert(1)</script>",
      command: "curl -i -H \"X-CSRF-Token: $TOKEN\" --data-urlencode \"username=test' OR '1'='1\" --data-urlencode 'password=safe123' --data-urlencode 'role=customer' http://localhost:8080/application/php/auth/register.php",
      expected: 'The SQLi probe must be rejected with 400 and no user created. XSS must be escaped as text; no alert may run.'
    },
    service: {
      title: 'Service form security checks',
      probe: "SQLi car model: ' OR '1'='1 | XSS car model: <img src=x onerror=alert(1)>",
      command: "curl -i -H \"X-CSRF-Token: $TOKEN\" --data-urlencode \"car_model=' OR '1'='1\" --data-urlencode 'service_description=test' http://localhost:8080/application/php/services/create_service.php",
      expected: 'The SQLi probe must return 400 and insert no row. XSS must remain inert text and never execute.'
    },
    appointment: {
      title: 'Appointment form security checks',
      probe: "SQLi technician ID: 1 OR 1=1 | XSS notes: <svg onload=alert(1)>",
      command: "curl -i -H \"X-CSRF-Token: $TOKEN\" --data-urlencode 'request_id=1' --data-urlencode 'scheduled_for=2099-01-01 10:00:00' --data-urlencode 'assigned_to=1 OR 1=1' --data-urlencode 'notes=test' http://localhost:8080/application/php/appointments/create_appointment.php",
      expected: 'The technician ID must fail validation with 400. Notes must never execute as HTML or JavaScript.'
    },
    view: {
      title: 'Output encoding check',
      probe: 'Create a record containing: <script>alert(1)</script>',
      command: "curl -i http://localhost:8080/application/php/services/view_services.php",
      expected: 'Authorized records may be displayed, but submitted markup must appear as text or be escaped. No alert should run.'
    }
  };

  const profile = profiles[document.body.dataset.securityPage];
  if (!profile) return;

  const panel = document.createElement('aside');
  panel.className = 'card security-lab-panel';
  panel.style.marginTop = '1rem';
  const details = document.createElement('details');
  const summary = document.createElement('summary');
  summary.textContent = 'Local security testing: ' + profile.title;
  details.appendChild(summary);

  const intro = document.createElement('p');
  intro.className = 'small';
  intro.textContent = 'Use only on this local demo. These probes are non-destructive and should never bypass authentication or execute JavaScript.';
  details.appendChild(intro);

  const probe = document.createElement('p');
  probe.className = 'small';
  probe.textContent = profile.probe;
  details.appendChild(probe);

  const label = document.createElement('p');
  label.className = 'small';
  label.textContent = 'Command (first obtain $TOKEN from csrf_token.php):';
  details.appendChild(label);

  const command = document.createElement('pre');
  command.style.whiteSpace = 'pre-wrap';
  command.textContent = profile.command;
  details.appendChild(command);

  const expected = document.createElement('p');
  expected.className = 'small';
  expected.textContent = 'Expected result: ' + profile.expected;
  details.appendChild(expected);

  panel.appendChild(details);
  (document.querySelector('main') || document.body).appendChild(panel);
})();
