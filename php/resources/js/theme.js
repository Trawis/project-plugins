// Light, dark or like the device. Runs before the page is drawn; the server puts THEME above this line.
(() => {
  const NAMES = ['auto', 'light', 'dark'];
  const device = window.matchMedia('(prefers-color-scheme: dark)');
  const known = (value) => (NAMES.includes(value) ? value : 'auto');
  let chosen = 'auto';
  try {
    chosen = known(localStorage.getItem(THEME.key));
  } catch {
    // Without storage the page follows the device.
  }

  function apply() {
    const shown = chosen === 'auto' ? (device.matches ? 'dark' : 'light') : chosen;
    document.documentElement.dataset.theme = shown;
    const bar = document.querySelector('meta[name="theme-color"]');
    if (bar) bar.content = THEME.bar[shown];
    for (const control of document.querySelectorAll('[data-theme-toggle]')) {
      (control.querySelector('[data-theme-label]') ?? control).textContent = THEME.texts[chosen];
      control.setAttribute('aria-label', THEME.texts.label.replace(':name', THEME.texts[chosen]));
      control.hidden = false;
    }
    for (const control of document.querySelectorAll('[data-theme-select]')) control.value = chosen;
  }

  function choose(value) {
    chosen = known(value);
    try {
      localStorage.setItem(THEME.key, chosen);
    } catch {
      // The choice then lasts only for this page.
    }
    apply();
  }

  // For controls that the page adds later: BaseTheme.apply() fills them in.
  window.BaseTheme = Object.freeze({ get: () => chosen, set: choose, apply });
  apply();
  document.addEventListener('DOMContentLoaded', apply);
  document.addEventListener('click', (event) => {
    if (event.target.closest?.('[data-theme-toggle]')) choose(NAMES[(NAMES.indexOf(chosen) + 1) % NAMES.length]);
  });
  document.addEventListener('change', (event) => {
    if (event.target.matches?.('[data-theme-select]')) choose(event.target.value);
  });
  device.addEventListener('change', apply);
  window.addEventListener('storage', (event) => {
    if (event.key !== THEME.key && event.key !== null) return;
    chosen = known(event.newValue);
    apply();
  });
})();
