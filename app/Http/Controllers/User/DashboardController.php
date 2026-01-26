<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the user dashboard.
     */
    public function index()
    {
        $user = Auth::user();

        // Build base query for regular users (filter by department)
        // Only Super Admin sees all, Admin & regular users see only their department
        $baseQuery = \App\Models\Letter::query();
        
        if (!$user->isSuperAdmin()) {
            // Admin & Regular users: filter by their department
            $baseQuery->where(function($q) use ($user) {
                $q->where('department_id', $user->department_id)
                  ->orWhere('departemen', $user->department?->name ?? $user->departemen);
            });
        }

        // Get stats
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'this_month' => (clone $baseQuery)->whereMonth('letter_date', now()->month)
                ->whereYear('letter_date', now()->year)
                ->count(),
            'my_letters' => $user->isSuperAdmin() 
                ? \App\Models\Letter::count() // Superadmin: total keseluruhan surat
                : (clone $baseQuery)->count(), // User biasa: surat departemen mereka
        ];
        
        // Get monthly stats
        $monthlyStats = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyStats[] = (clone $baseQuery)->whereMonth('letter_date', $i)
                ->whereYear('letter_date', now()->year)
                ->count();
        }
        
        // Get letter type distribution
        $letterTypeStats = \App\Models\LetterType::withCount(['letters' => function($q) use ($user) {
                if (!$user->isSuperAdmin()) {
                    $q->where(function($subQ) use ($user) {
                        $subQ->where('department_id', $user->department_id)
                             ->orWhere('departemen', $user->department?->name ?? $user->departemen);
                    });
                }
            }])
            ->orderBy('letters_count', 'desc')
            ->limit(6)
            ->get()
            ->map(function($type, $index) {
                $colors = ['#667eea', '#38ef7d', '#f5576c', '#4facfe', '#f093fb', '#11998e'];
                return [
                    'name' => $type->code, // Use code (e.g. SP, SKP) for chart labels
                    'count' => $type->letters_count,
                    'color' => $colors[$index % count($colors)],
                ];
            })
            ->toArray();
        
        // Get recent letters with relationships
        $recentLetters = (clone $baseQuery)->with(['letterType', 'fromUser'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        return view('user.dashboard', compact(
            'stats',
            'monthlyStats',
            'letterTypeStats',
            'recentLetters'
        ));
    }
}
