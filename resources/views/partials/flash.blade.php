@if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if (session('bulk_skipped'))
    <details class="alert alert-warning" role="status">
        <summary>{{ session('bulk_skipped_count', count(session('bulk_skipped'))) }} data dilewati. Lihat alasan.</summary>
        <ul class="mb-0 mt-2">@foreach(session('bulk_skipped') as $item)<li>{{ $item['name'] }}: {{ $item['reason'] }}</li>@endforeach</ul>
    </details>
@endif
