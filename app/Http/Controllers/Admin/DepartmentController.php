<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Organization;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments.
     */
    public function index()
    {
        $user = auth()->user();
        
        $departments = Department::with(['organization', 'parent', 'head'])
            ->withCount(['users', 'letters'])
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get();

        return view('admin.departments.index', compact('departments'));
    }

    /**
     * Show the form for creating a new department.
     */
    public function create()
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();
            
        $parentDepartments = Department::active()
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get();

        return view('admin.departments.create', compact('organizations', 'parentDepartments'));
    }

    /**
     * Store a newly created department.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'parent_id' => 'nullable|exists:departments,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'management_code' => 'required|string|size:3|unique:departments',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['management_code'] = strtoupper($validated['management_code']);
        $validated['is_active'] = true;

        Department::create($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Display the specified department.
     */
    public function show(Department $department)
    {
        $department->load(['organization', 'parent', 'children', 'users', 'head']);
        
        return view('admin.departments.show', compact('department'));
    }

    /**
     * Show the form for editing the specified department.
     */
    public function edit(Department $department)
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();
            
        $parentDepartments = Department::active()
            ->where('id', '!=', $department->id)
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get();

        return view('admin.departments.edit', compact('department', 'organizations', 'parentDepartments'));
    }

    /**
     * Update the specified department.
     */
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'parent_id' => 'nullable|exists:departments,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);

        $department->update($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified department.
     */
    public function destroy(Department $department)
    {
        if ($department->users()->count() > 0) {
            return back()->with('error', 'Cannot delete department with users.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
