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
        
        // Get stats from legacy nosurat table
        $stats = [
            'total' => DB::table('nosurat')->count(),
            'this_month' => DB::table('nosurat')
                ->whereMonth('letter_date', now()->month)
                ->whereYear('letter_date', now()->year)
                ->count(),
            'pending' => DB::table('nosurat')->where('status', 'non active')->count(),
            'approved' => DB::table('nosurat')->where('status', 'active')->count(),
        ];
        
        // Get monthly stats for current year from legacy table
        $monthlyStats = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyStats[] = DB::table('nosurat')
                ->whereMonth('letter_date', $i)
                ->whereYear('letter_date', now()->year)
                ->count();
        }
        
        // Get letter type distribution from legacy table
        $letterTypeStats = DB::table('nosurat')
            ->select('jenis', DB::raw('count(*) as count'))
            ->groupBy('jenis')
            ->orderBy('count', 'desc')
            ->limit(6)
            ->get()
            ->map(function($item, $index) {
                $colors = ['#667eea', '#38ef7d', '#f5576c', '#4facfe', '#f093fb', '#11998e'];
                return [
                    'name' => $item->jenis,
                    'count' => $item->count,
                    'color' => $colors[$index % count($colors)],
                ];
            })
            ->toArray();
        
        // Get recent letters from legacy table
        $recentLetters = DB::table('nosurat')
            ->orderBy('letter_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get()
            ->map(function($item) {
                return (object)[
                    'id' => $item->id ?? 0,
                    'letter_number' => $item->number ?? '-',
                    'subject' => $item->subject ?? '-',
                    'status' => $item->status === 'active' ? 'approved' : 'pending',
                    'created_at' => $item->letter_date ? \Carbon\Carbon::parse($item->letter_date) : null,
                    'letterType' => (object)[
                        'code' => $item->jenis ?? '-',
                        'color' => '#667eea',
                    ],
                    'creator' => (object)[
                        'name' => $item->dari ?? 'N/A',
                    ],
                ];
            });
        
        return view('user.dashboard', compact(
            'stats',
            'monthlyStats',
            'letterTypeStats',
            'recentLetters'
        ));
    }
}
