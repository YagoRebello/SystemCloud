import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const tileErrors = new Set();

const DEFAULT_MARKER = '#2563eb';

function tileLayerWithFallback(map) {
    const layers = [
        {
            url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            options: { maxZoom: 19, attribution: '&copy; OpenStreetMap' },
        },
        {
            url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
            options: {
                maxZoom: 20,
                attribution: '&copy; OpenStreetMap &copy; CARTO',
                subdomains: 'abcd',
            },
        },
    ];

    let index = 0;

    const attach = () => {
        if (index >= layers.length) {
            return;
        }

        const spec = layers[index];
        const layer = L.tileLayer(spec.url, spec.options);
        layer.on('tileerror', () => {
            if (tileErrors.has(index)) {
                return;
            }
            tileErrors.add(index);
            map.removeLayer(layer);
            index += 1;
            attach();
        });
        layer.addTo(map);
    };

    attach();
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');
}

function markerForCustomer(customer) {
    const color = customer.marker_color || DEFAULT_MARKER;

    return L.circleMarker([customer.latitude, customer.longitude], {
        radius: 7,
        fillColor: color,
        color: '#1e293b',
        weight: 1,
        opacity: 0.9,
        fillOpacity: 0.85,
    });
}

function popupHtml(customer) {
    const nav = [];
    if (customer.url) {
        nav.push(`<a href="${escapeHtml(customer.url)}">Ver cliente</a>`);
    }
    if (customer.waze) {
        nav.push(`<a href="${escapeHtml(customer.waze)}" target="_blank" rel="noopener">Waze</a>`);
    }
    if (customer.google) {
        nav.push(`<a href="${escapeHtml(customer.google)}" target="_blank" rel="noopener">Google Maps</a>`);
    }

    return `
        <div class="text-sm">
            <strong>${escapeHtml(customer.name)}</strong>
            ${customer.code ? `<div class="text-xs text-slate-500">Cód. ${escapeHtml(customer.code)}</div>` : ''}
            <div class="mt-1 text-slate-600">${escapeHtml(customer.address ?? '')}</div>
            ${customer.neighborhood || customer.city ? `<div class="text-xs text-slate-500">${escapeHtml([customer.neighborhood, customer.city].filter(Boolean).join(' · '))}</div>` : ''}
            ${customer.visit_status_label ? `<div class="mt-1 text-xs font-medium">Visita: ${escapeHtml(customer.visit_status_label)}</div>` : ''}
            ${nav.length ? `<div class="mt-2 flex flex-wrap gap-2 text-xs">${nav.join(' · ')}</div>` : ''}
        </div>
    `;
}

export function mountCustomerMap({ mapId, statusId, endpoint, locatedTotal, filtersActive }) {
    const container = document.getElementById(mapId);
    const statusEl = document.getElementById(statusId);

    if (! container || ! statusEl) {
        return;
    }

    const map = L.map(container, { scrollWheelZoom: true }).setView([-23.55, -46.63], 10);
    tileLayerWithFallback(map);

    const layerGroup = L.layerGroup().addTo(map);

    const notifySize = () => {
        map.invalidateSize();
    };

    requestAnimationFrame(notifySize);
    window.addEventListener('resize', notifySize);

    fetch(endpoint, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then((response) => response.json())
        .then((data) => {
            const customers = data.customers ?? [];
            layerGroup.clearLayers();
            const bounds = [];

            customers.forEach((customer) => {
                const marker = markerForCustomer(customer).bindPopup(popupHtml(customer), { maxWidth: 280 });
                layerGroup.addLayer(marker);
                bounds.push([customer.latitude, customer.longitude]);
            });

            if (filtersActive) {
                statusEl.textContent = customers.length
                    ? `${customers.length} cliente(s) no mapa com os filtros atuais (total com coordenadas: ${locatedTotal}).`
                    : `Nenhum cliente com os filtros atuais. Há ${locatedTotal} com coordenadas no total — use "Limpar filtros".`;
            } else {
                statusEl.textContent = customers.length
                    ? `${customers.length} cliente(s) no mapa — cores por status da visita (veja a legenda).`
                    : 'Nenhum cliente com coordenadas ainda. Importe a planilha e use a geocodificação em lote.';
            }

            if (bounds.length === 1) {
                map.setView(bounds[0], 14);
            } else if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [40, 40] });
            }

            notifySize();
        })
        .catch(() => {
            statusEl.textContent = 'Não foi possível carregar os marcadores.';
        });
}

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('customer-map');
    const form = document.getElementById('map-filters');

    if (! container || ! form) {
        return;
    }

    let config = {};
    try {
        config = JSON.parse(container.dataset.mapConfig ?? '{}');
    } catch {
        config = {};
    }

    const filters = new URLSearchParams(new FormData(form));
    const endpoint = `${config.endpoint}?${filters.toString()}`;

    mountCustomerMap({
        mapId: 'customer-map',
        statusId: 'map-status',
        endpoint,
        locatedTotal: config.locatedTotal ?? 0,
        filtersActive: Boolean(config.filtersActive),
    });
});