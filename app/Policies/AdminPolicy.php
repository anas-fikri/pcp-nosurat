<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Organization;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdminPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can access master data.
     */
    public function accessMasterData(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage organizations.
     */
    public function manageOrganization(User $user, ?Organization $organization = null): bool
    {
        // Super admin can manage all organizations
        if ($user->is_super_admin) {
            return true;
        }

        // Admin can only manage their own organization
        if ($user->is_admin) {
            if ($organization === null) {
                return true; // Can access org management in general
            }
            return $user->organization_id === $organization->id;
        }

        return false;
    }

    /**
     * Determine whether the user can manage departments.
     */
    public function manageDepartments(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage branches.
     */
    public function manageBranches(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage positions.
     */
    public function managePositions(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage letter types.
     */
    public function manageLetterTypes(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage users.
     */
    public function manageUsers(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can manage system settings.
     */
    public function manageSettings(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can view reports.
     */
    public function viewReports(User $user): bool
    {
        return $user->is_admin || $user->is_super_admin;
    }

    /**
     * Determine whether the user can export data.
     * All authenticated users can export/import data.
     */
    public function exportData(User $user): bool
    {
        return true; // All authenticated users can export/import
    }
}
