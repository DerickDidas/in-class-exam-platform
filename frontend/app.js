(() => {
  const root = document.documentElement;
  let theme = 'light';
  try {
    const savedTheme = localStorage.getItem('examflow-theme');
    if (savedTheme === 'dark' || savedTheme === 'light') theme = savedTheme;
  } catch (_) {}
  const applyTheme = () => {
    root.dataset.theme = theme;
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      const isDark = theme === 'dark';
      button.setAttribute('aria-pressed', String(isDark));
      button.setAttribute('aria-label', `Switch to ${isDark ? 'light' : 'dark'} theme`);
      const icon = button.querySelector('[data-theme-icon]');
      const label = button.querySelector('[data-theme-label]');
      if (icon) icon.textContent = isDark ? '☀' : '☾';
      if (label) label.textContent = isDark ? 'Light mode' : 'Dark mode';
    });
  };
  applyTheme();
  document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
    theme = theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('examflow-theme', theme); } catch (_) {}
    applyTheme();
  }));

  const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
  document.querySelectorAll('[data-client-timezone]').forEach((field) => { field.value = timezone; });
  document.querySelectorAll('[data-browser-zone]').forEach((element) => { element.textContent = timezone; });
  const pad = (number) => String(number).padStart(2, '0');
  document.querySelectorAll('input[data-utc-value]').forEach((field) => {
    const date = new Date(field.dataset.utcValue + 'Z');
    if (Number.isNaN(date.getTime())) return;
    field.value = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
  });
  document.querySelectorAll('time.local-time').forEach((element) => {
    const date = new Date(element.dateTime);
    if (!Number.isNaN(date.getTime())) {
      element.textContent = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short', timeZoneName: 'short' }).format(date);
      element.title = `${element.dateTime} (UTC)`;
    }
  });
  document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.dataset.passwordToggle);
    if (input) toggle.addEventListener('change', () => { input.type = toggle.checked ? 'text' : 'password'; });
  });
})();
