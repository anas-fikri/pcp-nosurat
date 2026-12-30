<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use App\Models\Letter;
use App\Models\User;
use App\Policies\LetterPolicy;
use App\Policies\AdminPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     */
    protected $policies = [
        Letter::class => LetterPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Force HTTPS in production
        if ($this->app->environment('production') || request()->server('HTTP_X_FORWARDED_PROTO') === 'https') {
            URL::forceScheme('https');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Letter Policy
        Gate::policy(Letter::class, LetterPolicy::class);

        // Gate for accessing master data (admin only)
        Gate::define('access-master-data', function (User $user) {
            return $user->is_admin || $user->is_super_admin;
        });

        // Gate for managing organization
        Gate::define('manage-organization', function (User $user, $organization = null) {
            if ($user->is_super_admin) return true;
            if ($user->is_admin && (!$organization || $user->organization_id === $organization->id)) return true;
            return false;
        });

        // Gate for creating letters
        Gate::define('create-letter', function (User $user, $department = null) {
            if (!$user->is_active) return false;
            if ($department && $user->department_id !== $department->id) return false;
            return true;
        });

        // Gate for approving letters
        Gate::define('approve-letter', function (User $user, Letter $letter) {
            if ($user->organization_id !== $letter->organization_id) return false;
            if (!$user->is_admin && !in_array((int) $letter->department_id, $user->accessibleUnitIds(), true)) return false;
            if ($user->position) {
                return $user->position->hierarchy_level <= 5;
            }
            return $user->is_admin || $user->is_super_admin;
        });

        // Gate for viewing reports
        Gate::define('view-reports', function (User $user) {
            return $user->is_admin || $user->is_super_admin;
        });

        // Gate for exporting data - accessible by all authenticated users
        Gate::define('export-data', function (User $user) {
            return true; // All authenticated users can export
        });
    }
}

