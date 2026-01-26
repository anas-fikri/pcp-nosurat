<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ReportService;
use App\Services\ExcelExportService;
use App\Models\Department;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    protected ReportService $reportService;
    protected ExcelExportService $excelService;

    public function __construct(ReportService $reportService, ExcelExportService $excelService)
    {
        $this->reportService = $reportService;
        $this->excelService = $excelService;
    }

    /**
     * Display the reports dashboard.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $organizationId = $user->organization_id;

        // Get date range from request or use defaults
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $departmentId = $request->get('department_id');

        // For admin (non-super admin), force filter to their department only
        if (!$user->isSuperAdmin() && !$departmentId) {
            $departmentId = $user->department_id;
        }

        // Get stats
        $summary = $this->reportService->getSummaryReport($organizationId, $startDate, $endDate, $departmentId);
        $departmentStats = $this->reportService->getDepartmentLetterStats($organizationId, $departmentId, $startDate, $endDate);
        $monthlyTrend = $this->reportService->getMonthlyTrend($organizationId, $startDate, $endDate, $departmentId);
        $letterTypeDistribution = $this->reportService->getLetterTypeDistribution($organizationId, $startDate, $endDate, $departmentId);
        $topUsers = $this->reportService->getTopUsersByLetterCount($organizationId, 5, $startDate, $endDate, $departmentId);

        // Get departments for filter
        $departments = Department::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.reports.index', compact(
            'summary',
            'departmentStats',
            'monthlyTrend',
            'letterTypeDistribution',
            'topUsers',
            'departments',
            'startDate',
            'endDate',
            'departmentId'
        ));
    }

    /**
     * Export report data to Excel.
     */
    public function export(Request $request)
    {
        $user = auth()->user();
        $organizationId = $user->organization_id;

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $departmentId = $request->get('department_id');

        // Generate beautiful Excel
        $spreadsheet = $this->excelService->exportLetters(
            $organizationId,
            $departmentId,
            $startDate,
            $endDate
        );

        // Create response
        $filename = 'laporan-surat-' . now()->format('Y-m-d') . '.xlsx';
        
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}

