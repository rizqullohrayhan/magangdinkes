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

/**
 * Handles SDMK acceptance letter listing, drafting and issuance through AcceptanceLetterPolicy and
 * AcceptanceLetterService.
 */
class AcceptanceLetterController extends Controller
{
    /**
     * Render the SDMK letter list with any missing contact and signer fields.
     *
     * @param AcceptanceLetterService $letters Draft and issue workflow with private storage and notification.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function index(AcceptanceLetterService $letters): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.acceptance-letters', ['missing' => $letters->missingSettings()]);
    }

    /**
     * Return accepted applications, accepted member counts and letter details. Search by tracking code or institution name.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If letter management is denied.
     * @throws \Illuminate\Validation\ValidationException If the table search input is invalid.
     */
    public function data(Request $request)
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $search = $request->validate(['search.value' => ['nullable', 'string', 'max:100']])['search']['value'] ?? '';
        $query = Application::query()->accepted()
            ->select(['id', 'tracking_code', 'institution_name', 'verified_at'])
            ->with('acceptanceLetter')
            ->withCount(['members as accepted_count' => /** Count only accepted application_members. */ fn ($members) => $members->where('status', ApplicationStatus::ACCEPTED)])
            ->orderByDesc('verified_at')->orderByDesc('id');

        return DataTables::eloquent($query)
            ->filter(/** Apply the table search predicate. */ fn ($builder) => $builder->when(trim($search) !== '', /** Add a condition only when the trimmed input is nonempty. */ fn ($builder) => $builder->where(/** Group the tracking code and institution name alternatives. */ fn ($filter) => $filter
                ->where('tracking_code', 'like', '%'.$search.'%')->orWhere('institution_name', 'like', '%'.$search.'%'))))
            ->addColumn('letter_status', /** Resolve letter status for the table row. */ fn (Application $application) => view('hr.partials.acceptance-letter-status', compact('application'))->render())
            ->addColumn('actions', /** Render row actions for the current screen. */ fn (Application $application) => view('hr.partials.acceptance-letter-actions', compact('application'))->render())
            ->rawColumns(['letter_status', 'actions'])
            ->removeColumn('acceptance_letter')
            ->toJson();
    }

    /**
     * Authorize letter management, then generate or regenerate the application's DOCX and redirect with a
     * readiness message.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param Application $application Route-bound application being reviewed or updated.
     * @param AcceptanceLetterService $letters Draft and issue workflow with private storage and notification.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function generate(Request $request, Application $application, AcceptanceLetterService $letters): RedirectResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $letters->generate($application->id, $request->user()->id, regenerate: true);

        return back()->with('status', 'Draft sistem siap diunduh. Salinan Word di komputer Anda tetap tersedia.');
    }

    /**
     * Show the bound acceptance letter and its application to users authorized to manage letters.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function issueForm(AcceptanceLetter $letter): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.issue-acceptance-letter', ['letter' => $letter->load('application')]);
    }

    /**
     * Publish or replace the signed letter through AcceptanceLetterService, which audits the change and
     * notifies the leader after commit.
     *
     * @param IssueAcceptanceLetterRequest $request Validated issue acceptance letter form request.
     * @param AcceptanceLetter $letter Acceptance letter selected for issuance or download.
     * @param AcceptanceLetterService $letters Draft and issue workflow with private storage and notification.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function issue(IssueAcceptanceLetterRequest $request, AcceptanceLetter $letter, AcceptanceLetterService $letters): RedirectResponse
    {
        $letters->issue($letter, $request->validated(), $request->file('final'), $request->user()->id);

        return redirect()->route('hr.acceptance-letters.index')->with('status', 'Surat penerimaan terbit. Pemberitahuan kepada ketua masuk antrean.');
    }
}
