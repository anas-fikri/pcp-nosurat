<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Organization;
use App\Models\Department;
use App\Models\Branch;
use App\Models\User;
use App\Models\Letter;

class DashboardController extends Controller
{
    /**
     * Display admin dashboard.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Get statistics based on user role
        if ($user->isSuperAdmin()) {
            $stats = [
                'organizations' => Organization::count(),
                'departments' => Department::count(),
                'branches' => Branch::count(),
                'users' => User::count(),
                'letters' => DB::table('nosurat')->count(),
            ];
        } else {
            $orgId = $user->organization_id;
            $stats = [
                'organizations' => 1,
                'departments' => Department::where('organization_id', $orgId)->count(),
                'branches' => Branch::where('organization_id', $orgId)->count(),
                'users' => User::where('organization_id', $orgId)->count(),
                'letters' => DB::table('nosurat')->count(),
            ];
        }

        // Get letter count per department (join with departments table)
        $departmentLetterStats = DB::table('nosurat')
            ->leftJoin('departments', 'nosurat.department_id', '=', 'departments.id')
            ->select(
                DB::raw('COALESCE(departments.name, nosurat.departemen, "Tidak diketahui") as departemen'),
                DB::raw('count(*) as count')
            )
            ->groupBy('departments.name', 'nosurat.departemen')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'departmentLetterStats'));
    }
}
