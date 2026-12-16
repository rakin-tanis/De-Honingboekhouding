<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, ReportService $reportService): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'digits:4'],
        ]);

        $year = isset($validated['year']) ? (int) $validated['year'] : $reportService->latestYear();

        if ($year === null) {
            return response()->json([
                'year' => null,
                'available_years' => [],
                'yield_per_apiary_per_year' => [],
                'top_colonies' => [],
                'members_without_harvests' => [],
            ]);
        }

        return response()->json([
            'year' => $year,
            'available_years' => $reportService->availableYears(),
            'yield_per_apiary_per_year' => $reportService->getTotalHarvestWeightPerApiaryPerYear(),
            'top_colonies' => $reportService->getTopColonies($year),
            'members_without_harvests' => $reportService->getMembersWithoutHarvests($year),
        ]);
    }
}
