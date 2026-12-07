<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UnlockEvaluationRequest;
use App\Models\Evaluation;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Shows SDMK evaluation records and handles audited unlocks through EvaluationPolicy and
 * EvaluationService.
 */
class EvaluationController extends Controller
{
    /**
     * List locked evaluations for SDMK with intern, supervisor and locker details, latest lock first.
     *
     * @return View
     */
    public function index(): View
    {
        return view('hr.evaluations', [
            'evaluations' => Evaluation::query()->locked()->with(['placement.intern.user', 'placement.supervisor.user', 'locker'])->latest('locked_at')->get(),
        ]);
    }

    /**
     * Authorize EvaluationPolicy unlock, delegate the audited unlock and redirect with confirmation.
     *
     * @param UnlockEvaluationRequest $request Validated unlock evaluation form request.
     * @param Evaluation $evaluation Locked evaluation selected for review or unlock.
     * @param EvaluationService $service Handler for scoring and evaluation lock transitions.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the delegated lookup cannot resolve a required record.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an explicit access or availability check fails.
     */
    public function unlock(UnlockEvaluationRequest $request, Evaluation $evaluation, EvaluationService $service): RedirectResponse
    {
        Gate::authorize('unlock', $evaluation);
        $service->unlock($request->user(), $evaluation, $request->validated('reason'));

        return back()->with('status', 'Penilaian dibuka kembali dan alasan tercatat di audit log.');
    }
}
