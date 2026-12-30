<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Organization;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments.
     */
    public function index()
    {
        $user = auth()->user();
        
        $departments = Department::with(['organization', 'parent.parent', 'head'])
            ->withCount(['users', 'letters'])
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get()
            ->sortBy(fn (Department $unit) => [$unit->organization_id, $unit->code_path])
            ->values();

        return view('admin.departments.index', compact('departments'));
    }

    /**
     * Show the form for creating a new department.
     */
    public function create()
    {
        return view('admin.departments.create', $this->formData());
    }

    /**
     * Store a newly created department.
     */
    public function store(Request $request)
    {
        // Aturan induk, level, dan keunikan kode ada di model Department.
        Department::create($this->validated($request) + ['is_active' => true]);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Unit berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified department.
     */
    public function edit(Department $department)
    {
        return view('admin.departments.edit', ['department' => $department] + $this->formData());
    }

    /**
     * Update the specified department.
     */
    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Unit berhasil diperbarui.');
    }

    /**
     * Remove the specified department.
     */
    public function destroy(Department $department)
    {
        $usedBy = array_keys(array_filter([
            'unit di bawahnya' => $department->children()->exists(),
            'user' => $department->users()->exists(),
            'jabatan' => $department->positions()->exists(),
            'surat' => $department->letters()->exists(),
        ]));

        if ($usedBy) {
            return back()->with('error', 'Unit tidak bisa dihapus karena masih memiliki '.implode(', ', $usedBy).'. Nonaktifkan saja unitnya.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', 'Unit berhasil dihapus.');
    }

    private function formData(): array
    {
        $organizations = Organization::active()->get();

        return [
            'organizations' => $organizations,
            'parents' => Department::options($organizations->pluck('id')->all())
                ->where('level', '!=', Department::SUB_DEPARTMENT),
        ];
    }

    private function validated(Request $request): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'management_code' => strtoupper(trim((string) $request->input('management_code'))) ?: null,
            // Input induk disembunyikan untuk divisi, tetapi nilainya bisa tetap terkirim.
            'parent_id' => $request->input('level') === Department::DIVISION ? null : $request->input('parent_id'),
        ]);

        return $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'level' => ['required', Rule::in(array_keys(Department::LEVELS))],
            'parent_id' => 'nullable|exists:departments,id',
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/'],
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'management_code' => ['nullable', 'string', 'max:40', Rule::unique('departments')->ignore($request->route('department'))],
        ], [
            'code.regex' => 'Kode hanya boleh berisi huruf dan angka.',
        ]);
    }
}
