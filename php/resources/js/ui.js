// Shared parts of the page. Texts come from the app's translator, see locale.js.
const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

export const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (sign) => ESCAPES[sign]);

/** HTML that was built with html`…`. Only this is put into the page as HTML. */
export class Html {
  #text;
  constructor(text) {
    this.#text = text;
  }
  toString() {
    return this.#text;
  }
}

const part = (value) => {
  if (value instanceof Html) return String(value);
  if (Array.isArray(value)) return value.map(part).join('');
  return value === false || value === null || value === undefined ? '' : escape(value);
};

/** html`<b>${name}</b>`: every value is shown as text, except HTML from another html`…`. Lists are joined; false, null and undefined show nothing. */
export const html = (strings, ...values) => new Html(strings.reduce((text, string, index) => text + part(values[index - 1]) + string));

/** For HTML that is safe for certain, like an icon in the code. Never for anything that came from people or a server. */
export const trusted = (text) => new Html(String(text));

/** A sentence with HTML inside: fill(text('ui.set_for', {}), { name: html`<b>${name}</b>` }) puts it in place of ":name". */
export const fill = (sentence, values) => new Html(escape(sentence).replace(/:([a-z_]+)/g, (match, name) => (name in values ? part(values[name]) : match)));

export function show(element, content) {
  if (content instanceof Html || Array.isArray(content)) element.innerHTML = part(content);
  else element.textContent = content ?? '';
}

/**
 * Pages inside one <dialog>. A page opened from another one can go back to it, with everything typed there.
 * Elements with data-dialog-close go back or close; so does Escape, unless "escape" is false because a slip would lose a draft.
 */
export function dialogs(dialog, body, { opened = () => {}, leaving = () => {}, escape: withEscape = true } = {}) {
  let pages = [];
  const arrive = () => opened({ depth: pages.length, body });
  function open(content, { replace = false } = {}) {
    if (dialog.open) leaving(body);
    if (dialog.open && !replace)
      pages.push({ nodes: [...body.childNodes], scroll: dialog.scrollTop, focus: document.activeElement });
    if (!dialog.open) pages = [];
    show(body, content);
    if (!dialog.open) dialog.showModal();
    dialog.scrollTop = 0;
    arrive();
  }
  function back() {
    leaving(body);
    const page = pages.pop();
    if (!page) return dialog.close();
    body.replaceChildren(...page.nodes);
    dialog.scrollTop = page.scroll;
    arrive();
    if (body.contains(page.focus)) page.focus.focus({ preventScroll: true });
  }
  function close() {
    if (!dialog.open) return;
    leaving(body);
    pages = [];
    dialog.close();
  }
  // Before the page's own handlers, which may stop the event.
  dialog.addEventListener('click', (event) => event.target.closest?.('[data-dialog-close]') && back(), true);
  dialog.addEventListener('cancel', (event) => {
    event.preventDefault();
    if (withEscape) back();
  });
  // Some browsers close at the second Escape without asking.
  dialog.addEventListener('keydown', (event) => event.key === 'Escape' && !withEscape && event.preventDefault());
  return { open, back, close };
}

let timer = 0;
/** A short message over everything, also over a dialog; screen readers read it out. */
export function toast(text, { seconds = 5 } = {}) {
  let box = document.querySelector('.base-toast');
  if (!box) {
    box = document.createElement('div');
    box.className = 'base-toast';
    box.setAttribute('role', 'status');
    box.setAttribute('popover', 'manual');
    document.body.append(box);
  }
  clearTimeout(timer);
  const layered = typeof box.showPopover === 'function';
  if (layered) {
    if (box.matches(':popover-open')) box.hidePopover();
    box.showPopover();
  } else {
    // Older browsers show nothing above an open dialog, only inside it.
    (document.querySelector('dialog[open]') ?? document.body).append(box);
    box.hidden = false;
  }
  // Screen readers read a text that changes, not one that is there from the start.
  box.textContent = '';
  timer = setTimeout(() => {
    box.textContent = text;
    timer = setTimeout(() => (layered ? box.hidePopover() : (box.hidden = true)), seconds * 1000);
  }, 50);
}

/** A failed request. "message" is a text for people, "code" is for the program, "errors" lists wrong fields. */
export class ApiError extends Error {
  constructor(status, { message, code, errors, ...more }) {
    super(message);
    this.name = 'ApiError';
    Object.assign(this, { status, code, errors: errors ?? {}, details: more });
  }
}

/**
 * const api = requests({ text, headers: () => ({ 'X-CSRF-TOKEN': token }) });
 * await api('/api/notes', { body: { day } })   sends JSON with POST and gives back the answer
 * await api('/api/export', { file: true })     gives back a file, see save()
 * A FormData body is sent as it is. Every failure is an ApiError.
 */
export function requests({ text, headers = () => ({}) }) {
  return async (path, { body, method = body === undefined ? 'GET' : 'POST', headers: more = {}, file = false, ...options } = {}) => {
    const form = body === undefined || body instanceof FormData;
    let response;
    try {
      response = await fetch(path, {
        credentials: 'same-origin',
        cache: 'no-store',
        ...options,
        method,
        headers: { Accept: 'application/json', ...(form ? {} : { 'Content-Type': 'application/json' }), ...headers(), ...more },
        body: form ? body : JSON.stringify(body),
      });
    } catch (error) {
      if (error.name === 'AbortError') throw error;
      throw new ApiError(0, { code: 'offline', message: text('base::ui.offline') });
    }
    if (file && response.ok) return response.blob();
    const answer = await response.json().catch(() => null);
    if (response.ok && answer !== null) return answer;
    throw new ApiError(response.status, { code: 'request_failed', ...answer, message: answer?.message || text('base::ui.failed') });
  };
}

/** Lets the visitor keep a file. */
export function save(blob, name) {
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = name;
  document.body.append(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}
