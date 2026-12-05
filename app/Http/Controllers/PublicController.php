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

class PublicController extends Controller
{
    public function landing(SubdivisionQuotaService $quotas): View
    {
        $today = now()->toDateString();

        return view('public.landing', [
            'activeInterns' => Placement::query()->active()->count(),
            'issuedCertificates' => Certificate::query()->where('status', CertificateStatus::ISSUED)->count(),
            'fields' => $this->groupQuotaOptions($quotas->options($today, $today)),
        ]);
    }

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

    public function statusForm(): View
    {
        return view('public.status', ['result' => null]);
    }

    public function apply(StoreApplicationRequest $request, ApplicationWorkflowService $workflow): RedirectResponse
    {
        $application = $workflow->submit($request->validated(), $request->file('cover_letter'));

        return redirect()->route('status')
            ->with('tracking_code', $application->tracking_code)
            ->with('status', 'Pengajuan berhasil dikirim. Simpan kode pelacakan Anda.');
    }

    public function status(LookupApplicationRequest $request): View
    {
        $application = Application::query()
            ->where('tracking_code', $request->validated('tracking_code'))
            ->with(['histories', 'acceptanceLetter' => fn ($letter) => $letter->where('status', LetterStatus::ISSUED)])
            ->withCount([
                'members as accepted_count' => fn ($query) => $query->where('status', ApplicationStatus::ACCEPTED),
                'members as rejected_count' => fn ($query) => $query->where('status', ApplicationStatus::REJECTED),
            ])
            ->first();

        if ($application === null) {
            return view('public.status', ['result' => null, 'notFound' => true]);
        }

        return view('public.status', [
            'result' => [
                'tracking_code' => $application->tracking_code,
                'status' => $application->status->label(),
                'color' => $application->status->color(),
                'accepted_count' => $application->accepted_count,
                'rejected_count' => $application->rejected_count,
                'letter_url' => $application->acceptanceLetter
                    ? URL::temporarySignedRoute('acceptance-letters.public-download', now()->addMinutes(10), ['letter' => $application->acceptanceLetter->id])
                    : null,
                'histories' => $application->histories->sortBy('created_at')->map(fn ($history): array => [
                    'status' => $history->status->label(),
                    'created_at' => $history->created_at,
                ])->values(),
            ],
        ]);
    }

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

    public function verifyCertificate(Request $request): RedirectResponse
    {
        $captcha = app(CaptchaService::class);
        $request->validate(['number' => ['required', 'string', 'max:100'], $captcha->fieldName() => $captcha->rules()]);
        $certificate = $this->verifiableCertificates()->where('number', $request->string('number')->toString())->first();

        return back()->withInput($request->only('number'))->with('cert', $this->certificateVerification($certificate) ?? ['valid' => false]);
    }

    public function verifyCertificateForm(): View
    {
        return view('public.verify');
    }

    public function verifyCertificateCode(string $verification_code): View
    {
        $certificate = $this->verifiableCertificates()->where('verification_code', $verification_code)->first();

        return view('public.verify-result', ['cert' => $this->certificateVerification($certificate)]);
    }

    private function verifiableCertificates(): \Illuminate\Database\Eloquent\Builder
    {
        return Certificate::query()->with('placement.subdivision.division')
            ->whereIn('status', [CertificateStatus::Draft, CertificateStatus::ISSUED, CertificateStatus::REVOKED]);
    }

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

    /** @param iterable<Subdivision> $subdivisions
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
