<?php

namespace App\DataTables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Facades\DataTables;

abstract class ScopedDataTable
{
    abstract public function query(Request $request): Builder;

    public function response(Request $request)
    {
        $table = DataTables::eloquent($this->query($request))
            ->addColumn('status_badge', function (Model $model): string {
                $status = $model->getAttribute('status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            })
            ->addColumn('approval_status_badge', function (Model $model): string {
                $status = $model->getAttribute('approval_status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            });

        return $this->configure($table)->rawColumns(array_merge(['status_badge', 'approval_status_badge'], $this->rawColumns()))->toJson();
    }

    protected function rawColumns(): array
    {
        return [];
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table;
    }
}
