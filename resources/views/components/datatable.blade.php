{{--
    Renders a DataTables host. Props: id identifies the table; columns define headings and data
    keys; ajax, mode and export control data loading and CSV. rows populate client mode when the
    default slot is empty. searchInput, statusFilter, statusColumn and filterInputs identify
    filter controls. selectable, bulkEndpoint, bulkActions and bulkSubject configure selection and
    the toolbar. The default slot supplies custom table content such as tbody. No named slots.
--}}@props([
    'id',
    'columns' => [],
    'ajax' => null,
    'mode' => 'client',
    'export' => false,
    'rows' => [],
    'searchInput' => null,
    'statusFilter' => null,
    'filterInputs' => [],
    'selectable' => false,
    'bulkEndpoint' => null,
    'bulkActions' => [],
    'bulkSubject' => 'data',
    'statusColumn' => null,
])

<div data-datatable-wrapper="{{ $id }}">
    @if ($selectable)
        <div class="bulk-toolbar mb-2" data-bulk-toolbar hidden>
            <span data-selection-count aria-live="polite">0 dipilih</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-clear-selection>Hapus pilihan</button>
            <button type="button" class="btn btn-sm btn-link" data-select-matching hidden></button>
            @foreach ($bulkActions as $action => $label)
                @if ($action === 'accept')
                    <button type="button" class="btn btn-sm btn-primary" data-bulk-accept>{{ $label }}</button>
                @elseif ($action === 'generate')
                    <button type="button" class="btn btn-sm btn-primary" data-bulk-generate>{{ $label }}</button>
                @else
                    <button type="button" class="btn btn-sm {{ $action === 'reject' ? 'btn-outline-danger' : 'btn-primary' }}" data-bulk-decision="{{ $action }}">{{ $label }}</button>
                @endif
            @endforeach
        </div>
    @endif
    <div class="table-responsive" role="region" aria-label="Tabel data" tabindex="0">
        <table
            id="{{ $id }}"
            class="table table-hover align-middle w-100"
            data-datatable
            data-dt-columns="{{ json_encode($columns, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
            data-mode="{{ $mode }}"
            @if ($ajax) data-dt-ajax="{{ $ajax }}" @endif
            data-export="{{ $export ? 'true' : 'false' }}"
            data-selectable="{{ $selectable ? 'true' : 'false' }}"
            @if ($bulkEndpoint) data-bulk-endpoint="{{ $bulkEndpoint }}" @endif
            data-bulk-subject="{{ $bulkSubject }}"
            @if ($statusFilter) data-selection-status-filter="{{ $statusFilter }}" @endif
            @if ($statusColumn !== null) data-status-column="{{ $statusColumn }}" @endif
            @if ($searchInput) data-selection-search-input="{{ $searchInput }}" @endif
            @if ($searchInput) data-search-input="{{ $searchInput }}" @endif
            @if ($statusFilter) data-status-filter="{{ $statusFilter }}" @endif
            @if ($filterInputs) data-filter-inputs="{{ json_encode($filterInputs, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" @endif
            aria-describedby="{{ $id }}-status"
        >
            <thead>
                <tr>
                    @if ($selectable)
                        <th scope="col" class="text-center" data-selection-column><input type="checkbox" class="form-check-input" data-select-page aria-label="Pilih semua data yang dapat diproses di halaman ini"></th>
                    @endif
                    @foreach ($columns as $column)
                        <th scope="col">{{ is_array($column) ? ($column['title'] ?? '') : $column }}</th>
                    @endforeach
                </tr>
            </thead>
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @elseif ($mode === 'client')
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($columns as $column)
                                @php($key = is_array($column) ? ($column['data'] ?? null) : null)
                                <td>{{ $key !== null ? data_get($row, $key) : '' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
    <span id="{{ $id }}-status" class="visually-hidden" aria-live="polite">Memuat data. Jika tabel kosong, pesan akan ditampilkan di dalam tabel.</span>
</div>
