<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Organization;

class OrganizationController extends Controller
{
    /**
     * Display a listing of organizations.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Show all organizations for super admin OR admin without organization assigned
        $organizations = ($user->isSuperAdmin() || $user->isAdmin())
            ? Organization::withCount(['departments', 'branches', 'users'])->get()
            : Organization::where('id', $user->organization_id)
                ->withCount(['departments', 'branches', 'users'])
                ->get();

        return view('admin.organizations.index', compact('organizations'));
    }

    /**
     * Show the form for creating a new organization.
     */
    public function create()
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Only super admin can create organizations.');
        }

        return view('admin.organizations.create');
    }

    /**
     * Store a newly created organization.
     */
    public function store(Request $request)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Only super admin can create organizations.');
        }

        $validated = $request->validate([
            'code' => 'required|string|size:3|unique:organizations',
            'short_name' => 'required|string|max:100',
            'full_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email:rfc,dns|max:100',
            'management_code' => 'required|string|size:3|unique:organizations',
        ], [
            'code.required' => 'Kode organisasi wajib diisi.',
            'code.size' => 'Kode organisasi harus 3 karakter.',
            'code.unique' => 'Kode organisasi sudah digunakan.',
            'short_name.required' => 'Nama singkat wajib diisi.',
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'management_code.required' => 'Kode manajemen wajib diisi.',
            'management_code.size' => 'Kode manajemen harus 3 karakter.',
            'management_code.unique' => 'Kode manajemen sudah digunakan.',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['management_code'] = strtoupper($validated['management_code']);
        $validated['is_active'] = true;

        Organization::create($validated);

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organization created successfully.');
    }

    /**
     * Display the specified organization.
     */
    public function show(Organization $organization)
    {
        $this->authorizeOrganization($organization);
        
        $organization->load(['branches', 'users']);
        $units = \App\Models\Department::options([$organization->id]);
        
        return view('admin.organizations.show', compact('organization', 'units'));
    }

    /**
     * Show the form for editing the specified organization.
     */
    public function edit(Organization $organization)
    {
        $this->authorizeOrganization($organization);
        
        return view('admin.organizations.edit', compact('organization'));
    }

    /**
     * Update the specified organization.
     */
    public function update(Request $request, Organization $organization)
    {
        $this->authorizeOrganization($organization);

        $validated = $request->validate([
            'code' => 'required|string|size:3|unique:organizations,code,' . $organization->id,
            'short_name' => 'required|string|max:100',
            'full_name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);

        $organization->update($validated);

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organization updated successfully.');
    }

    /**
     * Remove the specified organization.
     */
    public function destroy(Organization $organization)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Only super admin can delete organizations.');
        }

        $organization->delete();

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organization deleted successfully.');
    }

    /**
     * Check if user can access this organization.
     */
    private function authorizeOrganization(Organization $organization): void
    {
        $user = auth()->user();
        
        if (!$user->isSuperAdmin() && $user->organization_id !== $organization->id) {
            abort(403, 'Access denied to this organization.');
        }
    }
}
