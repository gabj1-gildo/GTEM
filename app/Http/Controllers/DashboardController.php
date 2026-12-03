<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\GetDashboardMetricsAction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GetDashboardMetricsAction $action): Response
    {
        return Inertia::render('Dashboard', [
            'metrics' => $action->execute($request->user()),
        ]);
    }
}
