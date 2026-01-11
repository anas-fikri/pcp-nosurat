<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add new columns after existing ones
            $table->unsignedBigInteger('organization_id')->nullable()->after('id');
            $table->unsignedBigInteger('department_id')->nullable()->after('organization_id')->comment('PRIMARY department assignment');
            $table->unsignedBigInteger('branch_id')->nullable()->after('department_id');
            $table->unsignedBigInteger('position_id')->nullable()->after('branch_id');
            $table->string('username', 50)->nullable()->unique()->after('position_id');
            $table->string('employee_id', 50)->nullable()->after('password');
            $table->string('first_name', 50)->nullable()->after('employee_id');
            $table->string('last_name', 50)->nullable()->after('first_name');
            $table->string('phone', 20)->nullable()->after('last_name');
            $table->string('avatar_path', 500)->nullable()->after('phone');
            $table->date('hire_date')->nullable()->after('avatar_path');
            $table->enum('employment_status', ['active', 'inactive', 'terminated', 'suspended'])->default('active')->after('hire_date');
            $table->enum('employment_type', ['permanent', 'contract', 'intern', 'consultant'])->default('permanent')->after('employment_status');
            $table->string('management_code', 10)->nullable()->after('employment_type');
            $table->boolean('is_super_admin')->default(false)->after('management_code')->comment('Super admin flag (system-wide access)');
            $table->boolean('is_admin')->default(false)->after('is_super_admin')->comment('Admin flag (organization-wide access)');
            $table->boolean('is_active')->default(true)->after('is_admin')->comment('Account active status');
            $table->boolean('mfa_enabled')->default(false)->after('is_active');
            $table->string('mfa_secret', 100)->nullable()->after('mfa_enabled');
            $table->timestamp('last_login_at')->nullable()->after('mfa_secret');
            $table->timestamp('password_changed_at')->nullable()->after('last_login_at');
            $table->integer('failed_login_attempts')->default(0)->after('password_changed_at');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->json('settings')->nullable()->after('locked_until');
            $table->softDeletes();

            // Foreign keys - nullable because existing users won't have these
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('position_id')->references('id')->on('positions')->onDelete('set null');

            // Indexes
            $table->index(['organization_id', 'department_id'], 'idx_users_org_dept');
            $table->index(['is_admin', 'is_super_admin'], 'idx_users_admin_flags');
            $table->index('employment_status', 'idx_users_employment');
            $table->index('is_active', 'idx_users_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop foreign keys first
            $table->dropForeign(['organization_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['position_id']);

            // Drop indexes
            $table->dropIndex('idx_users_org_dept');
            $table->dropIndex('idx_users_admin_flags');
            $table->dropIndex('idx_users_employment');
            $table->dropIndex('idx_users_active');

            // Drop columns
            $table->dropColumn([
                'organization_id', 'department_id', 'branch_id', 'position_id',
                'username', 'employee_id', 'first_name', 'last_name', 'phone',
                'avatar_path', 'hire_date', 'employment_status', 'employment_type',
                'management_code', 'is_super_admin', 'is_admin', 'is_active',
                'mfa_enabled', 'mfa_secret', 'last_login_at', 'password_changed_at',
                'failed_login_attempts', 'locked_until', 'settings', 'deleted_at'
            ]);
        });
    }
};
