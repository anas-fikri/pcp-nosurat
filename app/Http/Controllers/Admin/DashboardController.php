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
            // Super Admin: Full access to all data
            $stats = [
                'organizations' => Organization::count(),
                'departments' => Department::count(),
                'branches' => Branch::count(),
                'users' => User::count(),
                'letters' => Letter::count(),
            ];
            
            // Get letter count per department (all departments)
            $departmentLetterStats = Letter::leftJoin('departments', 'nosurat.department_id', '=', 'departments.id')
                ->select(
                    DB::raw('COALESCE(departments.name, nosurat.departemen, "Tidak diketahui") as departemen'),
                    DB::raw('count(*) as count')
                )
                ->groupBy('departments.name', 'nosurat.departemen')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get();
        } else {
            // Admin: Limited to their department data only
            $deptId = $user->department_id;
            $deptName = $user->department?->name;
            
            $stats = [
                'organizations' => 1, // Only their organization
                'departments' => 1, // Only their department
                'branches' => Branch::where('organization_id', $user->organization_id)->count(),
                'users' => User::where('department_id', $deptId)->count(),
                'letters' => Letter::where(function($q) use ($deptId, $deptName) {
                    $q->where('department_id', $deptId)
                      ->orWhere('departemen', $deptName);
                })->count(),
            ];
            
            // Get letter count for their department only
            $departmentLetterStats = Letter::leftJoin('departments', 'nosurat.department_id', '=', 'departments.id')
                ->select(
                    DB::raw('COALESCE(departments.name, nosurat.departemen, "Tidak diketahui") as departemen'),
                    DB::raw('count(*) as count')
                )
                ->where(function($q) use ($deptId, $deptName) {
                    $q->where('nosurat.department_id', $deptId)
                      ->orWhere('nosurat.departemen', $deptName);
                })
                ->groupBy('departments.name', 'nosurat.departemen')
                ->orderBy('count', 'desc')
                ->limit(10)
                ->get();
        }

        return view('admin.dashboard', compact('stats', 'departmentLetterStats'));
    }
}
