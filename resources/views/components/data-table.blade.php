@props(['headers', 'rows' => []])
{{-- Cells support plain values and legacy action descriptors. --}}
<x-datatable id="legacy-data-table" :columns="collect($headers)->map(fn ($header) => ['title' => $header])->all()" mode="client">
    <tbody>
    @forelse ($rows as $row)
        <tr>
            @foreach ($row as $cell)
                <td>
                    @if (is_array($cell))
                        @isset($cell['badge'])<x-badge :label="$cell['badge']" />@endisset
                        @isset($cell['decide'])
                            <button type="button" class="btn btn-primary btn-sm" data-decision="approve" data-subject="{{ $cell['decide'] }}" @isset($cell['placement']) data-placement="{{ $cell['placement'] }}" @endisset>Setujui</button>
                            <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-subject="{{ $cell['decide'] }}">Tolak</button>
                        @endisset
                        @isset($cell['link'])<a href="#" class="link-primary fw-semibold">{{ $cell['link'] }}</a>@endisset
                        @isset($cell['input'])<input class="form-control sc" type="number" value="{{ $cell['input'] }}" aria-label="Nilai">@endisset
                        @isset($cell['button'])<button type="button" class="btn btn-primary btn-sm">{{ $cell['button'] }}</button>@endisset
                    @else
                        {{ $cell }}
                    @endif
                </td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($headers) }}">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</x-datatable>
