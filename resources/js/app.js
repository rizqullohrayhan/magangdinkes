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

const escapeRegex = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

const initializeDataTable = (table) => {
    const mode = table.dataset.mode ?? 'client';
    const columns = JSON.parse(table.dataset.dtColumns ?? '[]');
    const headerRow = table.tHead?.rows[0];
    const selectionColumn = headerRow
        ? Array.from(headerRow.cells).findIndex((cell) => cell.hasAttribute('data-selection-column'))
        : -1;
    const selectable = selectionColumn !== -1;
    const wrapper = table.closest('[data-datatable-wrapper]') || table.closest('.table-responsive')?.parentElement;
    if (selectable) {
        columns.splice(selectionColumn, 0, {
            data: 'select_checkbox', name: 'select_checkbox', title: null, orderable: false, searchable: false,
            responsivePriority: 1, className: 'all text-center dt-selection-cell', width: '40px',
        });
    }
    if (headerRow && columns.length !== headerRow.cells.length) {
        console.error(`DataTable "${table.id}" has ${columns.length} column definitions for ${headerRow.cells.length} header cells.`);
        return;
    }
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
        ...(table.dataset.dtAjax ? {
            ajax: {
                url: table.dataset.dtAjax,
                type: 'GET',
                data: (request) => {
                    if (table.dataset.statusFilter) {
                        request.status = document.querySelector(table.dataset.statusFilter)?.value ?? '';
                    }
                    if (table.dataset.selectionSearchInput) {
                        request.search = request.search || {};
                        request.search.value = document.querySelector(table.dataset.selectionSearchInput)?.value ?? request.search.value ?? '';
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
    table._dataTable = dataTable;
    if (selectable) {
        if (wrapper) wrapper._bulkTable = table;
        table._bulkWrapper = wrapper;
        table._bulkState = { ids: new Set(), selectAll: false, total: 0, currentIds: [] };
        const sync = () => {
            const state = table._bulkState;
            table.querySelectorAll('[data-row-select]').forEach((checkbox) => {
                checkbox.checked = state.selectAll || state.ids.has(String(checkbox.value));
            });
            const eligible = [...table.querySelectorAll('[data-row-select]:not(:disabled)')];
            state.currentIds = eligible.map((checkbox) => String(checkbox.value));
            const selectedHere = eligible.filter((checkbox) => checkbox.checked).length;
            const headers = (wrapper || table).querySelectorAll('[data-select-page]');
            headers.forEach((header) => {
                header.checked = eligible.length > 0 && selectedHere === eligible.length;
                header.indeterminate = selectedHere > 0 && selectedHere < eligible.length;
                header.disabled = eligible.length === 0;
            });
            const count = state.selectAll ? state.total : state.ids.size;
            const toolbar = wrapper?.querySelector('[data-bulk-toolbar]');
            if (!toolbar) return;
            toolbar.hidden = count === 0;
            toolbar.querySelector('[data-selection-count]').textContent = `${count} dipilih`;
            const chooseAll = toolbar.querySelector('[data-select-matching]');
            const allVisible = eligible.length > 0 && selectedHere === eligible.length;
            chooseAll.hidden = !allVisible || state.selectAll || state.total <= eligible.length || state.ids.size >= state.total;
            chooseAll.textContent = `Pilih semua ${state.total} data yang cocok dengan filter`;
            toolbar.querySelectorAll('[data-bulk-decision],[data-bulk-accept]').forEach((button) => {
                button.dataset.baseLabel ||= button.textContent.replace(/ \(\d+\)$/, '');
                button.textContent = `${button.dataset.baseLabel} (${count})`;
            });
        };
        table._bulkSync = sync;
        dataTable.on('draw', sync);
        dataTable.on('xhr', (_event, _settings, json) => {
            table._bulkState.total = Number(json?.selectableTotal ?? json?.recordsFiltered ?? 0);
        });
        dataTable.on('search', () => {
            const value = dataTable.search();
            if (table._bulkState.search !== value) {
                table._bulkState.search = value;
                table._bulkState.selectAll = false;
                sync();
            }
        });
        sync();
    }

    if (table.dataset.searchInput) {
        const input = document.querySelector(table.dataset.searchInput);
        input?.addEventListener('input', () => dataTable.search(input.value).draw());
    }

    if (table.dataset.statusFilter) {
        document.querySelector(table.dataset.statusFilter)?.addEventListener('change', () => {
            if (table._bulkState) { table._bulkState.ids.clear(); table._bulkState.selectAll = false; table._bulkSync(); }
            if (mode === 'server') dataTable.ajax.reload();
            else if (table.dataset.statusColumn !== undefined) {
                const filter = document.querySelector(table.dataset.statusFilter);
                const value = filter?.value ?? '';
                const term = value ? `^${escapeRegex(value)}$` : '';
                dataTable.column(Number(table.dataset.statusColumn)).search(term, Boolean(value), !value).draw();
            }
        });
    }

    if (table.dataset.filterInputs) {
        JSON.parse(table.dataset.filterInputs).forEach((selector) => {
            document.querySelector(selector)?.addEventListener('change', () => {
                if (table._bulkState) { table._bulkState.ids.clear(); table._bulkState.selectAll = false; table._bulkSync(); }
                if (mode === 'server') dataTable.ajax.reload(); else dataTable.draw();
            });
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-datatable]').forEach(initializeDataTable);
});

document.addEventListener('click', (event) => {
    const clear = event.target.closest('[data-clear-selection]');
    if (clear) {
        const table = clear.closest('[data-datatable-wrapper]')?._bulkTable;
        if (table?._bulkState) { table._bulkState.ids.clear(); table._bulkState.selectAll = false; table._bulkSync(); }
        return;
    }
    const allMatching = event.target.closest('[data-select-matching]');
    if (allMatching) {
        const table = allMatching.closest('[data-datatable-wrapper]')?._bulkTable;
        if (table?._bulkState) { table._bulkState.selectAll = true; table._bulkState.ids.clear(); table._bulkSync(); }
        return;
    }
    const acceptBulk = event.target.closest('[data-bulk-accept]');
    if (acceptBulk) {
        const table = acceptBulk.closest('[data-datatable-wrapper]')?._bulkTable;
        const modalElement = document.getElementById('application-bulk-accept-modal');
        const form = modalElement?.querySelector('form');
        if (!table?._bulkState || !form || !modalElement) return;
        form.action = form.dataset.bulkEndpoint;
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
            submit.disabled = false;
            if (submit.dataset.originalText) submit.textContent = submit.dataset.originalText;
        }
        const target = form.querySelector('[data-bulk-selection]');
        addSelectionFields(target, table);
        window.bootstrap?.Modal.getOrCreateInstance(modalElement).show();
        return;
    }
    const bulk = event.target.closest('[data-bulk-decision]');
    if (bulk) {
        const table = bulk.closest('[data-datatable-wrapper]')?._bulkTable;
        const modalElement = document.getElementById('decision-modal');
        const form = modalElement?.querySelector('form');
        if (!table?._bulkState || !form || !modalElement) return;
        form.action = table.dataset.bulkEndpoint;
        form.method = 'POST';
        form.querySelector('[name="_method"]')?.remove();
        addSelectionFields(form.querySelector('[data-bulk-selection]'), table);
        const isReject = bulk.dataset.bulkDecision === 'reject';
        modalElement.querySelector('#dm-decision').value = bulk.dataset.bulkDecision;
        const reason = modalElement.querySelector('#dm-reason');
        reason.name = 'reason'; reason.required = isReject; reason.value = '';
        const count = table._bulkState.selectAll ? table._bulkState.total : table._bulkState.ids.size;
        modalElement.querySelector('#dm-title').textContent = `${isReject ? 'Tolak' : 'Setujui'} ${count} ${table.dataset.bulkSubject}`;
        modalElement.querySelector('#dm-reason-label').textContent = isReject ? 'Alasan penolakan (wajib)' : 'Catatan (opsional)';
        const submit = modalElement.querySelector('#dm-submit');
        submit.className = `btn ${isReject ? 'btn-danger' : 'btn-primary'}`;
        submit.disabled = false;
        submit.textContent = isReject ? 'Tolak terpilih' : 'Setujui terpilih';
        modalElement.querySelector('#dm-error').textContent = '';
        window.bootstrap?.Modal.getOrCreateInstance(modalElement).show();
        (isReject ? reason : submit).focus();
        return;
    }
    const checkbox = event.target.closest('[data-select-page]');
    if (checkbox) {
        const table = checkbox.closest('[data-datatable-wrapper]')?._bulkTable || checkbox.closest('table');
        if (table?._bulkState) {
            table.querySelectorAll('[data-row-select]:not(:disabled)').forEach((row) => {
                row.checked = checkbox.checked;
                if (checkbox.checked) table._bulkState.ids.add(String(row.value)); else table._bulkState.ids.delete(String(row.value));
            });
            table._bulkState.selectAll = false; table._bulkSync();
        }
        return;
    }
    const button = event.target.closest('[data-task-collapse-action]');
    if (!button || !window.bootstrap?.Collapse) return;

    const shouldOpen = button.dataset.taskCollapseAction === 'open';
    document.querySelectorAll('[data-task-card-collapse]').forEach((panel) => {
        const collapse = window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false });
        if (shouldOpen) collapse.show();
        else collapse.hide();
    });
});

document.addEventListener('change', (event) => {
    const checkbox = event.target.closest('[data-row-select]');
    if (!checkbox) return;
    const table = checkbox.closest('[data-datatable-wrapper]')?._bulkTable || checkbox.closest('table');
    if (!table?._bulkState) return;
    if (table._bulkState.selectAll) {
        table._bulkState.selectAll = false;
        table._bulkState.currentIds.forEach((id) => table._bulkState.ids.add(id));
    }
    if (checkbox.checked) table._bulkState.ids.add(String(checkbox.value));
    else table._bulkState.ids.delete(String(checkbox.value));
    table._bulkSync();
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-disable-on-submit]');
    if (!form || !form.checkValidity()) return;
    const button = form.querySelector('[type="submit"]');
    if (!button) return;
    button.disabled = true;
    button.dataset.originalText ||= button.textContent;
    button.textContent = 'Memproses…';
});

function addSelectionFields(container, table) {
    if (!container || !table?._bulkState) return;
    container.replaceChildren();
    const append = (name, value) => {
        const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; container.append(input);
    };
    const state = table._bulkState;
    if (state.selectAll) {
        append('select_all', '1');
        const status = document.querySelector(table.dataset.selectionStatusFilter)?.value ?? '';
        const search = document.querySelector(table.dataset.selectionSearchInput)?.value ?? table._dataTable?.search() ?? '';
        append('filter[status]', status); append('filter[search]', search);
    } else state.ids.forEach((id) => append('ids[]', id));
}

document.querySelector('[data-toggle-bulk-period]')?.addEventListener('change', (event) => {
    const checkbox = event.currentTarget;
    const form = checkbox.closest('form');
    const fields = form?.querySelector('[data-bulk-period-fields]');
    const mode = form?.querySelector('[name="use_requested_period"]');
    if (fields) fields.hidden = !checkbox.checked;
    if (mode) mode.value = checkbox.checked ? '0' : '1';
    form?.querySelector('[name="start_date"]')?.toggleAttribute('required', checkbox.checked);
    form?.querySelector('[name="end_date"]')?.toggleAttribute('required', checkbox.checked);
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
