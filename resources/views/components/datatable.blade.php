@props([
    'id',
    'columns' => [],
    'ajax' => null,
    'mode' => 'client',
    'export' => false,
    'rows' => [],
    'searchInput' => null,
    'statusFilter' => null,
    'filterInputs' => [],
])

<div class="table-responsive" role="region" aria-label="Tabel data" tabindex="0">
    <table
        id="{{ $id }}"
        class="table table-hover align-middle w-100"
        data-datatable
        data-columns="{{ json_encode($columns, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
        data-mode="{{ $mode }}"
        @if ($ajax) data-ajax="{{ $ajax }}" @endif
        data-export="{{ $export ? 'true' : 'false' }}"
        @if ($searchInput) data-search-input="{{ $searchInput }}" @endif
        @if ($statusFilter) data-status-filter="{{ $statusFilter }}" @endif
        @if ($filterInputs) data-filter-inputs="{{ json_encode($filterInputs, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" @endif
        aria-describedby="{{ $id }}-status"
    >
        <thead>
            <tr>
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
    <span id="{{ $id }}-status" class="visually-hidden" aria-live="polite">Memuat data. Jika tabel kosong, pesan akan ditampilkan di dalam tabel.</span>
</div>
