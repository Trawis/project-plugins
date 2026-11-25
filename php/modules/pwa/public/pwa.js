export async function registerPwa() {
    if (!window.isSecureContext || !('serviceWorker' in navigator)) return null;
    return navigator.serviceWorker.register('/sw.js', {scope:'/'});
}
