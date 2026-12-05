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

class LetterTemplateController extends Controller
{
    public function index(LetterTemplateService $templates): View
    {
        Gate::authorize('manage', AcceptanceLetter::class);

        return view('hr.letter-templates', [
            'activePath' => $templates->activePath(),
            'versions' => LetterTemplateVersion::query()->latest('id')->paginate(15),
            'placeholders' => LetterTemplateService::PLACEHOLDERS,
        ]);
    }

    public function store(UploadLetterTemplateRequest $request, LetterTemplateService $templates): RedirectResponse
    {
        $version = $templates->upload($request->file('template'), $request->user()->id);

        return back()->with('status', 'Template baru diaktifkan.')->with('unknown_placeholders', $version->unknown_placeholders);
    }

    public function restore(Request $request, LetterTemplateService $templates): RedirectResponse
    {
        Gate::authorize('manage', AcceptanceLetter::class);
        $templates->restoreDefault($request->user()->id);

        return back()->with('status', 'Template bawaan diaktifkan.');
    }
}
