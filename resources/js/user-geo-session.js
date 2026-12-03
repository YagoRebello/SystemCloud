const STORAGE_LAT = 'sc_user_lat';
const STORAGE_LNG = 'sc_user_lng';
const STORAGE_AT = 'sc_user_geo_at';

export function readUserGeoFromSession() {
    const lat = sessionStorage.getItem(STORAGE_LAT);
    const lng = sessionStorage.getItem(STORAGE_LNG);

    if (lat === null || lng === null) {
        return null;
    }

    const latitude = parseFloat(lat);
    const longitude = parseFloat(lng);

    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        return null;
    }

    return { latitude, longitude, at: sessionStorage.getItem(STORAGE_AT) };
}

export function storeUserGeo(latitude, longitude) {
    sessionStorage.setItem(STORAGE_LAT, String(latitude));
    sessionStorage.setItem(STORAGE_LNG, String(longitude));
    sessionStorage.setItem(STORAGE_AT, new Date().toISOString());
}

export function mountUserGeoSession({ autoRequest = false, onLocated = null } = {}) {
    if (readUserGeoFromSession() && typeof onLocated === 'function') {
        onLocated(readUserGeoFromSession());
    }

    if (!autoRequest || readUserGeoFromSession()) {
        return;
    }

    if (!navigator.geolocation) {
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            storeUserGeo(position.coords.latitude, position.coords.longitude);
            if (typeof onLocated === 'function') {
                onLocated(readUserGeoFromSession());
            }
        },
        () => {
            /* permissão negada — silencioso */
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 300_000 },
    );
}

export function requestUserGeo({ onSuccess, onError } = {}) {
    if (!navigator.geolocation) {
        onError?.('Geolocalização não disponível neste navegador.');

        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            storeUserGeo(position.coords.latitude, position.coords.longitude);
            onSuccess?.(readUserGeoFromSession());
        },
        () => onError?.('Não foi possível obter sua localização.'),
        { enableHighAccuracy: true, timeout: 15000 },
    );
}