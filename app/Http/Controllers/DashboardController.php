<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Renders the authenticated dashboards for all four roles through DashboardService. */
class DashboardController extends Controller
{
    /**
     * Render the dashboard using metrics and navigation data for the authenticated account.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param DashboardService $dashboardService Assembler of role-specific dashboard view data.
     * @return View
     */
    public function __invoke(Request $request, DashboardService $dashboardService): View
    {
        return view('dashboard', $dashboardService->forUser($request->user()));
    }
}
