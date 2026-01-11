<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LetterType;
use App\Models\Organization;

class LetterTypeController extends Controller
{
    /**
     * Display a listing of letter types.
     */
    public function index()
    {
        $user = auth()->user();
        
        $letterTypes = LetterType::with(['organization'])
            ->withCount(['letters'])
            ->when(!$user->isSuperAdmin(), function ($query) use ($user) {
                return $query->where('organization_id', $user->organization_id);
            })
            ->get();

        return view('admin.letter-types.index', compact('letterTypes'));
    }

    /**
     * Show the form for creating a new letter type.
     */
    public function create()
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.letter-types.create', compact('organizations'));
    }

    /**
     * Store a newly created letter type.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'management_code' => 'required|string|size:3|unique:letter_types',
            'requires_approval' => 'boolean',
            'color' => 'nullable|string|max:7',
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $validated['management_code'] = strtoupper($validated['management_code']);
        $validated['is_active'] = true;
        $validated['color'] = $validated['color'] ?? '#6c757d';

        LetterType::create($validated);

        return redirect()->route('admin.letter-types.index')
            ->with('success', 'Letter type created successfully.');
    }

    /**
     * Display the specified letter type.
     */
    public function show(LetterType $letterType)
    {
        $letterType->load(['organization', 'letters']);
        
        return view('admin.letter-types.show', compact('letterType'));
    }

    /**
     * Show the form for editing the specified letter type.
     */
    public function edit(LetterType $letterType)
    {
        $user = auth()->user();
        
        $organizations = $user->isSuperAdmin()
            ? Organization::active()->get()
            : Organization::where('id', $user->organization_id)->get();

        return view('admin.letter-types.edit', compact('letterType', 'organizations'));
    }

    /**
     * Update the specified letter type.
     */
    public function update(Request $request, LetterType $letterType)
    {
        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'code' => 'required|string|size:3',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'requires_approval' => 'boolean',
            'color' => 'nullable|string|max:7',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);

        $letterType->update($validated);

        return redirect()->route('admin.letter-types.index')
            ->with('success', 'Letter type updated successfully.');
    }

    /**
     * Remove the specified letter type.
     */
    public function destroy(LetterType $letterType)
    {
        if ($letterType->letters()->count() > 0) {
            return back()->with('error', 'Cannot delete letter type with existing letters.');
        }

        $letterType->delete();

        return redirect()->route('admin.letter-types.index')
            ->with('success', 'Letter type deleted successfully.');
    }
}
