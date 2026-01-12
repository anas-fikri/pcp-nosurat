<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Position;
use App\Models\Organization;
use App\Models\Department;

class PositionController extends Controller
{
    /**
     * Display a listing of positions.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        $query = Position::with(['organization', 'department'])
            ->withCount('users');
        
        // Filter by organization for non-super admins
        if (!$user->isSuperAdmin()) {
            $query->where('organization_id', $user->organization_id);
        }
        
        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }
        
        // Department filter
        if ($request->filled('department')) {
            $query->where('department_id', $request->department);
        }
        
        // Status filter
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }
        
        $positions = $query->orderBy('hierarchy_level')->orderBy('name')->get();
        
        // Get departments for filter dropdown
        $departments = Department::where('organization_id', $user->organization_id ?? null)
            ->orWhereNull('organization_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        
        // Stats
        $stats = [
            'total' => Position::when(!$user->isSuperAdmin(), fn($q) => $q->where('organization_id', $user->organization_id))->count(),
            'active' => Position::when(!$user->isSuperAdmin(), fn($q) => $q->where('organization_id', $user->organization_id))->where('is_active', true)->count(),
            'executive' => Position::when(!$user->isSuperAdmin(), fn($q) => $q->where('organization_id', $user->organization_id))->where('hierarchy_level', '<=', 3)->count(),
        ];

        return view('admin.positions.index', compact('positions', 'departments', 'stats'));
    }

    /**
     * Store a newly created position.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10',
            'name' => 'required|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'hierarchy_level' => 'required|integer|min:1|max:10',
            'description' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();
        $validated['organization_id'] = $user->organization_id;
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = true;

        Position::create($validated);

        return redirect()->route('admin.positions.index')
            ->with('success', 'Jabatan berhasil ditambahkan.');
    }

    /**
     * Show position data for editing (AJAX).
     */
    public function edit(Position $position)
    {
        $this->authorizePosition($position);
        
        return response()->json([
            'success' => true,
            'position' => $position
        ]);
    }

    /**
     * Update the specified position.
     */
    public function update(Request $request, Position $position)
    {
        $this->authorizePosition($position);

        $validated = $request->validate([
            'code' => 'required|string|max:10',
            'name' => 'required|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'hierarchy_level' => 'required|integer|min:1|max:10',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->has('is_active');

        $position->update($validated);

        return redirect()->route('admin.positions.index')
            ->with('success', 'Jabatan berhasil diperbarui.');
    }

    /**
     * Remove the specified position.
     */
    public function destroy(Position $position)
    {
        $this->authorizePosition($position);

        // Check if position has users
        if ($position->users()->count() > 0) {
            return redirect()->route('admin.positions.index')
                ->with('error', 'Tidak dapat menghapus jabatan yang masih memiliki user.');
        }

        $position->delete();

        return redirect()->route('admin.positions.index')
            ->with('success', 'Jabatan berhasil dihapus.');
    }

    /**
     * Check if user can access this position.
     */
    private function authorizePosition(Position $position): void
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin() && $position->organization_id !== $user->organization_id) {
            abort(403, 'Akses ditolak untuk jabatan ini.');
        }
    }
}
