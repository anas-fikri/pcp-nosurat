<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Approver;
use App\Models\Organization;

class ApproverController extends Controller
{
    /**
     * Display a listing of approvers.
     */
    public function index()
    {
        $user = auth()->user();
        
        $approvers = Approver::with(['organization'])
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where(function($q) use ($user) {
                    $q->where('organization_id', $user->organization_id)
                      ->orWhereNull('organization_id');
                });
            })
            ->orderBy('hierarchy_level')
            ->get();

        return view('admin.approvers.index', compact('approvers'));
    }

    /**
     * Show the form for creating a new approver.
     */
    public function create()
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.approvers.create', compact('organizations'));
    }

    /**
     * Store a newly created approver.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'organization_id' => 'nullable|exists:organizations,id',
            'hierarchy_level' => 'required|integer|min:1',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'hierarchy_level.required' => 'Level hierarki wajib diisi.',
        ]);

        $validated['is_active'] = true;

        Approver::create($validated);

        return redirect()->route('admin.approvers.index')
            ->with('success', 'Approver berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified approver.
     */
    public function edit(Approver $approver)
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.approvers.edit', compact('approver', 'organizations'));
    }

    /**
     * Update the specified approver.
     */
    public function update(Request $request, Approver $approver)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'organization_id' => 'nullable|exists:organizations,id',
            'hierarchy_level' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $approver->update($validated);

        return redirect()->route('admin.approvers.index')
            ->with('success', 'Approver berhasil diperbarui.');
    }

    /**
     * Remove the specified approver.
     */
    public function destroy(Approver $approver)
    {
        $approver->delete();

        return redirect()->route('admin.approvers.index')
            ->with('success', 'Approver berhasil dihapus.');
    }
}
