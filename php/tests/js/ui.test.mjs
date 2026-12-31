import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { ApiError, Html, fill, html, requests, show, trusted } from '../../resources/js/ui.js';

const text = (key) => key;
const realFetch = globalThis.fetch;
afterEach(() => (globalThis.fetch = realFetch));
const answer = (status, body) => {
  const calls = [];
  globalThis.fetch = async (path, options) => {
    calls.push({ path, options });
    return new Response(typeof body === 'string' ? body : JSON.stringify(body), { status });
  };
  return calls;
};

test('values are shown as text and only own HTML stays HTML', () => {
  const name = `<img src=x onerror="a('b')">&`;
  assert.equal(String(html`<b title="${name}">${name}</b>`), '<b title="&lt;img src=x onerror=&quot;a(&#39;b&#39;)&quot;&gt;&amp;">&lt;img src=x onerror=&quot;a(&#39;b&#39;)&quot;&gt;&amp;</b>');
  assert.equal(String(html`<ul>${['<a>', 'b'].map((item) => html`<li>${item}</li>`)}</ul>`), '<ul><li>&lt;a&gt;</li><li>b</li></ul>');
  assert.equal(String(html`${false}${null}${undefined}${0}${''}`), '0');
  assert.equal(String(html`${trusted('<i></i>')}`), '<i></i>');
  assert.equal(String(html`${{ toString: () => '<b>' }}`), '&lt;b&gt;', 'an object that only looks like HTML stays text');
});

test('a sentence takes HTML only for its named places', () => {
  assert.equal(String(fill('<Set> for :name, :other', { name: html`<b>${'<i>'}</b>` })), '&lt;Set&gt; for <b>&lt;i&gt;</b>, :other');
  assert.equal(String(fill(':name', { name: '<i>' })), '&lt;i&gt;');
});

test('a plain text never becomes HTML in the page', () => {
  const element = {};
  show(element, '<b>');
  assert.deepEqual(element, { textContent: '<b>' });
  const other = {};
  show(other, html`<b></b>`);
  assert.deepEqual(other, { innerHTML: '<b></b>' });
  show(other, [html`<i></i>`, '<b>']);
  assert.deepEqual(other, { innerHTML: '<i></i>&lt;b&gt;' });
  assert.ok(html`x` instanceof Html);
});

test('a request sends JSON or a form and gives back the answer', async () => {
  const calls = answer(200, { ok: 1 });
  const api = requests({ text, headers: () => ({ 'X-Tab': 'a' }) });
  assert.deepEqual(await api('/api/read'), { ok: 1 });
  await api('/api/save', { body: { day: 1 } });
  await api('/api/file', { body: new FormData() });
  assert.equal(calls[0].options.method, 'GET');
  assert.equal(calls[0].options.headers['X-Tab'], 'a');
  assert.equal(calls[1].options.method, 'POST');
  assert.equal(calls[1].options.body, '{"day":1}');
  assert.equal(calls[1].options.headers['Content-Type'], 'application/json');
  assert.ok(calls[2].options.body instanceof FormData);
  assert.equal(calls[2].options.headers['Content-Type'], undefined, 'the browser writes the boundary of a form itself');
});

test('a file comes back as it is, and its failure as an error', async () => {
  const api = requests({ text });
  answer(200, 'PDF');
  assert.equal(await (await api('/api/file', { file: true })).text(), 'PDF');
  answer(403, { code: 'not_allowed', message: 'No.' });
  await assert.rejects(api('/api/file', { file: true }), { code: 'not_allowed', message: 'No.' });
});

test('every failure has a text for people and a code for the program', async () => {
  const api = requests({ text });
  const failure = async () => {
    const error = await api('/api/x').then(() => null, (reason) => reason);
    assert.ok(error instanceof ApiError);
    return { status: error.status, code: error.code, message: error.message, errors: error.errors, details: error.details };
  };
  answer(409, { code: 'conflict', message: 'Changed.', reason: 'late' });
  assert.deepEqual(await failure(), { status: 409, code: 'conflict', message: 'Changed.', errors: {}, details: { reason: 'late' } });
  answer(422, { code: 'invalid', message: 'Wrong.', errors: { day: ['Wrong.'] } });
  assert.deepEqual((await failure()).errors, { day: ['Wrong.'] });
  answer(502, '<html>Bad gateway</html>');
  assert.deepEqual(await failure(), { status: 502, code: 'request_failed', message: 'base::ui.failed', errors: {}, details: {} });
  answer(200, '<html>Not JSON</html>');
  assert.equal((await failure()).code, 'request_failed');
  globalThis.fetch = async () => {
    throw new TypeError('Failed to fetch');
  };
  assert.deepEqual(await failure(), { status: 0, code: 'offline', message: 'base::ui.offline', errors: {}, details: {} });
  globalThis.fetch = async () => {
    throw new DOMException('Stopped', 'AbortError');
  };
  await assert.rejects(api('/api/x'), { name: 'AbortError' });
});
