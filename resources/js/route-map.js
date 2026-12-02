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

function numberedIcon(position, suspect) {
    const color = suspect ? '#d97706' : '#2563eb';
    const html = `
        <div style="
            background: ${color};
            color: #fff;
            border: 2px solid #1e293b;
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        ">${position}</div>
    `;

    return L.divIcon({
        html,
        className: '',
        iconSize: [26, 26],
        iconAnchor: [13, 13],
    });
}

function mountRouteMap(config) {
    const container = document.getElementById(config.mapId || 'route-map');
    if (! container) {
        return;
    }

    const map = L.map(container, { scrollWheelZoom: true }).setView([-23.55, -46.63], 11);
    tileLayerWithFallback(map);

    const bounds = [];
    const geometry = config.geometry;
    const stops = config.stops || [];

    if (geometry?.coordinates?.length) {
        const latLngs = geometry.coordinates.map((c) => [c[1], c[0]]);
        L.polyline(latLngs, { color: '#2563eb', weight: 4, opacity: 0.85 }).addTo(map);
        latLngs.forEach((ll) => bounds.push(ll));
    }

    let plotted = 0;
    stops.forEach((stop) => {
        if (stop.lat == null || stop.lng == null) {
            return;
        }
        plotted += 1;
        const marker = L.marker([stop.lat, stop.lng], {
            icon: numberedIcon(stop.position, stop.suspect),
        }).addTo(map);
        marker.bindPopup(
            `<strong>${stop.position}. ${escapeHtml(stop.name)}</strong>` +
                (stop.neighborhood ? `<div class="text-xs">${escapeHtml(stop.neighborhood)}</div>` : ''),
        );
        bounds.push([stop.lat, stop.lng]);
    });

    const panel = document.getElementById('route-map-gps-note');
    if (panel && config.stopsWithoutGps > 0) {
        panel.textContent = `${config.stopsWithoutGps} parada(s) sem GPS — não aparecem no mapa; distância/tempo só entre paradas geocodificadas.`;
        panel.classList.remove('hidden');
    }

    if (bounds.length) {
        map.fitBounds(bounds, { padding: [30, 30] });
    } else if (plotted === 0) {
        map.setView([-23.55, -46.63], 10);
    }

    const notifySize = () => map.invalidateSize();
    requestAnimationFrame(notifySize);
    window.addEventListener('resize', notifySize);
}

document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('route-map-config');
    if (! el) {
        return;
    }

  let config;
  try {
    config = JSON.parse(el.textContent);
  } catch {
    return;
  }

  mountRouteMap(config);

  document.getElementById('select-all-customers')?.addEventListener('click', () => {
    document.querySelectorAll('.route-customer-check').forEach((node) => {
      node.checked = true;
    });
  });

  document.getElementById('clear-all-customers')?.addEventListener('click', () => {
    document.querySelectorAll('.route-customer-check').forEach((node) => {
      node.checked = false;
    });
  });

  document.getElementById('save-order')?.addEventListener('click', () => {
    const button = document.getElementById('save-order');
    const form = button?.closest('form');
    if (! form) {
      return;
    }
    [...form.querySelectorAll('input[name="ordered_ids[]"]')].forEach((node) => node.remove());
    document.querySelectorAll('#route-stops [data-stop-id]').forEach((li) => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'ordered_ids[]';
      input.value = li.dataset.stopId;
      form.appendChild(input);
    });
    form.submit();
  });
});