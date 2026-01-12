<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Department;
use App\Services\LetterNumberingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LetterApiController extends Controller
{
    protected LetterNumberingService $numberingService;

    public function __construct(LetterNumberingService $numberingService)
    {
        $this->numberingService = $numberingService;
    }

    /**
     * Get paginated list of letters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        $query = Letter::with(['letterType:id,name,code', 'department:id,name,code', 'fromUser:id,name'])
            ->where('organization_id', $user->organization_id);

        // Filter by department for regular users
        if (!$user->is_admin && !$user->is_super_admin) {
            $query->where('department_id', $user->department_id);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('letter_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by letter type
        if ($request->filled('letter_type_id')) {
            $query->where('letter_type_id', $request->letter_type_id);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('letter_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('letter_date', '<=', $request->end_date);
        }

        $letters = $query->orderByDesc('created_at')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $letters,
        ]);
    }

    /**
     * Get single letter details.
     */
    public function show(Letter $letter): JsonResponse
    {
        $user = auth()->user();

        // Authorization check
        if (!$user->is_super_admin && $letter->organization_id !== $user->organization_id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        $letter->load([
            'letterType',
            'department',
            'branch',
            'fromUser',
            'approver',
            'signer',
        ]);

        return response()->json([
            'success' => true,
            'data' => $letter,
        ]);
    }

    /**
     * Create a new letter (draft).
     */
    public function store(Request $request, \App\Services\LetterApprovalService $approvalService): JsonResponse
    {
        $validated = $request->validate([
            'letter_type_id' => 'required|exists:letter_types,id',
            'subject' => 'required|string|max:255',
            'content' => 'nullable|string',
            'letter_date' => 'required|date',
            'to_name' => 'nullable|string|max:255',
            'to_address' => 'nullable|string',
        ]);

        $user = auth()->user();
        
        // Generate letter number
        $numberData = $this->numberingService->generateLetterNumber(
            $user->organization_id,
            $user->department_id,
            $user->branch_id ?? 1, // Default branch if not set
            $validated['letter_type_id'],
            new \DateTime($validated['letter_date'])
        );

        DB::beginTransaction();
        try {
            $letter = Letter::create([
                'organization_id' => $user->organization_id,
                'department_id' => $user->department_id,
                'branch_id' => $user->branch_id,
                'letter_type_id' => $validated['letter_type_id'],
                'from_user_id' => $user->id,
                'letter_number' => $numberData['number'],
                'sequential_number' => $numberData['sequential_number'],
                'subject' => $validated['subject'],
                'content' => $validated['content'] ?? null,
                'letter_date' => $validated['letter_date'],
                'to_name' => $validated['to_name'] ?? null,
                'to_address' => $validated['to_address'] ?? null,
                'status' => 'pending_approval', // Default initial status
            ]);

            // Determine status and create workflow if needed
            $approvalStatus = $approvalService->determineInitialStatus($user, $letter);
            
            // Update status if auto-approved
            if ($approvalStatus === 'approved') {
                $letter->update([
                    'status' => 'approved',
                    'approved_by' => $user->id, // Auto-approve by self if top level
                    'approved_at' => now(),
                ]);
            } else {
                // Keep as pending_approval, workflow is created by determineInitialStatus
                $letter->update(['status' => 'pending_approval']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Surat berhasil dibuat.',
                'data' => $letter->load(['letterType', 'department']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat surat: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update letter.
     */
    public function update(Request $request, Letter $letter): JsonResponse
    {
        $user = auth()->user();

        // Only drafts can be edited
        if ($letter->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya surat dengan status draft yang dapat diedit.',
            ], 400);
        }

        // Authorization
        if ($letter->from_user_id !== $user->id && !$user->is_admin && !$user->is_super_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengedit surat ini.',
            ], 403);
        }

        $validated = $request->validate([
            'subject' => 'sometimes|string|max:255',
            'content' => 'nullable|string',
            'to_name' => 'nullable|string|max:255',
            'to_address' => 'nullable|string',
        ]);

        $letter->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil diperbarui.',
            'data' => $letter->fresh(['letterType', 'department']),
        ]);
    }

    /**
     * Delete letter (soft delete).
     */
    public function destroy(Letter $letter): JsonResponse
    {
        $user = auth()->user();

        // Only drafts can be deleted
        if ($letter->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya surat dengan status draft yang dapat dihapus.',
            ], 400);
        }

        // Authorization
        if ($letter->from_user_id !== $user->id && !$user->is_admin && !$user->is_super_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus surat ini.',
            ], 403);
        }

        $letter->delete();

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil dihapus.',
        ]);
    }

    /**
     * Get letter types for dropdown.
     */
    public function getLetterTypes(): JsonResponse
    {
        $user = auth()->user();

        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->select('id', 'code', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $letterTypes,
        ]);
    }

    /**
     * Get departments for dropdown.
     */
    public function getDepartments(): JsonResponse
    {
        $user = auth()->user();

        $departments = Department::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->select('id', 'code', 'name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departments,
        ]);
    }

    /**
     * Preview letter number without saving.
     */
    public function previewNumber(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'letter_type_id' => 'required|exists:letter_types,id',
            'letter_date' => 'required|date',
        ]);

        $user = auth()->user();

        try {
            $preview = $this->numberingService->previewLetterNumber(
                $user->organization_id,
                $user->department_id,
                $user->branch_id ?? 1,
                $validated['letter_type_id'],
                new \DateTime($validated['letter_date'])
            );

            return response()->json([
                'success' => true,
                'data' => $preview,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal generate preview nomor surat: ' . $e->getMessage(),
            ], 500);
        }
    }
}
