<?php

namespace App\Policies;

use App\Models\Letter;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LetterPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any letters.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view the letter.
     */
    public function view(User $user, Letter $letter): bool
    {
        // Super admin can view all
        if ($user->is_super_admin) {
            return true;
        }

        // Admin can view all in their organization
        if ($user->is_admin && $user->organization_id === $letter->organization_id) {
            return true;
        }

        // User can view their own letters
        if ($letter->from_user_id === $user->id) {
            return true;
        }

        // User can view letters in their unit and the units below it
        if (in_array((int) $letter->department_id, $user->accessibleUnitIds(), true)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create letters.
     */
    public function create(User $user): bool
    {
        return $user->is_active && $user->department_id !== null;
    }

    /**
     * Determine whether the user can update the letter.
     */
    public function update(User $user, Letter $letter): bool
    {
        // Super admin can edit all
        if ($user->is_super_admin) {
            return true;
        }

        // Only draft letters can be edited
        if ($letter->status !== 'draft') {
            return false;
        }

        // Owner can edit their own drafts
        if ($letter->from_user_id === $user->id) {
            return true;
        }

        // Admin can edit drafts in their organization
        if ($user->is_admin && $user->organization_id === $letter->organization_id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the letter.
     */
    public function delete(User $user, Letter $letter): bool
    {
        // Only draft letters can be deleted
        if ($letter->status !== 'draft') {
            return false;
        }

        // Super admin can delete all drafts
        if ($user->is_super_admin) {
            return true;
        }

        // Owner can delete their own drafts
        if ($letter->from_user_id === $user->id) {
            return true;
        }

        // Admin can delete drafts in their organization
        if ($user->is_admin && $user->organization_id === $letter->organization_id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can approve the letter.
     */
    public function approve(User $user, Letter $letter): bool
    {
        // Letter must be submitted for approval
        if (!in_array($letter->status, ['submitted', 'pending_approval'])) {
            return false;
        }

        // Must be in same organization
        if ($user->organization_id !== $letter->organization_id) {
            return false;
        }

        // Must be in the same unit, a unit above it, or be admin
        if (!$user->is_admin && !in_array((int) $letter->department_id, $user->accessibleUnitIds(), true)) {
            return false;
        }

        // Check position hierarchy - only senior positions can approve
        if ($user->position) {
            return $user->position->hierarchy_level <= 5;
        }

        // Admin can always approve
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can sign the letter.
     */
    public function sign(User $user, Letter $letter): bool
    {
        // Letter must be approved
        if ($letter->status !== 'approved') {
            return false;
        }

        // Must be in same organization
        if ($user->organization_id !== $letter->organization_id) {
            return false;
        }

        // Check position hierarchy - only executive positions can sign
        if ($user->position) {
            return $user->position->hierarchy_level <= 3;
        }

        // Super admin can always sign
        return $user->is_super_admin;
    }
}
