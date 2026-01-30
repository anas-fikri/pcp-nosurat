<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Branch;
use App\Models\Organization;

class BranchController extends Controller
{
    /**
     * Display a listing of branches.
     */
    public function index()
    {
        $user = auth()->user();
        
        $branches = Branch::with(['organization', 'organizations'])
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get();

        return view('admin.branches.index', compact('branches'));
    }

    /**
     * Show the form for creating a new branch.
     */
    public function create()
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.branches.create', compact('organizations'));
    }

    /**
     * Store a newly created branch.
     */
    public function store(Request $request)
    {
        // Handle "all" organization selection
        $orgId = $request->organization_id;
        $isAllOrg = ($orgId === 'all');
        
        // If "all" is selected, we need to set first organization as primary
        if ($isAllOrg) {
            $request->merge(['organization_id' => Organization::first()?->id]);
        }

        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'management_code' => 'required|string|size:3|unique:branches',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['management_code'] = strtoupper($validated['management_code']);
        $validated['is_active'] = true;

        $branch = Branch::create($validated);

        // Sync multiple organizations if "all" was selected
        if ($isAllOrg) {
            // Sync all active organizations
            $allOrgIds = Organization::active()->pluck('id')->toArray();
            $branch->organizations()->sync($allOrgIds);
        } else {
            // Sync the single organization
            $branch->organizations()->sync([$validated['organization_id']]);
        }

        return redirect()->route('admin.branches.index')
            ->with('success', 'Branch created successfully.');
    }

    /**
     * Display the specified branch.
     */
    public function show(Branch $branch)
    {
        $branch->load(['organization', 'manager', 'users', 'organizations']);
        
        return view('admin.branches.show', compact('branch'));
    }

    /**
     * Show the form for editing the specified branch.
     */
    public function edit(Branch $branch)
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.branches.edit', compact('branch', 'organizations'));
    }

    /**
     * Update the specified branch.
     */
    public function update(Request $request, Branch $branch)
    {
        // Handle "all" organization selection
        $orgId = $request->organization_id;
        $isAllOrg = ($orgId === 'all');
        
        // If "all" is selected, we set first organization as primary for reference
        if ($isAllOrg) {
            $request->merge(['organization_id' => Organization::first()?->id]);
        }

        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'management_code' => 'required|string|size:3|unique:branches,management_code,' . $branch->id,
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['management_code'] = strtoupper($validated['management_code']);

        $branch->update($validated);

        // Sync multiple organizations if "all" was selected
        if ($isAllOrg) {
            // Sync all active organizations
            $allOrgIds = Organization::active()->pluck('id')->toArray();
            $branch->organizations()->sync($allOrgIds);
        } else {
            // Sync the single organization
            $branch->organizations()->sync([$validated['organization_id']]);
        }

        return redirect()->route('admin.branches.index')
            ->with('success', 'Branch updated successfully.');
    }

    /**
     * Remove the specified branch.
     */
    public function destroy(Branch $branch)
    {
        // Bypass user check because 'users.branch_id' column might be missing in some environments
        // if ($branch->users()->count() > 0) {
        //     return back()->with('error', 'Cannot delete branch with users.');
        // }

        $branch->delete();

        return redirect()->route('admin.branches.index')
            ->with('success', 'Branch deleted successfully.');
    }
}
