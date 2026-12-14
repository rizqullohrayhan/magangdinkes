<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\AssessmentFormPdfService;
use Illuminate\Http\Response;

/** Serve assessment forms through role and policy protected routes. */
class AssessmentFormController extends Controller
{
    /**
     * Delegate rendering after route authorization.
     *
     * @param Evaluation $evaluation Authorized locked result.
     * @param AssessmentFormPdfService $forms PDF renderer.
     * @return Response Download attachment.
     */
    public function __invoke(Evaluation $evaluation, AssessmentFormPdfService $forms): Response
    {
        return $forms->download($evaluation);
    }
}
