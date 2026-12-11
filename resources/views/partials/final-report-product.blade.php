<article class="border rounded p-2 my-2">
    <strong>{{ $product->title }}</strong>
    <x-badge :label="$product->type->label()" color="secondary" />
    @if ($product->description)<p class="mb-1 text-break">{{ $product->description }}</p>@endif
    @if ($product->type === \App\Enums\FinalReportProductType::FILE)
        <a href="{{ route($downloadRoute, $product) }}" class="text-break" @if ($product->isPdf()) target="_blank" rel="noopener" @endif>
            {{ $product->isPdf() ? 'Lihat' : 'Unduh' }} {{ $product->original_name }}
        </a>
    @else
        <a href="{{ $product->url }}" target="_blank" rel="noopener noreferrer">Buka tautan produk</a>
    @endif
</article>
