'use strict';
// No fetch handler: never cache private pages or APIs.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
