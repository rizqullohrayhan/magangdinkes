<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\CertificateStatus;
use App\Enums\LetterStatus;
use App\Http\Requests\Public\LookupApplicationRequest;
use App\Http\Requests\Public\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Institution;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Services\ApplicationWorkflowService;
use App\Services\CaptchaService;
use App\Services\SettingService;
use App\Services\SubdivisionQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Serves the guest landing page, application intake and tracking forms, subdivision options and
 * certificate verification.
 */
class PublicController extends Controller
{
    /**
     * Display current subdivision availability, active placement count and issued certificate count.
     *
     * @param SubdivisionQuotaService $quotas Source of quota and subdivision availability.
     * @return View
     */
    public function landing(SubdivisionQuotaService $quotas): View
    {
        $today = now()->toDateString();

        return view('public.landing', [
            'activeInterns' => Placement::query()->active()->count(),
            'issuedCertificates' => Certificate::query()->where('status', CertificateStatus::ISSUED)->count(),
            'fields' => $this->groupQuotaOptions($quotas->options($today, $today)),
        ]);
    }

    /**
     * Render intake defaults, institution choices, available subdivisions over the default three-month
     * period and the configured group limit.
     *
     * @param SubdivisionQuotaService $quotas Source of quota and subdivision availability.
     * @param SettingService $settings Source and writer of the effective workflow settings.
     * @return View
     */
    public function applicationForm(SubdivisionQuotaService $quotas, SettingService $settings): View
    {
        $start = now()->toDateString();
        $end = now()->addMonths(3)->toDateString();

        return view('public.apply', [
            'institutions' => Institution::query()->orderBy('name')->get(),
            'subdivisions' => $this->groupQuotaOptions($quotas->options($start, $end)),
            'maxMembers' => $settings->getInt('application_max_members', 15),
            'startDate' => $start,
            'endDate' => $end,
        ]);
    }

    /**
     * Render an empty public tracking form.
     *
     * @return View
     */
    public function statusForm(): View
    {
        return view('public.status', ['result' => null]);
    }

    /**
     * Submit the validated application and private cover letter through ApplicationWorkflowService.
     * Redirect to status with the new tracking code in flash data.
     *
     * @param StoreApplicationRequest $request Validated store application form request.
     * @param ApplicationWorkflowService $workflow Transactional application and placement workflow.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     */
    public function apply(StoreApplicationRequest $request, ApplicationWorkflowService $workflow): RedirectResponse
    {
        $application = $workflow->submit($request->validated(), $request->file('cover_letter'));

        return redirect()->route('status')
            ->with('tracking_code', $application->tracking_code)
            ->with('status', 'Pengajuan berhasil dikirim. Simpan kode pelacakan Anda.');
    }

    /**
     * Look up the application by its validated tracking code. Show status history and member counts, with
     * a ten-minute signed PDF link only for an issued letter. Render a not-found state if no application
     * matches.
     *
     * @param LookupApplicationRequest $request Validated lookup application form request.
     * @return View
     */
    public function status(LookupApplicationRequest $request): View
    {
        $application = Application::query()
            ->where('tracking_code', $request->validated('tracking_code'))
            ->with(['histories', 'members.placement', 'acceptanceLetter' => /** Load only the issued acceptance letter for public download. */ fn ($letter) => $letter->where('status', LetterStatus::ISSUED)])
            ->withCount([
                'members as accepted_count' => /** Count accepted application members. */ fn ($query) => $query->where('status', ApplicationStatus::ACCEPTED),
                'members as rejected_count' => /** Count rejected application members. */ fn ($query) => $query->where('status', ApplicationStatus::REJECTED),
            ])
            ->first();

        if ($application === null) {
            return view('public.status', ['result' => null, 'notFound' => true]);
        }

        $memberStatuses = $application->members->sortBy([['is_leader', 'desc'], ['id', 'asc']])->values()
            ->map(fn ($member) => $member->placement?->status === \App\Enums\PlacementStatus::CANCELLED
                ? 'Penempatan dibatalkan'
                : $member->status->label());
        $cancelledCount = $memberStatuses->filter(fn (string $status) => $status === 'Penempatan dibatalkan')->count();
        $allAcceptedCancelled = $cancelledCount > 0 && $cancelledCount === $application->accepted_count;

        return view('public.status', [
            'result' => [
                'tracking_code' => $application->tracking_code,
                'status' => $allAcceptedCancelled ? 'Penempatan dibatalkan' : $application->status->label(),
                'color' => $allAcceptedCancelled ? 'secondary' : $application->status->color(),
                'accepted_count' => $application->accepted_count - $cancelledCount,
                'cancelled_count' => $cancelledCount,
                'member_statuses' => $memberStatuses,
                'rejected_count' => $application->rejected_count,
                'letter_url' => $application->acceptanceLetter && ($cancelledCount === 0 || ! $application->acceptanceLetter->is_draft_stale)
                    ? URL::temporarySignedRoute('acceptance-letters.public-download', now()->addMinutes(10), ['letter' => $application->acceptanceLetter->id])
                    : null,
                'histories' => $application->histories->sortBy('created_at')->map(/** Expose status labels and timestamps in public history. */ fn ($history): array => [
                    'status' => $history->status->label(),
                    'created_at' => $history->created_at,
                ])->values(),
            ],
        ]);
    }

