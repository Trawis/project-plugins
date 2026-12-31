'use strict';
// Browsers don't send the part after # to the server, so the token of a link has to be put into the form here.
(() => {
  const form = document.querySelector('form[data-account-link]');
  const field = form?.querySelector('[data-account-link-field]');
  function read() {
    const token = location.hash.match(/^#token=([a-f0-9]{64})$/)?.[1];
    if (!token || !field) return;
    form.elements.token.value = token;
    field.hidden = true;
    history.replaceState(null, '', location.pathname);
  }
  read();
  // A link pasted into the address bar of the open page only changes the part after #.
  window.addEventListener('hashchange', read);
})();
