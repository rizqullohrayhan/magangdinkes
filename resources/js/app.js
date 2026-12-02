import $ from 'jquery';
import DataTable from 'datatables.net-bs5';
import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'datatables.net-responsive-bs5';
import 'datatables.net-buttons-bs5';
import 'datatables.net-buttons/js/buttons.html5.mjs';
import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css';
import 'datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css';
import 'leaflet/dist/leaflet.css';
import dataTableId from './datatables.id.json';
import '../css/datatables.css';

window.$ = window.jQuery = $;
window.DataTable = DataTable;
L.Icon.Default.mergeOptions({ iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow });

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

const initializeDataTable = (table) => {
    const mode = table.dataset.mode ?? 'client';
    const columns = JSON.parse(table.dataset.columns ?? '[]');
    const config = {
        columns,
        responsive: true,
        pageLength: 10,
        lengthMenu: [10, 25, 50],
        stateSave: false,
        autoWidth: false,
        scrollX: true,
        language: dataTableId,
        processing: mode === 'server',
        serverSide: mode === 'server',
        searching: true,
        order: [],
        ...(table.dataset.ajax ? {
            ajax: {
                url: table.dataset.ajax,
                type: 'GET',
                data: (request) => {
                    if (table.dataset.statusFilter) {
                        request.status = document.querySelector(table.dataset.statusFilter)?.value ?? '';
                    }
                    if (table.dataset.filterInputs) {
                        JSON.parse(table.dataset.filterInputs).forEach((selector) => {
                            const input = document.querySelector(selector);
                            if (input?.name) request[input.name] = input.value;
                        });
                    }
                },
            },
        } : {}),
    };

    if (table.dataset.export === 'true') {
        config.layout = {
            topStart: {
                buttons: [{ extend: 'csvHtml5', text: 'Ekspor CSV', className: 'btn btn-sm btn-outline-primary' }],
            },
        };
    }

    const dataTable = new DataTable(table, config);

    if (table.dataset.searchInput) {
        const input = document.querySelector(table.dataset.searchInput);
        input?.addEventListener('input', () => dataTable.search(input.value).draw());
    }

    if (table.dataset.statusFilter) {
        document.querySelector(table.dataset.statusFilter)?.addEventListener('change', () => dataTable.ajax.reload());
    }

    if (table.dataset.filterInputs) {
        JSON.parse(table.dataset.filterInputs).forEach((selector) => {
            document.querySelector(selector)?.addEventListener('change', () => dataTable.ajax.reload());
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-datatable]').forEach(initializeDataTable);
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-task-collapse-action]');
    if (!button || !window.bootstrap?.Collapse) return;

    const shouldOpen = button.dataset.taskCollapseAction === 'open';
    document.querySelectorAll('[data-task-card-collapse]').forEach((panel) => {
        const collapse = window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false });
        if (shouldOpen) collapse.show();
        else collapse.hide();
    });
});

const indonesiaBounds = { latitude: [-11, 6], longitude: [95, 141] };
document.querySelectorAll('[data-location-map]').forEach((element) => {
    const latitude = document.getElementById(element.dataset.latitudeInput);
    const longitude = document.getElementById(element.dataset.longitudeInput);
    const radius = document.getElementById(element.dataset.radiusInput);
    if (!latitude || !longitude || !radius) return;

    const fallback = [Number(element.dataset.defaultLatitude), Number(element.dataset.defaultLongitude)];
    const isValid = (lat, lng) => Number.isFinite(lat) && Number.isFinite(lng)
        && lat >= indonesiaBounds.latitude[0] && lat <= indonesiaBounds.latitude[1]
        && lng >= indonesiaBounds.longitude[0] && lng <= indonesiaBounds.longitude[1];
    const initialLat = Number(latitude.value), initialLng = Number(longitude.value);
    const initial = isValid(initialLat, initialLng) ? [initialLat, initialLng] : fallback;
    const map = L.map(element, { scrollWheelZoom: false }).setView(initial, 15);
    L.tileLayer(element.dataset.tileUrl, { attribution: element.dataset.attribution, maxZoom: 19 }).addTo(map);

    const marker = L.marker(initial, { draggable: true }).addTo(map);
    const mapColor = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#0e8a7d';
    const circle = L.circle(initial, { radius: Number(radius.value) || 100, color: mapColor }).addTo(map);
    const updateMap = (fit = true) => {
        const lat = Number(latitude.value), lng = Number(longitude.value);
        if (!isValid(lat, lng)) return;
        const point = L.latLng(lat, lng);
        marker.setLatLng(point);
        circle.setLatLng(point).setRadius(Number(radius.value) || 100);
        if (fit) map.fitBounds(circle.getBounds(), { maxZoom: 17, padding: [16, 16] });
        else map.panTo(point);
    };
    const setCoordinates = (lat, lng) => {
        if (!isValid(lat, lng)) return;
        latitude.value = lat.toFixed(6);
        longitude.value = lng.toFixed(6);
        updateMap();
    };

    marker.on('dragend', () => {
        const point = marker.getLatLng();
        setCoordinates(point.lat, point.lng);
    });
    map.on('click', (event) => setCoordinates(event.latlng.lat, event.latlng.lng));
    latitude.addEventListener('input', () => updateMap(false));
    longitude.addEventListener('input', () => updateMap(false));
    radius.addEventListener('input', () => updateMap(true));
    element.closest('details')?.addEventListener('toggle', () => {
        if (element.closest('details')?.open) window.setTimeout(() => map.invalidateSize(), 100);
    });
    element.closest('form')?.querySelector('[data-use-location]')?.addEventListener('click', () => {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(({ coords }) => setCoordinates(coords.latitude, coords.longitude));
    });
    const form = element.closest('form');
    const addressSearch = form?.querySelector('[data-address-search]');
    const addressResults = form?.querySelector('[data-address-results]');
    const addressStatus = form?.querySelector('[data-address-search-status]');
    form?.querySelector('[data-address-search-button]')?.addEventListener('click', async (event) => {
        if (!addressSearch?.value.trim() || !addressResults || !addressStatus) return;
        const button = event.currentTarget;
        button.disabled = true;
        addressStatus.textContent = 'Mencari alamat…';
        addressResults.replaceChildren();
        try {
            const url = new URL(element.dataset.geocodeUrl, window.location.origin);
            url.searchParams.set('q', addressSearch.value.trim());
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Pencarian alamat tidak tersedia.');
            const { results } = await response.json();
            if (!results.length) {
                addressStatus.textContent = 'Alamat tidak ditemukan. Koordinat tetap dapat diisi manual.';
                return;
            }
            addressStatus.textContent = `${results.length} alamat ditemukan.`;
            results.forEach((result) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'list-group-item list-group-item-action';
                option.textContent = result.label;
                option.addEventListener('click', () => {
                    setCoordinates(Number(result.latitude), Number(result.longitude));
                    addressStatus.textContent = 'Lokasi dipilih dari hasil pencarian.';
                    addressResults.replaceChildren();
                });
                addressResults.append(option);
            });
        } catch {
            addressStatus.textContent = 'Pencarian gagal. Koordinat tetap dapat diisi manual.';
        } finally {
            button.disabled = false;
        }
    });
    updateMap(true);
});
