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

/**
 * Connects intern deliverable writes and authorized intern or supervisor file downloads to
 * FinalReportProductService.
 */
class FinalReportProductController extends Controller
{
    /**
     * Resolve the intern's active placement, add products under the service's placement lock and redirect
     * with success.
     *
     * @param SaveFinalReportProductsRequest $request Validated product list submitted for the active placement.
     * @param InternPortalService $portal Source of the active intern placement and its workflow operations.
     * @param FinalReportProductService $products Transactional product writer and editability checker.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function store(SaveFinalReportProductsRequest $request, InternPortalService $portal, FinalReportProductService $products): RedirectResponse
    {
        $placement = $portal->activePlacement($request->user());
        abort_unless($placement, 403);
        $products->add($placement, $request->user(), $request->validated('products'));

        return back()->with('status', 'Hasil produk berhasil ditambahkan.');
    }

    /**
     * Apply product policy and update the file or link through the service, then redirect with success.
     *
     * @param SaveFinalReportProductsRequest $request Validated title, description and file-or-link fields for the bound product.
     * @param FinalReportProduct $product Placement deliverable being modified or downloaded.
     * @param FinalReportProductService $products Transactional product writer and editability checker.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function update(SaveFinalReportProductsRequest $request, FinalReportProduct $product, FinalReportProductService $products): RedirectResponse
    {
        $products->update($product, $request->user(), $request->validated());

        return back()->with('status', 'Hasil produk berhasil diperbarui.');
    }

    /**
     * Delegate soft deletion and the active-placement edit check to FinalReportProductService, then redirect with success.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param FinalReportProduct $product Placement deliverable being modified or downloaded.
     * @param FinalReportProductService $products Transactional product writer and editability checker.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function destroy(Request $request, FinalReportProduct $product, FinalReportProductService $products): RedirectResponse
    {
        $products->remove($product, $request->user());

        return back()->with('status', 'Hasil produk berhasil dihapus.');
    }

    /**
     * Authorize product visibility and serve the private file with a sanitized name, displaying PDFs inline.
     *
     * @param FinalReportProduct $product Placement deliverable being modified or downloaded.
     * @return StreamedResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function download(FinalReportProduct $product): StreamedResponse
    {
        Gate::authorize('view', $product);
        $disk = Storage::disk('local');
        abort_unless($product->type === FinalReportProductType::FILE && $product->file_path && $disk->exists($product->file_path),
            404, 'Berkas hasil produk tidak ditemukan.');
        $extension = pathinfo($product->file_path, PATHINFO_EXTENSION);
        $name = Str::limit(Str::slug(pathinfo($product->original_name ?? '', PATHINFO_FILENAME)), 100, '') ?: 'hasil-produk';

        return $disk->response($product->file_path, $name.'.'.$extension, [
            'Content-Type' => $product->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ], $product->isPdf() ? 'inline' : 'attachment');
    }
}
