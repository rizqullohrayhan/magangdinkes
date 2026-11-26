<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UnlockEvaluationRequest;
use App\Models\Evaluation;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(): View
    {
        return view('hr.evaluations', [
            'evaluations' => Evaluation::query()->locked()->with(['placement.intern.user', 'placement.supervisor.user', 'locker'])->latest('locked_at')->paginate(20),
        ]);
    }

    public function unlock(UnlockEvaluationRequest $request, Evaluation $evaluation, EvaluationService $service): RedirectResponse
    {
        Gate::authorize('unlock', $evaluation);
        $service->unlock($request->user(), $evaluation, $request->validated('reason'));

        return back()->with('status', 'Penilaian dibuka kembali dan alasan tercatat di audit log.');
    }
}
