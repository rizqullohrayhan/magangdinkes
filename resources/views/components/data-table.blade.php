@props(['headers', 'rows' => []])
{{-- Sel: string | ['badge'=>..] | ['decide'=>nama,'placement'=>bidang?] | ['link'=>..] | ['input'=>angka] | ['button'=>label] --}}
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                @foreach ($row as $c)
                    <td>
                        @if (is_array($c))
                            @isset($c['badge'])<x-badge :label="$c['badge']" />@endisset
                            @isset($c['decide'])
                                <button type="button" class="btn btn-primary btn-sm" data-decision="approve" data-subject="{{ $c['decide'] }}" @isset($c['placement']) data-placement="{{ $c['placement'] }}" @endisset>Setujui</button>
                                <button type="button" class="btn btn-danger btn-sm" data-decision="reject" data-subject="{{ $c['decide'] }}">Tolak</button>
                            @endisset
                            @isset($c['link'])<a href="#" class="link-primary fw-semibold">{{ $c['link'] }}</a>@endisset
                            @isset($c['input'])<input class="form-control sc" type="number" value="{{ $c['input'] }}" aria-label="Nilai">@endisset
                            @isset($c['button'])<button type="button" class="btn btn-primary btn-sm">{{ $c['button'] }}</button>@endisset
                        @else
                            {{ $c }}
                        @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) }}">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
