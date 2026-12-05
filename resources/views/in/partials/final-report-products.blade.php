@php
    $capacity = \App\Services\FinalReportProductService::LIMIT - $products->count();
    $pendingRows = old('products');
    $pendingRows = is_array($pendingRows) && array_is_list($pendingRows) && $pendingRows ? $pendingRows : [[]];
@endphp
<section class="card p-3 mt-3">
    <h3>Hasil Produk</h3>
    @if ($products->isEmpty())<p>Belum ada hasil produk.</p>@endif
    @unless ($canEditProducts)<p>Hasil produk bersifat baca-saja setelah laporan disetujui atau penempatan selesai.</p>@endunless

    @foreach ($products as $product)
        @include('partials.final-report-product', ['product' => $product, 'downloadRoute' => 'in.final-report-products.download'])
        @if ($canEditProducts)
            @php($editing = (int) old('_edited_product') === $product->id)
            <details class="mb-2" @if ($editing && $errors->any()) open @endif>
                <summary>Ubah atau hapus {{ $product->title }}</summary>
                <form class="mt-2" method="POST" action="{{ route('in.final-report-products.update', $product) }}" enctype="multipart/form-data" data-product-edit>
                    @csrf @method('PUT')
                    <input type="hidden" name="_edited_product" value="{{ $product->id }}">
                    @include('in.partials.final-product-fields', [
                        'prefix' => '', 'errorPrefix' => $editing ? '' : null,
                        'values' => $editing ? old() : $product->only(['title', 'description', 'type', 'url']),
                        'currentFile' => $product->type === \App\Enums\FinalReportProductType::FILE ? $product->original_name : null,
                    ])
                    <button class="btn btn-outline-primary btn-sm mt-2">Simpan produk</button>
                </form>
                <form class="mt-2" method="POST" action="{{ route('in.final-report-products.destroy', $product) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm">Hapus produk</button>
                </form>
            </details>
        @endif
    @endforeach

    @if ($canEditProducts && $capacity > 0)
        <form class="mt-3" method="POST" action="{{ route('in.final-report-products.store') }}" enctype="multipart/form-data"
            data-product-repeater data-remaining="{{ $capacity }}">
            @csrf
            <p class="small">Sisa kapasitas {{ $capacity }} dari 20 produk. Maksimal {{ config('final_reports.max_file_mb', 20) }} MB per berkas.</p>
            @error('products')<p class="text-danger">{{ $message }}</p>@enderror
            <div data-product-rows>
                @foreach ($pendingRows as $index => $values)
                    <fieldset class="border rounded p-2 mb-2" data-product-row>
                        <legend class="float-none w-auto px-1 h6" data-product-title>Produk {{ $index + 1 }}</legend>
                        @include('in.partials.final-product-fields', ['prefix' => "products[$index]", 'errorPrefix' => "products.$index.", 'values' => (array) $values, 'currentFile' => null])
                        <button class="btn btn-outline-danger btn-sm mt-2" data-product-remove type="button">Hapus baris</button>
                    </fieldset>
                @endforeach
            </div>
            <template data-product-template>
                <fieldset class="border rounded p-2 mb-2" data-product-row>
                    <legend class="float-none w-auto px-1 h6" data-product-title>Produk</legend>
                    @include('in.partials.final-product-fields', ['prefix' => 'products[__INDEX__]', 'errorPrefix' => null, 'values' => [], 'currentFile' => null])
                    <button class="btn btn-outline-danger btn-sm mt-2" data-product-remove type="button">Hapus baris</button>
                </fieldset>
            </template>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" type="button" data-product-add>Tambah baris</button>
                <button class="btn btn-primary" type="submit">Simpan hasil produk</button>
            </div>
        </form>
    @elseif ($canEditProducts)
        <p class="small">Batas 20 produk tercapai.</p>
    @endif
</section>
