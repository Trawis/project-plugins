'use strict';
// The form works without this script; it only hides what isn't needed.
(() => {
  const form = document.querySelector('form');
  if (!form) return;
  const box = (name) => form.querySelector(`[type=checkbox][name="${name}"]`);
  const show = (part, on) => {
    part.hidden = !on;
    for (const field of part.querySelectorAll('input,select')) {
      field.disabled = !on;
      if ('required' in field.dataset) field.required = on;
    }
  };
  const update = () => {
    for (const part of form.querySelectorAll('[data-when]')) show(part, box(part.dataset.when).checked);
    const driver = form.querySelector('[data-driver]');
    const database = form.querySelector('[data-only]');
    if (driver && database) show(database, driver.value === database.dataset.only);
    const [pwa, push] = [box('pwa_enabled'), box('push_enabled')];
    if (pwa && push) {
      push.disabled = !pwa.checked;
      push.checked = push.checked && pwa.checked;
    }
  };
  form.addEventListener('change', update);
  form.addEventListener('submit', () => {
    const button = form.querySelector('[data-wait]');
    button.disabled = true;
    button.textContent = button.dataset.wait;
  });
  update();
})();
