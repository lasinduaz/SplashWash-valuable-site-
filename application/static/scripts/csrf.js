// Fetches and caches the session CSRF token for state-changing POST requests.
(function () {
  const scriptUrl = document.currentScript.src;
  const csrfUrl = new URL('../../php/auth/csrf_token.php', scriptUrl).href;
  let cachedToken = null;

  window.getCsrfToken = async function () {
    if (cachedToken) return cachedToken;
    const res = await fetch(csrfUrl, { credentials: 'same-origin' });
    if (!res.ok) throw new Error('Failed to obtain CSRF token.');
    const data = await res.json();
    cachedToken = data.csrf_token;
    return cachedToken;
  };
})();
