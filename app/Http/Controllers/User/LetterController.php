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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        
        // Get all organization IDs the user belongs to (many-to-many + primary)
        $query = Letter::with(['letterType', 'department.parent.parent', 'branch', 'fromUser', 'organization'])
            ->whereIn('organization_id', $user->accessibleOrganizationIds());

        // Super Admin: see all letters in organization
        // Admin & Regular Users: see letters in their unit and the units below it
        if (!$user->isSuperAdmin()) {
            $query->whereIn('department_id', $user->accessibleUnitIds());
        }

        // Status filter - default hanya tampilkan yang active
        if ($request->has('status') && $request->status) {
            $query->status($request->status);
        } else {
            $query->where('status', 'active');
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
        
        // Hanya organisasi yang memang diterima oleh store()
        $orgIds = $user->accessibleOrganizationIds();
        $organizations = Organization::active()->whereIn('id', $orgIds)->get();
        
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->active()
            ->get();
            
        $branches = Branch::where('organization_id', $user->organization_id)
            ->active()
            ->get();

        $departments = Department::options($orgIds);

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
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')
                    ->where('organization_id', $request->input('organization_id'))
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'subject' => 'required|string|max:500',
            'letter_date' => 'required|date',
            'to_recipients' => 'required|array',
            'from_user_id' => 'nullable|exists:users,id',
            'position_id' => 'nullable|exists:positions,id',
            'approver_id' => 'nullable|exists:approvers,id',
            'status' => 'required|in:draft,pending_approval',
        ], [
            'department_id.exists' => 'Unit tidak aktif atau bukan milik organisasi yang dipilih.',
        ]);

        // Verify user has access to selected organization
        if (!in_array((int) $validated['organization_id'], $user->accessibleOrganizationIds(), true)) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki akses ke organisasi ini.');
        }

        // Nomor dan surat disimpan dalam satu transaksi supaya kegagalan tidak membuang nomor.
        $letter = DB::transaction(function () use ($validated, $user) {
            $numberData = $this->letterNumberingService->generateLetterNumber(
                $validated['organization_id'],
                $validated['department_id'],
                $validated['branch_id'],
                $validated['letter_type_id'],
                new DateTime($validated['letter_date'])
            );

            return Letter::create([
                'organization_id' => $validated['organization_id'],
                'department_id' => $validated['department_id'],
                'branch_id' => $validated['branch_id'],
                'letter_type_id' => $validated['letter_type_id'],
                'number' => $numberData['number'],
                'subject' => $validated['subject'],
                'from_user_id' => $validated['from_user_id'] ?? $user->id,
                'to_recipients' => $validated['to_recipients'],
                'letter_date' => $validated['letter_date'],
                'status' => $validated['status'] === 'pending_approval' ? 'active' : 'non active',
                // Nama disalin supaya tetap terbaca walau master datanya berubah.
                'metadata' => [
                    'approver_id' => $validated['approver_id'] ?? null,
                    'approver_name' => \App\Models\Approver::find($validated['approver_id'] ?? null)?->name,
                    'position_id' => $validated['position_id'] ?? null,
                    'position_name' => Position::find($validated['position_id'] ?? null)?->name,
                ],
            ]);
        }, 5);

        $message = "Surat berhasil dibuat. Nomor: {$letter->number}";

        return redirect()->route('user.letters.index')
            ->with('success', $message);
    }

    /**
     * Display the specified letter.
     */
    public function show(Letter $letter)
    {
        $this->authorizeLetter($letter);
        
        $letter->load(['letterType', 'department.parent.parent', 'branch', 'fromUser', 'currentApprover', 'signedBy']);
        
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
            'organization_id' => 'nullable|exists:organizations,id',
            'department_id' => 'nullable|exists:departments,id',
            'letter_type_id' => 'required|exists:tipe_surat,id',
            'branch_id' => 'required|exists:branches,id',
            'letter_date' => 'required|date',
        ]);

        // Use selected organization/department from form, fallback to user's default
        $organizationId = $request->organization_id ?? $user->organization_id;
        $departmentId = $request->department_id ?? $user->department_id;

        $preview = $this->letterNumberingService->previewLetterNumber(
            $organizationId,
            $departmentId,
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
        
        // Super admin can access all letters
        if ($user->isSuperAdmin()) {
            return;
        }

        // Admin and regular users can only access letters from their unit and the units below it
        if (!in_array((int) $letter->department_id, $user->accessibleUnitIds(), true)) {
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
