<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Models\Organization;
use App\Services\LetterNumberingService;
use DateTime;

class LetterController extends Controller
{
    protected LetterNumberingService $letterNumberingService;
    protected \App\Services\LetterApprovalService $letterApprovalService;

    public function __construct(
        LetterNumberingService $letterNumberingService,
        \App\Services\LetterApprovalService $letterApprovalService
    ) {
        $this->letterNumberingService = $letterNumberingService;
        $this->letterApprovalService = $letterApprovalService;
    }

    /**
     * Display a listing of letters.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        $query = Letter::with(['letterType', 'department', 'branch', 'fromUser'])
            ->where('organization_id', $user->organization_id);

        // Filter: show only user's own letters unless admin/manager
        if ($user->isRegularUser()) {
            $query->where('from_user_id', $user->id);
        } elseif (!$user->isSuperAdmin() && !$user->isAdmin()) {
            // Department managers can see department letters
            $query->where('department_id', $user->department_id);
        }

        // Status filter
        if ($request->has('status') && $request->status) {
            $query->status($request->status);
        }

        // Letter type filter
        if ($request->has('letter_type_id') && $request->letter_type_id) {
            $query->where('letter_type_id', $request->letter_type_id);
        }

        $letters = $query->orderBy('created_at', 'desc')->paginate(15);
        
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        return view('user.letters.index', compact('letters', 'letterTypes'));
    }

    /**
     * Show the form for creating a new letter.
     */
    public function create()
    {
        $user = auth()->user();
        
        // Get all active organizations (no restrictions based on user)
        $organizations = Organization::active()->get();
        
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->active()
            ->get();
            
        $branches = Branch::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        $departments = Department::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        $positions = Position::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        // Get approvers for "Yang Menyetujui" dropdown
        $approvers = \App\Models\Approver::where(function($q) use ($user) {
                $q->where('organization_id', $user->organization_id)
                  ->orWhereNull('organization_id');
            })
            ->active()
            ->orderBy('hierarchy_level')
            ->get();

        // Get users for "Dari" dropdown
        $users = User::where('organization_id', $user->organization_id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        return view('user.letters.create', compact('letterTypes', 'branches', 'departments', 'positions', 'users', 'approvers', 'organizations'));
    }

    /**
     * Store a newly created letter.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'letter_type_id' => 'required|exists:tipe_surat,id',
            'branch_id' => 'required|exists:branches,id',
            'department_id' => 'required|exists:departments,id',
            'subject' => 'required|string|max:500',
            'letter_date' => 'required|date',
            'to_recipients' => 'required|array',
            'from_user_id' => 'nullable|exists:users,id',
            'position_id' => 'nullable|exists:positions,id',
            'approver_id' => 'nullable|exists:approvers,id',
            'status' => 'required|in:draft,pending_approval',
        ]);

        // Verify user has access to selected organization
        $userOrganizations = $user->organizations()->pluck('organizations.id')->toArray();
        if (empty($userOrganizations)) {
            $userOrganizations = [$user->organization_id];
        }

        if (!in_array($validated['organization_id'], $userOrganizations)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke organisasi ini.');
        }

        // Generate letter number
        $numberData = $this->letterNumberingService->generateLetterNumber(
            $validated['organization_id'],
            $validated['department_id'],
            $validated['branch_id'],
            $validated['letter_type_id'],
            new DateTime($validated['letter_date'])
        );

        $letter = Letter::create([
            'organization_id' => $validated['organization_id'],
            'department_id' => $validated['department_id'],
            'branch_id' => $validated['branch_id'],
            'letter_type_id' => $validated['letter_type_id'],
            'number' => $numberData['number'],
            'subject' => $validated['subject'],
            'from_user_id' => $validated['from_user_id'] ?? $user->id,
            'to_recipients' => $validated['to_recipients'],
            'letter_date' => $validated['letter_date'],
            'status' => 'non active',
        ]);

        // For submitted letters, set status to 'active'
        if ($validated['status'] === 'pending_approval') {
            $letter->update(['status' => 'active']);
        }

        $message = "Surat berhasil dibuat. Nomor: {$numberData['number']}";

        return redirect()->route('user.letters.index')
            ->with('success', $message);
    }

    /**
     * Display the specified letter.
     */
    public function show(Letter $letter)
    {
        $this->authorizeLetter($letter);
        
        $letter->load(['letterType', 'department', 'branch', 'fromUser', 'currentApprover', 'signedBy']);
        
        return view('user.letters.show', compact('letter'));
    }

    /**
     * Show the form for editing the specified letter.
     */
    public function edit(Letter $letter)
    {
        $this->authorizeLetter($letter);
        
        // Only drafts can be edited
        if (!$letter->isDraft()) {
            return back()->with('error', 'Hanya surat draft yang dapat diedit.');
        }

        $user = auth()->user();
        
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->active()
            ->get();
            
        $branches = Branch::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        return view('user.letters.edit', compact('letter', 'letterTypes', 'branches'));
    }

    /**
     * Update the specified letter.
     */
    public function update(Request $request, Letter $letter)
    {
        $this->authorizeLetter($letter);

        if (!$letter->isDraft()) {
            return back()->with('error', 'Hanya surat draft yang dapat diedit.');
        }

        $validated = $request->validate([
            'subject' => 'required|string|max:500',
            'content' => 'required|string',
            'due_date' => 'nullable|date|after_or_equal:letter_date',
            'priority' => 'required|in:low,normal,high,urgent',
            'to_recipients' => 'required|array',
            'cc_recipients' => 'nullable|array',
            'status' => 'required|in:draft,pending_approval',
        ]);

        $letter->update($validated);

        return redirect()->route('user.letters.show', $letter)
            ->with('success', 'Surat berhasil diperbarui.');
    }

    /**
     * Remove the specified letter.
     */
    public function destroy(Letter $letter)
    {
        $this->authorizeLetter($letter);

        if (!$letter->isDraft()) {
            return back()->with('error', 'Hanya surat draft yang dapat dihapus.');
        }

        $letter->delete();

        return redirect()->route('user.letters.index')
            ->with('success', 'Surat berhasil dihapus.');
    }

    /**
     * Preview letter number.
     */
    public function previewNumber(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'letter_type_id' => 'required|exists:letter_types,id',
            'branch_id' => 'required|exists:branches,id',
            'letter_date' => 'required|date',
        ]);

        $preview = $this->letterNumberingService->previewLetterNumber(
            $user->organization_id,
            $user->department_id,
            $request->branch_id,
            $request->letter_type_id,
            new DateTime($request->letter_date)
        );

        return response()->json($preview);
    }

    /**
     * Authorize access to letter.
     */
    private function authorizeLetter(Letter $letter): void
    {
        $user = auth()->user();
        
        // Super admin and admin can access all
        if ($user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        // User can only access their own letters or department letters
        if ($letter->from_user_id !== $user->id && $letter->department_id !== $user->department_id) {
            abort(403, 'Akses ditolak untuk surat ini.');
        }
    }

    /**
     * Approve the specified letter.
     */
    public function approve(Letter $letter)
    {
        $user = auth()->user();

        if (!$this->letterApprovalService->canApprove($user, $letter)) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menyetujui surat ini.');
        }

        $this->letterApprovalService->approveLetter($letter, $user);

        return back()->with('success', 'Surat berhasil disetujui.');
    }
}
