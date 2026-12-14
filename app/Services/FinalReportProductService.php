<?php

namespace App\Services;

use App\Enums\FinalReportProductType;
use App\Enums\FinalReportStatus;
use App\Models\FinalReportProduct;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Manages intern placement deliverables through FinalReportProductPolicy, private storage and a
 * placement lock shared with final-report review.
 */
class FinalReportProductService
{
    public const LIMIT = 20;

    /**
     * Require an active placement and no approved report version before changing products.
     *
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @return bool
     */
    public function canEdit(Placement $placement): bool
    {
        return $placement->status === \App\Enums\PlacementStatus::ACTIVE
            && ! $placement->finalReports()->where('status', FinalReportStatus::APPROVED)->exists();
    }

    /**
     * Lock and authorize the placement, enforce the 20-product limit and append sort_order values. Create
     * file or link products transactionally and delete any newly written files if the operation fails.
     *
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $items Validated product rows containing file-or-link data.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function add(Placement $placement, User $actor, array $items): void
    {
        $paths = [];
        try {
            DB::transaction(/** Serialize placement product insertion and the capacity check. */ function () use ($placement, $actor, $items, &$paths): void {
                $placement = Placement::query()->lockForUpdate()->findOrFail($placement->id);
                $this->authorizeEdits($placement, $actor);

                $products = $placement->finalReportProducts();
                if ($products->count() + count($items) > self::LIMIT) {
                    throw ValidationException::withMessages(['products' => 'Maksimal 20 produk per penempatan.']);
                }

                $order = (int) $placement->finalReportProducts()->reorder()->max('sort_order');
                foreach ($items as $index => $item) {
                    $products->create($this->attributes($placement, $item, $paths, "products.{$index}.file") + ['sort_order' => ++$order]);
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }
    }

    /**
     * Lock and authorize the placement and reload its product. Preserve the existing upload when editing
     * a file product without a replacement; require a file if none exists. Delete replaced files after
     * commit and clean up newly written unreferenced files on failure.
     *
     * @param FinalReportProduct $product Final report product selected for editing or removal.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @param array $data Validated title, description, product type, and file or URL as applicable.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function update(FinalReportProduct $product, User $actor, array $data): void
    {
        $paths = [];
        try {
            DB::transaction(/** Serialize product replacement under the placement lock. */ function () use ($product, $actor, $data, &$paths): void {
                $placement = Placement::query()->lockForUpdate()->findOrFail($product->placement_id);
                $this->authorizeEdits($placement, $actor);
                $product = $placement->finalReportProducts()->findOrFail($product->id);
                $previous = $product->file_path;
                if ($data['type'] === FinalReportProductType::FILE->value && ! isset($data['file']) && ! $previous) {
                    throw ValidationException::withMessages(['file' => 'Pilih berkas untuk produk ini.']);
                }
                $product->update($this->attributes($placement, $data, $paths, 'file'));
                if ($previous && $product->file_path !== $previous) {
                    DB::afterCommit(/** Delete the prior private file after a new product path commits. */ fn () => Storage::disk('local')->delete($previous));
                }
            });
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                if (! FinalReportProduct::query()->where('file_path', $path)->exists()) {
                    Storage::disk('local')->delete($path);
                }
            }
            throw $error;
        }
    }

    /**
     * Lock and authorize the placement, then soft-delete its matching product. The existing product file
     * remains on disk.
     *
     * @param FinalReportProduct $product Final report product selected for editing or removal.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @return void
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    public function remove(FinalReportProduct $product, User $actor): void
    {
        DB::transaction(/** Serialize soft deletion with placement product edits. */ function () use ($product, $actor): void {
            $placement = Placement::query()->lockForUpdate()->findOrFail($product->placement_id);
            $this->authorizeEdits($placement, $actor);
            $placement->finalReportProducts()->findOrFail($product->id)->delete();
        });
    }

    /**
     * Apply the product create policy to the placement and reject edits after any final report approval.
     *
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param User $actor User who initiates the operation and is recorded as its actor.
     * @return void
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable policy denies the requested ability.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If the request fails an explicit access, resource or input check.
     */
    private function authorizeEdits(Placement $placement, User $actor): void
    {
        Gate::forUser($actor)->authorize('create', [FinalReportProduct::class, $placement]);
        abort_unless($this->canEdit($placement), 403, 'Hasil produk terkunci setelah laporan disetujui.');
    }

    /**
     * Map link data or store a private file under the placement, recording normalized name, MIME and
     * size. Register the new path for cleanup; omit file fields when retaining the current upload.
     *
     * @param Placement $placement Placement that owns the records affected by the operation.
     * @param array $data Single validated product with metadata and optional upload or URL.
     * @param array $paths New private upload paths registered by reference for failure cleanup.
     * @param string $errorKey Validation input key used if the upload write fails.
     * @return array
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    private function attributes(Placement $placement, array $data, array &$paths, string $errorKey): array
    {
        $attributes = ['title' => $data['title'], 'description' => $data['description'] ?? null, 'type' => $data['type']];
        if ($data['type'] === FinalReportProductType::LINK->value) {
            return $attributes + ['url' => $data['url'], 'file_path' => null, 'original_name' => null, 'mime' => null, 'size' => null];
        }

        $file = $data['file'] ?? null;
        if ($file === null) {
            return $attributes;
        }
        $name = preg_replace('/[\x00-\x1f\x7f]/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName())));
        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'final-report-products/'.$placement->id.'/'.Str::uuid().'.'.$extension;
        $paths[] = $path;
        if (! Storage::disk('local')->putFileAs(dirname($path), $file, basename($path))) {
            throw ValidationException::withMessages([$errorKey => 'Berkas produk gagal disimpan. Silakan coba lagi.']);
        }

        return $attributes + [
            'url' => null, 'file_path' => $path, 'original_name' => mb_substr($name, 0, 255),
            'mime' => (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname()), 'size' => $file->getSize(),
        ];
    }
}
