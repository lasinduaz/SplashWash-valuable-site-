// Shows session state and provides a server-backed logout action.

(function () {
  const scriptUrl = document.currentScript.src;
  const statusUrl = new URL('../../php/auth/session_status.php', scriptUrl).href;
  const logoutUrl = new URL('../../php/auth/logout.php', scriptUrl).href;
  const loginUrl = new URL('../../views/auth/login.html', scriptUrl).href;

  function addLogoutButton() {
    const nav = document.querySelector('.nav');
    if (!nav || document.getElementById('logoutBtn')) return;

    const button = document.createElement('button');
    button.id = 'logoutBtn';
    button.type = 'button';
    button.className = 'btn ghost';
    button.textContent = 'Log out';
    button.addEventListener('click', async () => {
      button.disabled = true;
      try {
        const fd = new FormData();
        if (window.csrfToken) fd.append('csrf_token', window.csrfToken);
        const response = await fetch(logoutUrl, {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        });
        if (!response.ok) throw new Error('Logout failed');
        window.location.href = loginUrl;
      } catch (error) {
        button.disabled = false;
        alert('Logout failed. Please try again.');
      }
    });
    nav.appendChild(button);
  }

  fetch(statusUrl, { credentials: 'same-origin' })
    .then(response => response.ok ? response.json() : null)
    .then(state => {
      if (state && state.authenticated) {
        window.csrfToken = state.csrf_token || window.csrfToken;
        addLogoutButton();
      }
    })
    .catch(() => {
      // Unauthenticated pages do not need to display a session error.
    });
})();
