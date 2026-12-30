<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\Department;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ReportService
{
    /**
     * Get letter statistics per department.
     */
    public function getDepartmentLetterStats(
        int $organizationId, 
        ?array $unitIds = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $query = Letter::query()
            ->select([
                'department_id',
                DB::raw('COUNT(*) as total_letters'),
                DB::raw('SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END) as draft_count'),
                DB::raw('SUM(CASE WHEN status = "submitted" THEN 1 ELSE 0 END) as submitted_count'),
                DB::raw('SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END) as approved_count'),
                DB::raw('SUM(CASE WHEN status = "signed" THEN 1 ELSE 0 END) as signed_count'),
                DB::raw('SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected_count'),
            ])
            ->where('organization_id', $organizationId)
            ->groupBy('department_id');

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $stats = $query->get();

        // Attach department names
        $departmentIds = $stats->pluck('department_id')->filter();
        $departments = Department::withTrashed()->with('parent.parent')->whereIn('id', $departmentIds)
            ->get()
            ->mapWithKeys(fn (Department $unit) => [$unit->id => $unit->full_path]);

        return $stats->map(function ($stat) use ($departments) {
            $stat->department_name = $departments[$stat->department_id] ?? 'Unknown';
            return $stat;
        });
    }

    /**
     * Get letter statistics per organization.
     */
    public function getOrganizationLetterStats(
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $query = Letter::query()
            ->select([
                'organization_id',
                DB::raw('COUNT(*) as total_letters'),
                DB::raw('SUM(CASE WHEN status = "signed" THEN 1 ELSE 0 END) as completed_count'),
                DB::raw('SUM(CASE WHEN status IN ("draft", "submitted", "approved") THEN 1 ELSE 0 END) as in_progress_count'),
            ])
            ->groupBy('organization_id');

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $stats = $query->get();

        // Attach organization names
        $orgIds = $stats->pluck('organization_id')->filter();
        $organizations = Organization::whereIn('id', $orgIds)
            ->pluck('short_name', 'id');

        return $stats->map(function ($stat) use ($organizations) {
            $stat->organization_name = $organizations[$stat->organization_id] ?? 'Unknown';
            return $stat;
        });
    }

    /**
     * Get monthly letter trend.
     */
    public function getMonthlyTrend(
        int $organizationId,
        ?string $startDate = null,
        ?string $endDate = null,
        ?array $unitIds = null
    ): Collection {
        $query = Letter::query()
            ->select([
                DB::raw('MONTH(created_at) as month'),
                DB::raw('COUNT(*) as total'),
            ])
            ->where('organization_id', $organizationId)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->orderBy('month');

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        if ($startDate && $endDate) {
            // whereDate supaya surat di hari terakhir ikut terhitung
            $query->whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate);
        } else {
            // Default to current year if no date range specified
            $query->whereYear('created_at', Carbon::now()->year);
        }

        return $query->get()->keyBy('month');
    }

    /**
     * Get letter type distribution.
     */
    public function getLetterTypeDistribution(
        int $organizationId,
        ?string $startDate = null,
        ?string $endDate = null,
        ?array $unitIds = null
    ): Collection {
        $query = Letter::query()
            ->select([
                'letter_type_id',
                DB::raw('COUNT(*) as count'),
            ])
            ->where('organization_id', $organizationId)
            ->groupBy('letter_type_id');

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return $query->with('letterType:id,name,code')->get();
    }

    /**
     * Get top users by letter count.
     */
    public function getTopUsersByLetterCount(
        int $organizationId,
        int $limit = 10,
        ?string $startDate = null,
        ?string $endDate = null,
        ?array $unitIds = null
    ): Collection {
        $query = Letter::query()
            ->select([
                'from_user_id',
                DB::raw('COUNT(*) as letter_count'),
            ])
            ->where('organization_id', $organizationId)
            ->groupBy('from_user_id')
            ->orderByDesc('letter_count')
            ->limit($limit);

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return $query->with('fromUser:id,name,username')->get();
    }

    /**
     * Export letters to array format (for Excel/CSV).
     */
    public function exportToArray(
        int $organizationId,
        ?array $unitIds = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $query = Letter::query()
            ->with(['department.parent.parent', 'letterType:id,name,code', 'fromUser:id,name'])
            ->where('organization_id', $organizationId);

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return $query->orderByDesc('created_at')->get()->map(function ($letter) {
            return [
                'Nomor Surat' => $letter->number,
                'Tanggal' => $letter->letter_date?->format('d/m/Y'),
                'Perihal' => $letter->subject,
                'Tipe Surat' => $letter->letterType?->name,
                'Departemen' => $letter->department?->full_path,
                'Pembuat' => $letter->fromUser?->name,
                'Status' => ucfirst($letter->status),
                'Dibuat' => $letter->created_at?->format('d/m/Y H:i'),
            ];
        })->toArray();
    }

    /**
     * Generate summary report data.
     */
    public function getSummaryReport(
        int $organizationId,
        ?string $startDate = null,
        ?string $endDate = null,
        ?array $unitIds = null
    ): array {
        $query = Letter::query()->where('organization_id', $organizationId);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        if ($unitIds !== null) {
            $query->whereIn('department_id', $unitIds);
        }

        $letters = $query->get();

        // Get this month count
        $thisMonthQuery = Letter::query()
            ->where('organization_id', $organizationId)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year);
            
        if ($unitIds !== null) {
            $thisMonthQuery->whereIn('department_id', $unitIds);
        }
        
        $thisMonthCount = $thisMonthQuery->count();

        return [
            'total' => $letters->count(),
            'this_month' => $thisMonthCount,
            'by_status' => [
                'draft' => $letters->where('status', 'draft')->count(),
                'submitted' => $letters->where('status', 'submitted')->count(),
                'approved' => $letters->where('status', 'approved')->count(),
                'signed' => $letters->where('status', 'signed')->count(),
                'rejected' => $letters->where('status', 'rejected')->count(),
            ],
            'completion_rate' => $letters->count() > 0 
                ? round($letters->where('status', 'signed')->count() / $letters->count() * 100, 1) 
                : 0,
            'period' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
        ];
    }
}
