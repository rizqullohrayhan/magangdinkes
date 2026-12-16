<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\LogbookDocxService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Serve placement logbooks after the shared evaluation download policy passes. */
class LogbookController extends Controller
{
    /**
     * Delegate generation to the Word service.
     *
     * @param Evaluation $evaluation Authorized, locked evaluation.
     * @param LogbookDocxService $service Document generator.
     * @return BinaryFileResponse Temporary attachment.
     * @throws \Illuminate\Validation\ValidationException When there are no approved logs.
     */
    public function __invoke(Evaluation $evaluation, LogbookDocxService $service): BinaryFileResponse
    {
        return $service->download($evaluation);
    }
}