    /**
     * Validate an ordered date range, then return division groups and subdivision quota availability.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param SubdivisionQuotaService $quotas Source of quota and subdivision availability.
     * @return JsonResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function quotaOptions(Request $request, SubdivisionQuotaService $quotas): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        return response()->json([
            'groups' => $this->groupQuotaOptions($quotas->options($validated['start_date'], $validated['end_date'])),
        ]);
    }

    /**
     * Validate the certificate number and CAPTCHA, look up a verifiable status, and flash the public
     * verification result or a failed match.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function verifyCertificate(Request $request): RedirectResponse
    {
        $captcha = app(CaptchaService::class);
        $request->validate(['number' => ['required', 'string', 'max:100'], $captcha->fieldName() => $captcha->rules()]);
        $certificate = $this->verifiableCertificates()->where('number', $request->string('number')->toString())->first();

        return back()->withInput($request->only('number'))->with('cert', $this->certificateVerification($certificate) ?? ['valid' => false]);
    }

    /**
     * Render the public certificate number and CAPTCHA form.
     *
     * @return View
     */
    public function verifyCertificateForm(): View
    {
        return view('public.verify');
    }

    /**
     * Render the public result for the certificate verification code presented by the QR route.
     *
     * @param string $verification_code Public certificate verification code from the QR route.
     * @return View
     */
    public function verifyCertificateCode(string $verification_code): View
    {
        $certificate = $this->verifiableCertificates()->where('verification_code', $verification_code)->first();

        return view('public.verify-result', ['cert' => $this->certificateVerification($certificate)]);
    }

    /**
     * Build the draft, issued and revoked certificate query with organizational relations for public
     * verification.
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function verifiableCertificates(): \Illuminate\Database\Eloquent\Builder
    {
        return Certificate::query()->with('placement.subdivision.division')
            ->whereHas('placement', fn ($query) => $query->where('status', '!=', \App\Enums\PlacementStatus::CANCELLED))
            ->whereIn('status', [CertificateStatus::Draft, CertificateStatus::ISSUED, CertificateStatus::REVOKED]);
    }

    /**
     * Return no match for an absent record, disclose only unpublished status for a draft, or show issued
     * or revoked status with printed identity and placement details.
     *
     * @param Certificate|null $certificate Certificate selected for issuance, verification or download.
     * @return array|null
     */
    private function certificateVerification(?Certificate $certificate): ?array
    {
        if (! $certificate) {
            return null;
        }
        if ($certificate->status === CertificateStatus::Draft) {
            return ['status' => 'belum diterbitkan'];
        }

        return [
            'status' => $certificate->status === CertificateStatus::ISSUED ? 'sah' : 'dicabut',
            'name' => $certificate->printed_name,
            'number' => $certificate->number,
            'field' => $certificate->placement?->subdivision?->division?->name,
            'period' => $certificate->placement?->start_date?->translatedFormat('j M Y').' s.d. '.$certificate->placement?->end_date?->translatedFormat('j M Y'),
        ];
    }

    /**
     * Build division-name groups containing subdivision identifiers and displayed quota availability.
     *
     * @param iterable<Subdivision> $subdivisions Subdivisions annotated with applicable quota capacity and usage.
     * @return array<string, array<int, array{id:int, name:string, quota:int, filled:int, remaining:int, has_quota:bool}>>
     */
    private function groupQuotaOptions(iterable $subdivisions): array
    {
        $groups = [];

        foreach ($subdivisions as $subdivision) {
            $groups[$subdivision->division->name][] = [
                'id' => $subdivision->id,
                'name' => $subdivision->name,
                'quota' => (int) $subdivision->period_quota,
                'filled' => (int) $subdivision->period_filled,
                'remaining' => (int) $subdivision->period_remaining,
                'has_quota' => (bool) $subdivision->has_period_quota,
            ];
        }

        return $groups;
    }
}
