<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FinancialReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function dashboard(Request $request, FinancialReportService $reportService)
    {
        $entityId = $request->user()->entity_id;
        return response()->json([
            'financial_position' => $reportService->getFinancialPosition($entityId),
            'comprehensive_income' => $reportService->getComprehensiveIncome($entityId),
            'calk' => $reportService->getNotesCalk($entityId),
        ]);
    }

    public function trialBalance(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getTrialBalance(
            $request->user()->entity_id,
            $request->query('start_date'),
            $request->query('end_date')
        ));
    }

    public function comprehensiveIncome(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getComprehensiveIncome(
            $request->user()->entity_id,
            $request->query('start_date'),
            $request->query('end_date')
        ));
    }

    public function netAssetsChanges(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getNetAssetsChanges(
            $request->user()->entity_id,
            $request->query('start_date'),
            $request->query('end_date')
        ));
    }

    public function financialPosition(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getFinancialPosition(
            $request->user()->entity_id,
            $request->query('as_of_date')
        ));
    }

    public function cashFlow(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getCashFlow(
            $request->user()->entity_id,
            $request->query('start_date'),
            $request->query('end_date')
        ));
    }

    public function notesCalk(Request $request, FinancialReportService $reportService)
    {
        return response()->json($reportService->getNotesCalk(
            $request->user()->entity_id,
            $request->query('start_date'),
            $request->query('end_date')
        ));
    }
}