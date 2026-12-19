(function () {
  const content = {
    login: ['Login security checks', "SQLi: ' OR '1'='1 | XSS: <script>alert(1)</script>", 'Login must fail with 400/401; no bypass or script execution.'],
    register: ['Registration security checks', "SQLi: test' OR '1'='1 | XSS: xss_<script>alert(1)</script>", 'SQLi must be rejected; XSS must appear only as escaped text.'],
    service: ['Service form security checks', "SQLi: ' OR '1'='1 | XSS: <img src=x onerror=alert(1)>", 'No row should be created from SQLi; markup must remain inert.'],
    appointment: ['Appointment security checks', 'SQLi: 1 OR 1=1 in technician ID | XSS: <svg onload=alert(1)> in notes', 'Technician ID must fail validation with 400; notes must not execute.'],
    view: ['Output encoding check', 'Create a record containing <script>alert(1)</script>', 'The value must be escaped or displayed as plain text; no alert should run.']
  };
  const entry = content[document.body.dataset.securityPage];
  if (!entry) return;
  const panel = document.createElement('aside');
  panel.className = 'card security-lab-panel';
  const details = document.createElement('details');
  const summary = document.createElement('summary');
  summary.textContent = 'Local security testing · ' + entry[0];
  details.appendChild(summary);
  [
    'Use only on this local demo. These probes are non-destructive.',
    'Probe: ' + entry[1],
    'Expected result: ' + entry[2],
    'Command pattern: curl -i -H "X-CSRF-Token: $TOKEN" --data-urlencode "field=PROBE" http://localhost:8080/application/php/ENDPOINT'
  ].forEach((text, index) => {
    const element = document.createElement(index === 3 ? 'pre' : 'p');
    element.className = 'small';
    element.textContent = text;
    details.appendChild(element);
  });
  panel.appendChild(details);
  (document.querySelector('main') || document.body).appendChild(panel);
})();
