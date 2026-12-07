<?php

namespace App\Services;

use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** Build a limited Select2 response from a query scoped by the caller. */
class SelectLookupService
{
    /**
     * Fetch one page and its lookahead row, exposing only identifiers and display text.
     *
     * @param  list<string>  $context  Extra searchable columns, optionally aliased for formatting.
     * @param  (callable(object): string)|null  $format  Optional display label formatter.
     * @return JsonResponse Select2 results and pagination status.
     */
    public function results(LookupRequest $request, Builder $query, string $id, string $label, array $context = [], ?callable $format = null): JsonResponse
    {
        $search = '%'.$request->validated('q').'%';
        $query->where(function (Builder $options) use ($label, $context, $search): void {
            $options->whereLike($label, $search);
            foreach ($context as $column) {
                $options->orWhereLike(explode(' as ', $column)[0], $search);
            }
        });

        $page = $query->orderBy($label)->orderBy($id)->simplePaginate(
            20, ["$id as id", "$label as text", ...$context], 'page', (int) $request->validated('page', 1),
        );

        return response()->json([
            'results' => $page->getCollection()->map(fn ($row) => ['id' => $row->id, 'text' => $format ? $format($row) : $row->text])->values(),
            'pagination' => ['more' => $page->hasMorePages()],
        ]);
    }
}
