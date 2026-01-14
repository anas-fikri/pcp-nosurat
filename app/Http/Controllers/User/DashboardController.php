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

        // Get stats
        $stats = [
            'total' => \App\Models\Letter::count(),
            'this_month' => \App\Models\Letter::whereMonth('letter_date', now()->month)
                ->whereYear('letter_date', now()->year)
                ->count(),
            'active' => \App\Models\Letter::where('status', 'active')->count(),
        ];
        
        // Get monthly stats
        $monthlyStats = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyStats[] = \App\Models\Letter::whereMonth('letter_date', $i)
                ->whereYear('letter_date', now()->year)
                ->count();
        }
        
        // Get letter type distribution
        $letterTypeStats = \App\Models\LetterType::withCount('letters')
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
        $recentLetters = \App\Models\Letter::with(['letterType', 'fromUser'])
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
