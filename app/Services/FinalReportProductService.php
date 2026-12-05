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

class FinalReportProductService
{
    public const LIMIT = 20;

    public function canEdit(Placement $placement): bool
    {
        return ! $placement->finalReports()->where('status', FinalReportStatus::APPROVED)->exists();
    }

    public function add(Placement $placement, User $actor, array $items): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($placement, $actor, $items, &$paths): void {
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

    public function update(FinalReportProduct $product, User $actor, array $data): void
    {
        $paths = [];
        try {
            DB::transaction(function () use ($product, $actor, $data, &$paths): void {
                $placement = Placement::query()->lockForUpdate()->findOrFail($product->placement_id);
                $this->authorizeEdits($placement, $actor);
                $product = $placement->finalReportProducts()->findOrFail($product->id);
                $previous = $product->file_path;
                if ($data['type'] === FinalReportProductType::FILE->value && ! isset($data['file']) && ! $previous) {
                    throw ValidationException::withMessages(['file' => 'Pilih berkas untuk produk ini.']);
                }
                $product->update($this->attributes($placement, $data, $paths, 'file'));
                if ($previous && $product->file_path !== $previous) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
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

    public function remove(FinalReportProduct $product, User $actor): void
    {
        DB::transaction(function () use ($product, $actor): void {
            $placement = Placement::query()->lockForUpdate()->findOrFail($product->placement_id);
            $this->authorizeEdits($placement, $actor);
            $placement->finalReportProducts()->findOrFail($product->id)->delete();
        });
    }

    private function authorizeEdits(Placement $placement, User $actor): void
    {
        Gate::forUser($actor)->authorize('create', [FinalReportProduct::class, $placement]);
        abort_unless($this->canEdit($placement), 403, 'Hasil produk terkunci setelah laporan disetujui.');
    }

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
