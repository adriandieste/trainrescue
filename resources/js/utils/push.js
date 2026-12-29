import axios from 'axios';

// Avisos en el móvil (Web Push): suscripción de este dispositivo.

let syncedUser = null;

export function pushSupport() {
    if ('serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window) return 'ok';

    // En iPhone y iPad solo existen los avisos si la web está añadida a la pantalla de inicio.
    const isIos = /iPhone|iPad|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (isIos && navigator.standalone !== true) return 'ios-install';

    return window.isSecureContext ? 'unsupported' : 'insecure';
}

/** Suscripción actual de este dispositivo, sin registrar nada. */
export async function currentSubscription() {
    if (pushSupport() !== 'ok') return null;
    const registration = await navigator.serviceWorker.getRegistration('/');
    return (await registration?.pushManager.getSubscription()) ?? null;
}

export async function enablePush(publicKey) {
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') return { ok: false, permission };

    // En desarrollo (?dev) el service worker solo gestiona avisos, sin guardar nada en caché.
    await navigator.serviceWorker.register(import.meta.env.PROD ? '/sw.js' : '/sw.js?dev');
    const registration = await navigator.serviceWorker.ready;

    const key = urlBase64ToBytes(publicKey);
    let subscription = await registration.pushManager.getSubscription();

    // Una suscripción creada con otras claves del servidor ya no sirve.
    if (subscription && !sameKey(subscription.options?.applicationServerKey, key)) {
        await subscription.unsubscribe();
        subscription = null;
    }

    subscription ??= await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });

    try {
        await save(subscription);
    } catch (error) {
        await subscription.unsubscribe();
        throw error;
    }

    return { ok: true, permission };
}

export async function disablePush() {
    const subscription = await currentSubscription();
    if (!subscription) return;

    const { endpoint } = subscription;
    await subscription.unsubscribe();
    await axios.delete(route('push.destroy'), { data: { endpoint } });
}

/**
 * Vincula el dispositivo a la cuenta con la sesión abierta, una vez por carga de la
 * página: al cerrar sesión se desvincula y al volver a entrar hay que recuperarlo.
 */
export async function syncPush(userId) {
    try {
        if (syncedUser === userId) return;
        const subscription = await currentSubscription();
        if (!subscription || Notification.permission !== 'granted') return;
        await save(subscription);
        syncedUser = userId;
    } catch (error) {
        console.error('No se pudieron sincronizar los avisos:', error);
    }
}

export function forgetPushSync() {
    syncedUser = null;
}

function save(subscription) {
    const { endpoint, keys } = subscription.toJSON();
    const encodings = PushManager.supportedContentEncodings ?? ['aes128gcm'];
    return axios.post(route('push.store'), {
        endpoint,
        keys,
        content_encoding: encodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm',
    });
}

function urlBase64ToBytes(value) {
    const base64 = (value + '='.repeat((4 - (value.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
}

function sameKey(buffer, bytes) {
    if (!buffer) return false;
    const current = new Uint8Array(buffer);
    return current.length === bytes.length && current.every((byte, index) => byte === bytes[index]);
}
