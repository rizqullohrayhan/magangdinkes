<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UploadLetterTemplateRequest;
use App\Models\AcceptanceLetter;
use App\Models\LetterTemplateVersion;
use App\Services\LetterTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Handles SDMK acceptance letter template listing, upload and default restoration. */
class LetterTemplateController extends Controller
{
    /**
     * Authorize letter management and show the active template and supported placeholders.
     *
     * @param LetterTemplateService $templates Versioned acceptance letter template service.
     * @return View
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function index(LetterTemplateService $templates): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.letter-templates', [
            'activePath' => $templates->activePath(),
            'versions' => LetterTemplateVersion::query()->latest('id')->paginate(15),
            'placeholders' => LetterTemplateService::PLACEHOLDERS,
        ]);
    }

    /**
     * Store and activate a validated template, then flash unknown placeholders reported by the template
     * service.
     *
     * @param UploadLetterTemplateRequest $request Validated upload letter template form request.
     * @param LetterTemplateService $templates Versioned acceptance letter template service.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function store(UploadLetterTemplateRequest $request, LetterTemplateService $templates): RedirectResponse
    {
        $version = $templates->upload($request->file('template'), $request->user()->id);

        return back()->with('status', 'Template baru diaktifkan.')->with('unknown_placeholders', $version->unknown_placeholders);
    }

    /**
     * Authorize letter management and restore the bundled template with an audit entry.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param LetterTemplateService $templates Versioned acceptance letter template service.
     * @return RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     */
    public function restore(Request $request, LetterTemplateService $templates): RedirectResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $templates->restoreDefault($request->user()->id);

        return back()->with('status', 'Template bawaan diaktifkan.');
    }
}
