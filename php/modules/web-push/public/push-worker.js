'use strict';
self.addEventListener('push',event=>{
    let payload;try{payload=event.data?.json();}catch{return;}
    if(typeof payload?.title!=='string'||typeof payload?.body!=='string')return;
    event.waitUntil(self.registration.showNotification(payload.title,{body:payload.body}));
});
self.addEventListener('notificationclick',event=>{event.notification.close();event.waitUntil(self.clients.openWindow('/'));});
