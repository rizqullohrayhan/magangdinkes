<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ChangeEmailRequest;
use App\Http\Requests\LookupRequest;
use App\Models\AuditLog;
use App\Models\EmailChangeRequest;
use App\Models\User;
use App\Services\EmailChangeService;
use App\Services\SelectLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Serve authenticated account controls and signed public challenges. */
class EmailChangeController extends Controller
{
    /**
     * Submit a verified self-service or SDMK request without changing login.
     *
     * @param  ChangeEmailRequest  $request
     * @param  EmailChangeService  $service
     * @param  ?User  $account
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(ChangeEmailRequest $request, EmailChangeService $service, ?User $account = null): RedirectResponse
    {
        $service->start($request->user(), $account ?? $request->user(), $request->validated('new_email'), $request->validated('reason'));

        return back()->with('status', 'Tautan konfirmasi dikirim ke email baru.');
    }

    /**
     * Restrict pending actions to their owner.
     *
     * @param  Request  $request
     * @param  EmailChangeService  $service
     * @param  EmailChangeRequest  $change
     * @param  string  $operation
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function pending(Request $request, EmailChangeService $service, EmailChangeRequest $change, string $operation): RedirectResponse
    {
        abort_unless($change->user_id === $request->user()->id, 403);
        if ($operation === 'cancel') {
            $service->withdraw($request->user(), $change->id);
        } else {
            $service->start($request->user(), $request->user(), $change->new_email, resend: $change->id);
        }

        return back()->with('status', $operation === 'cancel' ? 'Permintaan dibatalkan.' : 'Tautan baru dikirim.');
    }

    /**
     * GET previews only. POST consumes the signed challenge and clears the owner's local session.
     *
     * @param  Request  $request
     * @param  int  $change
     * @param  string  $action
     * @param  EmailChangeService  $service
     * @return Response
     */
    public function link(Request $request, int $change, string $action, EmailChangeService $service): Response
    {
        $item = EmailChangeRequest::find($change);
        $message = null;
        $student = false;
        $status = 200;
        if (! $request->hasValidSignature() || ! $item || ($request->isMethod('post') && ! is_string($request->post('token')))) {
            $message = 'Tautan tidak valid atau kedaluwarsa.';
            $status = 403;
        } elseif ($item->cancelled_at || $item->reverted_at || ($action === 'revert' ? ! $item->confirmed_at : ($item->confirmed_at || $item->expires_at->isPast()))) {
            $message = 'Tautan kedaluwarsa, dibatalkan, atau sudah digunakan.';
        } else {
            $owner = User::find($item->user_id);
            $student = $action === 'confirm' && $item->initiated_by !== $item->user_id && $owner?->role === UserRole::INTERN;
            if ($request->isMethod('post')) {
                $message = $service->redeem($item, $action, $request->post('token'), is_string($request->student_number) ? trim($request->student_number) : null);
                if (Auth::id() === $item->user_id && $owner && $owner->fresh()?->email !== $owner->email) {
                    Auth::logoutCurrentDevice();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            }
        }

        return response()->view('public.email-change', compact('message', 'student', 'action'), $status, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    /**
     * Search only accounts eligible for SDMK assistance.
     *
     * @param  LookupRequest  $request
     * @param  SelectLookupService  $lookup
     * @return JsonResponse
     */
    public function lookup(LookupRequest $request, SelectLookupService $lookup): JsonResponse
    {
        return $lookup->results($request, User::whereIn('role', ['intern', 'supervisor']), 'id', 'name', ['email'], fn ($row) => $row->text.' — '.$row->email);
    }

    /**
     * Display immutable audit entries and optional account detail to SDMK.
     *
     * @param  Request  $request
     * @return View
     */
    public function history(Request $request): View
    {
        $account = null;
        if ($request->filled('account')) {
            $account = User::findOrFail($request->integer('account'));
            Gate::authorize('assistEmail', $account);
        }
        $events = AuditLog::where('table_name', 'email_change_requests')->latest('id')->get();

        return view('hr.email-history',compact('account','events'));
    }
}
