// PUSH = { title, icon, renew, key } is written in front of this file by the server.
self.addEventListener('push', (event) => {
  const data = event.data?.json() ?? {};
  event.waitUntil(
    self.registration.showNotification(data.title || PUSH.title, {
      body: data.body || '',
      tag: data.tag,
      icon: PUSH.icon,
      data: { url: data.url || '/' },
    }),
  );
});
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = new URL(event.notification.data?.url || '/', self.location.origin);
  if (url.origin === self.location.origin) event.waitUntil(self.clients.openWindow(url.href));
});
// Browsers renew a subscription on their own. Without this the app would keep sending to the old address.
self.addEventListener('pushsubscriptionchange', (event) => {
  if (PUSH.renew) event.waitUntil(renew(event));
});
function bytes(key) {
  if (!key) return null;
  const text = atob(key.replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from(text, (character) => character.charCodeAt(0));
}
async function renew(event) {
  // Not every browser says which key the old subscription used; the app has only one.
  const key = event.oldSubscription?.options?.applicationServerKey ?? bytes(PUSH.key);
  const subscription =
    event.newSubscription ??
    (key &&
      (await self.registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: key,
      })));
  if (!subscription) return;
  // An app without accounts saves here what proves that the subscription is this browser's.
  const saved = await (await caches.open('base-push')).match('/base-push-state');
  await fetch(PUSH.renew, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...subscription.toJSON(), state: saved ? await saved.json() : null }),
  });
}
