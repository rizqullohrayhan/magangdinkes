import $ from 'jquery';
import './select2';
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

/**
 * Escape a literal value for the anchored DataTables status expression.
 *
 * @param {string} value Text to encode or assign.
 * @returns {string} Text with regex metacharacters escaped.
 */
const escapeRegex = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/**
 * Initialize a [data-datatable] table with configured columns, filters, pagination and optional selection.
 *
 * @param {HTMLTableElement} table DataTables host carrying the configured data attributes.
 */
const initializeDataTable = (table) => {
    const mode = table.dataset.mode ?? 'client';
    const columns = JSON.parse(table.dataset.dtColumns ?? '[]');
    const headerRow = table.tHead?.rows[0];
    const selectionColumn = headerRow
        ? Array.from(headerRow.cells).findIndex(/** Find the [data-selection-column] header that reserves the checkbox position. */ (cell) => cell.hasAttribute('data-selection-column'))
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
                data: /** Copy the current status, search and named filter inputs into the outgoing Ajax request. */ (request) => {
                    if (table.dataset.statusFilter) {
                        request.status = document.querySelector(table.dataset.statusFilter)?.value ?? '';
                    }
                    if (table.dataset.selectionSearchInput) {
                        request.search = request.search || {};
                        request.search.value = document.querySelector(table.dataset.selectionSearchInput)?.value ?? request.search.value ?? '';
                    }
                    if (table.dataset.filterInputs) {
                        JSON.parse(table.dataset.filterInputs).forEach(/** Copy a configured named filter input into the table request. */ (selector) => {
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
        /** Synchronize row checkboxes, header state, selection count and bulk controls with the current page. */
        const sync = () => {
            const state = table._bulkState;
            table.querySelectorAll('[data-row-select]').forEach(/** Update a row checkbox from explicit IDs or filtered select-all state. */ (checkbox) => {
                checkbox.checked = state.selectAll || state.ids.has(String(checkbox.value));
            });
            const eligible = [...table.querySelectorAll('[data-row-select]:not(:disabled)')];
            state.currentIds = eligible.map(/** Collect the selectable row ID as a string. */ (checkbox) => String(checkbox.value));
            const selectedHere = eligible.filter(/** Count eligible page rows whose checkbox is selected. */ (checkbox) => checkbox.checked).length;
            const headers = (wrapper || table).querySelectorAll('[data-select-page]');
            headers.forEach(/** Set the select-page header's checked, mixed and disabled states. */ (header) => {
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
            toolbar.querySelectorAll('[data-bulk-decision],[data-bulk-accept]').forEach(/** Update the label of a bulk decision or acceptance button with the selected count. */ (button) => {
                button.dataset.baseLabel ||= button.textContent.replace(/ \(\d+\)$/, '');
                button.textContent = `${button.dataset.baseLabel} (${count})`;
            });
        };
        table._bulkSync = sync;
        dataTable.on('draw', sync);
        dataTable.on('xhr', /** On DataTables xhr, cache the selectable total or filtered row count. */ (_event, _settings, json) => {
            table._bulkState.total = Number(json?.selectableTotal ?? json?.recordsFiltered ?? 0);
        });
        dataTable.on('search', /** On DataTables search change, clear filtered select-all and reconcile the displayed selections. */ () => {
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
        input?.addEventListener('input', /** On search input, apply its text and redraw the table. */ () => dataTable.search(input.value).draw());
    }

    if (table.dataset.statusFilter) {
        $(document).on('change', table.dataset.statusFilter, /** On status change, clear selections and reload server data or apply an exact client-side status filter. */ () => {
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
        JSON.parse(table.dataset.filterInputs).forEach(/** Find a configured filter control and attach its change handler. */ (selector) => {
            $(document).on('change', selector, /** On filter change, reset selection and refresh the table for its current mode. */ () => {
                if (table._bulkState) { table._bulkState.ids.clear(); table._bulkState.selectAll = false; table._bulkSync(); }
                if (mode === 'server') dataTable.ajax.reload(); else dataTable.draw();
            });
        });
    }
};

document.addEventListener('DOMContentLoaded', /** On DOMContentLoaded, initialize all [data-datatable] tables. */ () => {
    document.querySelectorAll('table[data-datatable]').forEach(initializeDataTable);
});

document.addEventListener('click', /** Handle delegated clicks for selection, bulk modals, select-page headers and task collapse controls. */ (event) => {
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
            table.querySelectorAll('[data-row-select]:not(:disabled)').forEach(/** Apply the header checkbox to an eligible row and update the stored explicit IDs. */ (row) => {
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
    document.querySelectorAll('[data-task-card-collapse]').forEach(/** Show or hide the task card panel with Bootstrap Collapse. */ (panel) => {
        const collapse = window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false });
        if (shouldOpen) collapse.show();
        else collapse.hide();
    });
});

document.addEventListener('change', /** On row checkbox change, update explicit selection, convert select-all to current page IDs when needed and refresh controls. */ (event) => {
    const checkbox = event.target.closest('[data-row-select]');
    if (!checkbox) return;
    const table = checkbox.closest('[data-datatable-wrapper]')?._bulkTable || checkbox.closest('table');
    if (!table?._bulkState) return;
    if (table._bulkState.selectAll) {
        table._bulkState.selectAll = false;
        table._bulkState.currentIds.forEach(/** Preserve one currently visible selectable ID when leaving filtered select-all. */ (id) => table._bulkState.ids.add(id));
    }
    if (checkbox.checked) table._bulkState.ids.add(String(checkbox.value));
    else table._bulkState.ids.delete(String(checkbox.value));
    table._bulkSync();
});

document.addEventListener('submit', /** On valid form submission, disable the submit button and show its processing label. */ (event) => {
    const form = event.target.closest('[data-disable-on-submit]');
    if (!form || !form.checkValidity()) return;
    const button = form.querySelector('[type="submit"]');
    if (!button) return;
    button.disabled = true;
    button.dataset.originalText ||= button.textContent;
    button.textContent = 'Memproses…';
});

/**
 * Write hidden bulk selection fields with explicit IDs or select-all and the current filters.
 *
 * @param {HTMLElement} container Container for generated selection inputs.
 * @param {HTMLTableElement} table DataTables host carrying the configured data attributes.
 */
function addSelectionFields(container, table) {
    if (!container || !table?._bulkState) return;
    container.replaceChildren();
    /**
     * Append one named hidden input to the supplied selection container.
     *
     * @param {string} name Name of the hidden form field.
     * @param {string} value Value sent in the hidden form field.
     */
    const append = (name, value) => {
        const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; container.append(input);
    };
    const state = table._bulkState;
    if (state.selectAll) {
        append('select_all', '1');
        const status = document.querySelector(table.dataset.selectionStatusFilter)?.value ?? '';
        const search = document.querySelector(table.dataset.selectionSearchInput)?.value ?? table._dataTable?.search() ?? '';
        append('filter[status]', status); append('filter[search]', search);
    } else state.ids.forEach(/** Add one explicit selection ID to the submitted payload. */ (id) => append('ids[]', id));
}

document.querySelector('[data-toggle-bulk-period]')?.addEventListener('change', /** On custom-period toggle, show date fields and adjust required attributes and use_requested_period. */ (event) => {
    const checkbox = event.currentTarget;
    const form = checkbox.closest('form');
    const fields = form?.querySelector('[data-bulk-period-fields]');
    const mode = form?.querySelector('[name="use_requested_period"]');
    if (fields) {
        fields.hidden = !checkbox.checked;
        fields.disabled = !checkbox.checked;
    }
    if (mode) mode.value = checkbox.checked ? '0' : '1';
    form?.querySelector('[name="start_date"]')?.toggleAttribute('required', checkbox.checked);
    form?.querySelector('[name="end_date"]')?.toggleAttribute('required', checkbox.checked);
});

const indonesiaBounds = { latitude: [-11, 6], longitude: [95, 141] };
document.querySelectorAll('[data-location-map]').forEach(/** Initialize each attendance location map, marker, radius circle and form controls. */ (element) => {
    const latitude = document.getElementById(element.dataset.latitudeInput);
    const longitude = document.getElementById(element.dataset.longitudeInput);
    const radius = document.getElementById(element.dataset.radiusInput);
    if (!latitude || !longitude || !radius) return;

    const fallback = [Number(element.dataset.defaultLatitude), Number(element.dataset.defaultLongitude)];
    /**
     * Check finite latitude and longitude inside the configured Indonesia bounds.
     *
     * @param {number} lat Latitude in decimal degrees.
     * @param {number} lng Longitude in decimal degrees.
     * @returns {boolean} Whether both coordinates meet the configured bounds.
     */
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
    /**
     * Refresh the Leaflet marker and radius using the form inputs, then fit the circle or pan.
     *
     * @param {boolean} fit Fit the radius bounds when true, or pan to the marker when false.
     */
    const updateMap = (fit = true) => {
        const lat = Number(latitude.value), lng = Number(longitude.value);
        if (!isValid(lat, lng)) return;
        const point = L.latLng(lat, lng);
        marker.setLatLng(point);
        circle.setLatLng(point).setRadius(Number(radius.value) || 100);
        if (fit) map.fitBounds(circle.getBounds(), { maxZoom: 17, padding: [16, 16] });
        else map.panTo(point);
    };
    /**
     * Write valid coordinates to six decimal places and refresh the map.
     *
     * @param {number} lat Latitude in decimal degrees.
     * @param {number} lng Longitude in decimal degrees.
     */
    const setCoordinates = (lat, lng) => {
        if (!isValid(lat, lng)) return;
        latitude.value = lat.toFixed(6);
        longitude.value = lng.toFixed(6);
        updateMap();
    };

    marker.on('dragend', /** On marker drag completion, copy its position to the coordinate inputs. */ () => {
        const point = marker.getLatLng();
        setCoordinates(point.lat, point.lng);
    });
    map.on('click', /** On map click, populate latitude and longitude from the clicked location. */ (event) => setCoordinates(event.latlng.lat, event.latlng.lng));
    latitude.addEventListener('input', /** On latitude input, pan to the edited position. */ () => updateMap(false));
    longitude.addEventListener('input', /** On longitude input, pan to the edited position. */ () => updateMap(false));
    radius.addEventListener('input', /** On radius input, resize the circle and fit its bounds. */ () => updateMap(true));
    element.closest('details')?.addEventListener('toggle', /** When the containing details opens, schedule a Leaflet resize. */ () => {
        if (element.closest('details')?.open) window.setTimeout(/** Invalidate the map size after the open layout settles. */ () => map.invalidateSize(), 100);
    });
    element.closest('form')?.querySelector('[data-use-location]')?.addEventListener('click', /** On use-location click, request browser geolocation when available. */ () => {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(/** Copy the successful browser position into the map and coordinate inputs. */ ({ coords }) => setCoordinates(coords.latitude, coords.longitude));
    });
    const form = element.closest('form');
    const addressSearch = form?.querySelector('[data-address-search]');
    const addressResults = form?.querySelector('[data-address-results]');
    const addressStatus = form?.querySelector('[data-address-search-status]');
    form?.querySelector('[data-address-search-button]')?.addEventListener('click', /** On address search click, request suggestions, update status and expose result buttons. */ async (event) => {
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
            results.forEach(/** Create one result button with the geocoder label. */ (result) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.className = 'list-group-item list-group-item-action';
                option.textContent = result.label;
                option.addEventListener('click', /** On result click, select its coordinates and clear the suggestions. */ () => {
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
