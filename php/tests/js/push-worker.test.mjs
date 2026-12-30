import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../resources/pwa/push-worker.js', import.meta.url), 'utf8');

function worker({ renew = '/api/push/subscribe', key = null, state = null, subscribe = null } = {}) {
  const handlers = {};
  const calls = { shown: [], opened: [], sent: [] };
  const self = {
    addEventListener: (name, handler) => (handlers[name] = handler),
    location: { origin: 'https://app.example.test' },
    registration: {
      showNotification: async (title, options) => calls.shown.push({ title, ...options }),
      pushManager: { subscribe },
    },
    clients: { openWindow: async (url) => calls.opened.push(url) },
  };
  vm.runInNewContext(`const PUSH = ${JSON.stringify({ title: 'App', icon: '/icon.png', renew, key })};\n${source}`, {
    self,
    URL,
    JSON,
    atob,
    Uint8Array,
    caches: { open: async () => ({ match: async () => state && { json: async () => state } }) },
    fetch: async (url, options) => calls.sent.push({ url, body: JSON.parse(options.body) }),
  });
  const fire = async (name, event) => {
    let work;
    handlers[name]({ waitUntil: (promise) => (work = promise), ...event });
    await work;
  };
  return { fire, calls };
}
const subscription = (endpoint) => ({ toJSON: () => ({ endpoint, keys: { p256dh: 'p', auth: 'a' } }) });

test('a message is shown with the app name when it has no title', async () => {
  const { fire, calls } = worker();
  await fire('push', { data: { json: () => ({ body: 'Text', tag: 't', url: '/page' }) } });
  assert.deepEqual({ ...calls.shown[0], data: { ...calls.shown[0].data } }, { title: 'App', body: 'Text', tag: 't', icon: '/icon.png', data: { url: '/page' } });
});

test('a click opens only pages of the app', async () => {
  const { fire, calls } = worker();
  const click = (url) => fire('notificationclick', { notification: { close() {}, data: { url } } });
  await click('/page?x=1');
  await click('https://evil.example.test/');
  assert.deepEqual(calls.opened, ['https://app.example.test/page?x=1']);
});

test('a renewed subscription is reported with the saved proof', async () => {
  const { fire, calls } = worker({ state: { token: 'secret' } });
  await fire('pushsubscriptionchange', { newSubscription: subscription('https://new') });
  assert.equal(calls.sent[0].url, '/api/push/subscribe');
  assert.deepEqual(calls.sent[0].body, { endpoint: 'https://new', keys: { p256dh: 'p', auth: 'a' }, state: { token: 'secret' } });
});

test('an ended subscription is created again with the same key', async () => {
  let options;
  const { fire, calls } = worker({ subscribe: async (value) => ((options = value), subscription('https://again')) });
  await fire('pushsubscriptionchange', { oldSubscription: { options: { applicationServerKey: 'key' } } });
  assert.equal(options.applicationServerKey, 'key');
  assert.equal(calls.sent[0].body.endpoint, 'https://again');
  assert.equal(calls.sent[0].body.state, null);
});

test('the key of the app is used when the browser does not name the old one', async () => {
  let options;
  const { fire, calls } = worker({ key: 'AQL_-w', subscribe: async (value) => ((options = value), subscription('https://again')) });
  await fire('pushsubscriptionchange', {});
  assert.deepEqual([...options.applicationServerKey], [1, 2, 255, 251]);
  assert.equal(calls.sent.length, 1);
});

test('nothing is sent without a key or an address for renewals', async () => {
  const first = worker();
  await first.fire('pushsubscriptionchange', {});
  const second = worker({ renew: null });
  await second.fire('pushsubscriptionchange', { newSubscription: subscription('https://new') });
  assert.deepEqual([...first.calls.sent, ...second.calls.sent], []);
});
