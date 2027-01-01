const COOKIE = 'mp_near';
const MONTH = 60 * 60 * 24 * 30;
const RADIUS_KM = 30;

function remembered() {
    return document.cookie.split('; ').some((entry) => entry.startsWith(`${COOKIE}=`));
}

function remember(value) {
    document.cookie = `${COOKIE}=${value}; path=/; max-age=${MONTH}; samesite=lax`;
}

function distanceKm(a, b) {
    const rad = (degrees) => (degrees * Math.PI) / 180;
    const h = Math.sin(rad(b.lat - a.lat) / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(rad(b.lng - a.lng) / 2) ** 2;

    return 2 * 6371 * Math.asin(Math.sqrt(h));
}

function locate(centres, onNear) {
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            const point = { lat: coords.latitude, lng: coords.longitude };

            if (centres.some((centre) => distanceKm(point, centre) <= RADIUS_KM)) {
                remember(`${point.lat.toFixed(2)},${point.lng.toFixed(2)}`);
                onNear();
            } else {
                remember('none');
            }
        },
        () => remember('none'),
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 5 * 60 * 1000 },
    );
}

export async function initAutoLocate() {
    const node = document.querySelector('[data-auto-locate]');

    if (!node || remembered() || !('geolocation' in navigator)) {
        return;
    }

    const centres = JSON.parse(node.dataset.autoLocate);
    const permission = await navigator.permissions?.query({ name: 'geolocation' }).catch(() => null);

    if (permission?.state === 'granted') {
        locate(centres, () => window.location.reload());

        return;
    }

    const ask = (event) => {
        if (event.target.closest('a')) {
            return;
        }

        document.removeEventListener('click', ask);
        locate(centres, () => {});
    };

    document.addEventListener('click', ask);
}
