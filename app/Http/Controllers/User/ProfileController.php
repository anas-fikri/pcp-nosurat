<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Display user profile.
     */
    public function show()
    {
        $user = auth()->user();
        $user->load(['organization', 'department', 'branch', 'position']);

        return view('user.profile.show', compact('user'));
    }

    /**
     * Show the form for editing user profile.
     */
    public function edit()
    {
        $user = auth()->user();
        $user->load(['organization', 'department', 'branch', 'position']);

        return view('user.profile.edit', compact('user'));
    }

    /**
     * Update user profile.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);
        $user->update(['name' => $validated['first_name'] . ' ' . $validated['last_name']]);

        return redirect()->route('user.profile.show')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update user password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'password_changed_at' => now(),
        ]);

        return redirect()->route('user.profile.show')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
