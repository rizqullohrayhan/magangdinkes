<?php

namespace App\Http\Controllers;

use App\Enums\FinalReportProductType;
use App\Http\Requests\Intern\SaveFinalReportProductsRequest;
use App\Models\FinalReportProduct;
use App\Services\FinalReportProductService;
use App\Services\InternPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinalReportProductController extends Controller
{
    public function store(SaveFinalReportProductsRequest $request, InternPortalService $portal, FinalReportProductService $products): RedirectResponse
    {
        $placement = $portal->activePlacement($request->user());
        abort_unless($placement, 403);
        $products->add($placement, $request->user(), $request->validated('products'));

        return back()->with('status', 'Hasil produk berhasil ditambahkan.');
    }

    public function update(SaveFinalReportProductsRequest $request, FinalReportProduct $product, FinalReportProductService $products): RedirectResponse
    {
        $products->update($product, $request->user(), $request->validated());

        return back()->with('status', 'Hasil produk berhasil diperbarui.');
    }

    public function destroy(Request $request, FinalReportProduct $product, FinalReportProductService $products): RedirectResponse
    {
        $products->remove($product, $request->user());

        return back()->with('status', 'Hasil produk berhasil dihapus.');
    }

    public function download(FinalReportProduct $product): StreamedResponse
    {
        Gate::authorize('view', $product);
        $disk = Storage::disk('local');
        abort_unless($product->type === FinalReportProductType::FILE && $product->file_path && $disk->exists($product->file_path),
            404, 'Berkas hasil produk tidak ditemukan.');
        $extension = pathinfo($product->file_path, PATHINFO_EXTENSION);
        $name = Str::limit(Str::slug(pathinfo($product->original_name ?? '', PATHINFO_FILENAME)), 100, '') ?: 'hasil-produk';

        return $disk->download($product->file_path, $name.'.'.$extension, [
            'Content-Type' => $product->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
