<?php

namespace App\Http\Controllers\Hr;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\IssueAcceptanceLetterRequest;
use App\Models\AcceptanceLetter;
use App\Models\Application;
use App\Services\AcceptanceLetterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AcceptanceLetterController extends Controller
{
    public function index(AcceptanceLetterService $letters): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.acceptance-letters', ['missing' => $letters->missingSettings()]);
    }

    public function data(Request $request)
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $search = $request->validate(['search.value' => ['nullable', 'string', 'max:100']])['search']['value'] ?? '';
        $query = Application::query()->accepted()
            ->select(['id', 'tracking_code', 'institution_name', 'verified_at'])
            ->with('acceptanceLetter')
            ->withCount(['members as accepted_count' => fn ($members) => $members->where('status', ApplicationStatus::ACCEPTED)])
            ->orderByDesc('verified_at')->orderByDesc('id');

        return DataTables::eloquent($query)
            ->filter(fn ($builder) => $builder->when(trim($search) !== '', fn ($builder) => $builder->where(fn ($filter) => $filter
                ->where('tracking_code', 'like', '%'.$search.'%')->orWhere('institution_name', 'like', '%'.$search.'%'))))
            ->addColumn('letter_status', fn (Application $application) => view('hr.partials.acceptance-letter-status', compact('application'))->render())
            ->addColumn('actions', fn (Application $application) => view('hr.partials.acceptance-letter-actions', compact('application'))->render())
            ->rawColumns(['letter_status', 'actions'])
            ->removeColumn('acceptance_letter')
            ->toJson();
    }

    public function generate(Request $request, Application $application, AcceptanceLetterService $letters): RedirectResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $letters->generate($application->id, $request->user()->id, regenerate: true);

        return back()->with('status', 'Draft sistem siap diunduh. Salinan Word di komputer Anda tetap tersedia.');
    }

    public function issueForm(AcceptanceLetter $letter): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.issue-acceptance-letter', ['letter' => $letter->load('application')]);
    }

    public function issue(IssueAcceptanceLetterRequest $request, AcceptanceLetter $letter, AcceptanceLetterService $letters): RedirectResponse
    {
        $letters->issue($letter, $request->validated(), $request->file('final'), $request->user()->id);

        return redirect()->route('hr.acceptance-letters.index')->with('status', 'Surat penerimaan terbit. Pemberitahuan kepada ketua masuk antrean.');
    }
}
