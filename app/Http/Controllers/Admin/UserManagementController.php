<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Organization;
use App\Models\Department;
use App\Models\Branch;
use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::with(['organization', 'department.parent.parent', 'position', 'organizations']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by Role
        if ($request->filled('role')) {
            if ($request->role === 'super_admin') {
                $query->where('is_super_admin', true);
            } elseif ($request->role === 'admin') {
                $query->where('is_admin', true)->where('is_super_admin', false);
            } elseif ($request->role === 'user') {
                $query->where('is_admin', false)->where('is_super_admin', false);
            }
        }

        $users = $query->paginate(15)->withQueryString();

        // Data for modals
        $organizations = Organization::where('is_active', true)->get();
        $departments = Department::options($organizations->pluck('id')->all());
        $branches = Branch::where('is_active', true)->get();
        $positions = Position::where('is_active', true)->get();

        return view('admin.users.index', compact('users', 'organizations', 'departments', 'branches', 'positions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Handle "all" organization selection
        $orgId = $request->organization_id;
        $isAllOrg = ($orgId === 'all');
        
        // If "all" is selected, we need to set first organization as primary
        if ($isAllOrg) {
            $request->merge(['organization_id' => Organization::first()?->id, 'all_organizations' => true]);
        }

        $validated = $request->validate([
            'username' => 'required|string|max:50|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:6',
            'role' => 'required|in:user,admin,super_admin',
            'organization_id' => 'required|exists:organizations,id',
            'organization_ids' => 'nullable|array',
            'organization_ids.*' => 'exists:organizations,id',
            'department_id' => ['nullable', $this->unitInOrganization($request)],
            'position_id' => 'nullable|exists:positions,id',
        ]);

        // Prevent admin from creating super_admin role
        if ($validated['role'] === 'super_admin' && !auth()->user()->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Hanya Super Admin yang dapat membuat user dengan role Super Admin.'])
                        ->withInput();
        }

        $createData = [
            'username' => $validated['username'],
            'email' => $validated['email'],
            'name' => $validated['name'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'organization_id' => $validated['organization_id'],
            'department_id' => $validated['department_id'] ?? null,
            'position_id' => $validated['position_id'] ?? null,
        ];

        // Handle Role
        switch ($validated['role']) {
            case 'super_admin':
                $createData['is_super_admin'] = true;
                $createData['is_admin'] = true;
                break;
            case 'admin':
                $createData['is_super_admin'] = false;
                $createData['is_admin'] = true;
                break;
            case 'user':
            default:
                $createData['is_super_admin'] = false;
                $createData['is_admin'] = false;
                break;
        }

        $user = User::create($createData);

        // Sync multiple organizations if "all" was selected or organization_ids provided
        if ($isAllOrg) {
            // Sync all active organizations
            $allOrgIds = Organization::where('is_active', true)->pluck('id')->toArray();
            $user->organizations()->sync($allOrgIds);
        } elseif (!empty($validated['organization_ids'])) {
            $user->organizations()->sync($validated['organization_ids']);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "User {$validated['name']} berhasil ditambahkan.");
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $this->authorizeTarget($user);

        // Handle "all" organization selection
        $orgId = $request->organization_id;
        $isAllOrg = ($orgId === 'all');
        
        // If "all" is selected, we set first organization as primary for reference
        if ($isAllOrg) {
            $request->merge(['organization_id' => Organization::first()?->id, 'all_organizations' => true]);
        }

        $validated = $request->validate([
            'role' => 'required|in:user,admin,super_admin',
            'is_active' => 'boolean',
            'organization_id' => 'nullable|exists:organizations,id',
            'organization_ids' => 'nullable|array',
            'organization_ids.*' => 'exists:organizations,id',
            'department_id' => ['nullable', $this->unitInOrganization($request)],
            'position_id' => 'nullable|exists:positions,id',
            'password' => 'nullable|string|min:6',
        ]);

        // Prevent admin from setting super_admin role
        if ($validated['role'] === 'super_admin' && !auth()->user()->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Hanya Super Admin yang dapat mengubah role menjadi Super Admin.'])
                        ->withInput();
        }

        $updateData = [
            'is_active' => $request->boolean('is_active'),
            'organization_id' => $validated['organization_id'] ?? $user->organization_id,
            'department_id' => $validated['department_id'] ?? null,
            'position_id' => $validated['position_id'] ?? null,
        ];

        // Handle Role
        switch ($validated['role']) {
            case 'super_admin':
                $updateData['is_super_admin'] = true;
                $updateData['is_admin'] = true; // Super admin implies admin
                break;
            case 'admin':
                $updateData['is_super_admin'] = false;
                $updateData['is_admin'] = true;
                break;
            case 'user':
            default:
                $updateData['is_super_admin'] = false;
                $updateData['is_admin'] = false;
                break;
        }

        // Handle Password Reset
        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        // Sync multiple organizations if "all" was selected or organization_ids provided
        if ($isAllOrg) {
            // Sync all active organizations
            $allOrgIds = Organization::where('is_active', true)->pluck('id')->toArray();
            $user->organizations()->sync($allOrgIds);
        } elseif (!empty($validated['organization_ids'])) {
            $user->organizations()->sync($validated['organization_ids']);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "User {$user->username} updated successfully.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        $this->authorizeTarget($user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    /**
     * Unit harus berada di salah satu organisasi yang diberikan ke user.
     */
    private function unitInOrganization(Request $request): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($request) {
            // Tujuan "all" berarti semua organisasi.
            $orgIds = $request->boolean('all_organizations')
                ? Organization::pluck('id')->all()
                : array_merge([$request->input('organization_id')], (array) $request->input('organization_ids', []));

            if (! Department::whereKey($value)->whereIn('organization_id', $orgIds)->exists()) {
                $fail('Unit tidak ditemukan di organisasi user.');
            }
        };
    }

    /**
     * Admin biasa tidak boleh mengubah atau menghapus Super Admin.
     */
    private function authorizeTarget(User $target): void
    {
        abort_if($target->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengubah akun Super Admin.');
    }

    /**
     * Get user's linked organizations (for AJAX modal population).
     */
    public function getUserOrganizations(User $user)
    {
        try {
            $organizationIds = $user->organizations()->pluck('organizations.id')->toArray();
            return response()->json($organizationIds);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }
}
