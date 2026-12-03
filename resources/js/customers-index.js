import { mountUserGeoSession, readUserGeoFromSession, requestUserGeo } from './user-geo-session';

function applyGeoToForm(lat, lng) {
    const form = document.getElementById('customers-filter-form');
    if (!form) {
        return;
    }
    const latInput = form.querySelector('[name="lat"]');
    const lngInput = form.querySelector('[name="lng"]');
    if (latInput) {
        latInput.value = lat.toFixed(7);
    }
    if (lngInput) {
        lngInput.value = lng.toFixed(7);
    }
    const url = new URL(window.location.href);
    const hasDistanceSort = url.searchParams.get('sort') === 'distance';
    if (hasDistanceSort || url.searchParams.has('radius')) {
        form.submit();
    }
}

document.addEventListener('DOMContentLoaded', () => {
  const geo = readUserGeoFromSession();
  if (geo) {
    applyGeoToForm(geo.latitude, geo.longitude);
  } else {
    mountUserGeoSession({
      autoRequest: document.body.dataset.customersGeoAuto === '1',
      onLocated: (coords) => applyGeoToForm(coords.latitude, coords.longitude),
    });
  }

  document.getElementById('customers-geo-refresh')?.addEventListener('click', (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    requestUserGeo({
      onSuccess: (coords) => {
        applyGeoToForm(coords.latitude, coords.longitude);
        const form = document.getElementById('customers-filter-form');
        form?.submit();
      },
      onError: (message) => alert(message),
    });
    button.disabled = false;
  });
});