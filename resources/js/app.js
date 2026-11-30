import $ from 'jquery';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-buttons-bs5';
import 'datatables.net-buttons/js/buttons.html5.mjs';
import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css';
import 'datatables.net-buttons-bs5/css/buttons.bootstrap5.min.css';
import dataTableId from './datatables.id.json';
import '../css/datatables.css';

window.$ = window.jQuery = $;
window.DataTable = DataTable;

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
