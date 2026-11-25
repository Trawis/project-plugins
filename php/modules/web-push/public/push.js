// Call from an explicit user action, then persist through the host's protected API.
export async function subscribe(publicKey) {
    if(!window.isSecureContext||!('serviceWorker' in navigator)||!('PushManager' in window)||!('Notification' in window))throw Error('Push unavailable');
    if(await Notification.requestPermission()!=='granted')return null;
    const registration=await navigator.serviceWorker.ready;
    const encoded=publicKey.replace(/-/g,'+').replace(/_/g,'/');
    const key=Uint8Array.from(atob(encoded.padEnd(Math.ceil(encoded.length/4)*4,'=')),c=>c.charCodeAt(0));
    const existing=await registration.pushManager.getSubscription();
    return (existing||await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key})).toJSON();
}
