<?php

namespace App\Services;

use App\Models\User;
use App\Models\Letter;

class LetterApprovalService
{
    /**
     * Threshold for auto-approval.
     * Positions with hierarchy_level <= this value will be auto-approved.
     */
    const AUTO_APPROVAL_THRESHOLD = 3;

    /**
     * Determine the initial status for a new letter based on user's hierarchy.
     * Also creates workflow entry if pending.
     *
     * @param User $user
     * @param Letter|null $letter
     * @return string
     */
    public function determineInitialStatus(User $user, ?Letter $letter = null): string
    {
        // If user has no position, default to pending
        if (!$user->position) {
            return 'pending_approval';
        }

        // Check hierarchy level
        // Lower value means higher position (1 = CEO, 10 = Staff)
        if ($user->position->hierarchy_level <= self::AUTO_APPROVAL_THRESHOLD) {
            return 'approved';
        }

        // If pending and letter is provided, create workflow
        if ($letter) {
            $this->createWorkflow($letter, $user);
        }

        return 'pending_approval';
    }

    /**
     * Create workflow steps for a letter.
     */
    protected function createWorkflow(Letter $letter, User $creator): void
    {
        // Require approval from 1 level higher (e.g. Staff -> Manager)
        // Find immediate supervisor position (simple logic for now)
        $targetLevel = $creator->position->hierarchy_level - 1;
        
        $approverPosition = \App\Models\Position::where('organization_id', $creator->organization_id)
            // Atasan bisa berada di unit pembuat atau unit di atasnya; jabatan tanpa unit berlaku umum.
            ->where(fn ($q) => $q
                ->whereIn('department_id', $creator->department?->lineage()->pluck('id') ?? [])
                ->orWhereNull('department_id'))
            ->where('hierarchy_level', '<=', $targetLevel)
            ->where('hierarchy_level', '>', 0) // Sanity check
            ->orderBy('hierarchy_level', 'desc') // Get the closest higher level
            ->first();

        if ($approverPosition) {
            \App\Models\LetterWorkflow::create([
                'letter_id' => $letter->id,
                'organization_id' => $letter->organization_id,
                'step_order' => 1,
                'approver_position_id' => $approverPosition->id,
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Check if a letter needs approval.
     */
    public function requiresApproval(User $user): bool
    {
        return $this->determineInitialStatus($user) === 'pending_approval';
    }

    /**
     * Check if a user can approve a specific letter.
     */
    public function canApprove(User $user, Letter $letter): bool
    {
        if ($letter->status !== 'pending_approval') {
            return false;
        }

        // Check workflow first
        $workflow = \App\Models\LetterWorkflow::where('letter_id', $letter->id)
            ->where('status', 'pending')
            ->orderBy('step_order')
            ->first();
            
        if ($workflow) {
            // Must have the required position
            return $user->position_id === $workflow->approver_position_id ||
                   // OR be higher level in the same unit or a unit above it (fallback logic)
                   ($user->position &&
                    in_array((int) $letter->department_id, $user->accessibleUnitIds(), true) &&
                    $user->position->hierarchy_level <= $workflow->approverPosition->hierarchy_level);
        }

        // Fallback to simple hierarchy check if no workflow exists
        if (!$user->position || !$letter->fromUser || !$letter->fromUser->position) {
            return false;
        }

        if ($user->organization_id !== $letter->organization_id) {
            return false;
        }

        return $user->position->hierarchy_level < $letter->fromUser->position->hierarchy_level;
    }

    /**
     * Approve a letter.
     */
    public function approveLetter(Letter $letter, User $approver): void
    {
        // Update Workflow
        $workflow = \App\Models\LetterWorkflow::where('letter_id', $letter->id)
            ->where('status', 'pending')
            ->first();

        if ($workflow) {
            $workflow->update([
                'status' => 'approved',
                'approver_user_id' => $approver->id,
                'action_date' => now(),
            ]);
        }

        // Finalize Letter
        $letter->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);
    }
}
