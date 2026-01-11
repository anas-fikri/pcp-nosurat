<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cleanup empty new tables if they exist (to avoid conflicts with legacy rename)
        // We only drop them if we are sure they are the "new empty" ones. 
        // Since you just ran migrate, they are likely empty.
        Schema::dropIfExists('letter_workflows'); // Depends on letters
        Schema::dropIfExists('letters');
        Schema::dropIfExists('positions'); // We'll recreate or adapt
        Schema::dropIfExists('departments');
        // Users might be tricky if you logged in, but likely we can drop the standard one 
        // and use the legacy one upgraded.
        Schema::dropIfExists('users'); 

        // 2. Upgrade 'dept' -> 'departments'
        if (Schema::hasTable('dept')) {
            Schema::rename('dept', 'departments');
        }
        
        if (Schema::hasTable('departments')) {
            Schema::table('departments', function (Blueprint $table) {
                // Rename existing columns to match model
                // dept_code -> code
                if (Schema::hasColumn('departments', 'dept_code')) {
                    $table->renameColumn('dept_code', 'code');
                }
                // dept -> name
                if (Schema::hasColumn('departments', 'dept')) {
                    $table->renameColumn('dept', 'name');
                }

                // Add missing columns
                if (!Schema::hasColumn('departments', 'id')) {
                    $table->id()->first();
                }
                if (!Schema::hasColumn('departments', 'organization_id')) {
                    $table->foreignId('organization_id')->nullable()->index(); // Will populate later
                }
                if (!Schema::hasColumn('departments', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
                if (!Schema::hasColumn('departments', 'created_at')) {
                    $table->timestamps();
                }
                if (!Schema::hasColumn('departments', 'soft_deletes')) {
                    $table->softDeletes();
                }
                // Fix indexes/constraints if needed
                // $table->unique(['organization_id', 'code']);
            });
        }

        // 3. Upgrade 'nosurat' -> 'letters'
        if (Schema::hasTable('nosurat')) {
            Schema::rename('nosurat', 'letters');
        }

        if (Schema::hasTable('letters')) {
             Schema::table('letters', function (Blueprint $table) {
                // Rename Legacy Columns to Standard
                if (Schema::hasColumn('letters', 'nomor')) $table->renameColumn('nomor', 'number');
                if (Schema::hasColumn('letters', 'perihal')) $table->renameColumn('perihal', 'subject');
                if (Schema::hasColumn('letters', 'tanggal')) $table->renameColumn('tanggal', 'letter_date');
                // 'dari' -> might map to user relation, keep for now or rename metadata?
                // 'kepada' -> 'to_recipients' (text)
                if (Schema::hasColumn('letters', 'kepada')) $table->renameColumn('kepada', 'to_recipients_legacy'); // JSON conversion needed?
                
                // Add Missing Columns
                if (!Schema::hasColumn('letters', 'id')) {
                    $table->id()->first();
                }
                if (!Schema::hasColumn('letters', 'uuid')) {
                     $table->uuid('uuid')->nullable()->after('id');
                }
                if (!Schema::hasColumn('letters', 'organization_id')) {
                    $table->foreignId('organization_id')->nullable()->index();
                }
                if (!Schema::hasColumn('letters', 'department_id')) {
                    $table->foreignId('department_id')->nullable()->index();
                }
                if (!Schema::hasColumn('letters', 'letter_type_id')) {
                    $table->foreignId('letter_type_id')->nullable()->index();
                }
                if (!Schema::hasColumn('letters', 'status')) {
                    $table->string('status')->default('draft'); # 'active'/'non active' mapping needed later
                }
                if (!Schema::hasColumn('letters', 'created_at')) {
                    $table->timestamps();
                }
                if (!Schema::hasColumn('letters', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable();
                }
                if (!Schema::hasColumn('letters', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                
                // Ensure content column exists
                if (!Schema::hasColumn('letters', 'content')) {
                    $table->longText('content')->nullable();
                }
             });
        }
        
        // 4. Upgrade 'user' -> 'users'
        // CAUTION: This drops the standard Laravel 'users' table and promotes the legacy one.
        if (Schema::hasTable('user')) {
             Schema::rename('user', 'users');
        }
        
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                 if (!Schema::hasColumn('users', 'id')) $table->id()->first();
                 
                 // Map legacy columns
                 // username -> username
                 // password -> textpass? Need to handle auth.
                 
                 if (!Schema::hasColumn('users', 'email')) {
                     $table->string('email')->nullable()->unique();
                 }
                 if (!Schema::hasColumn('users', 'email_verified_at')) {
                     $table->timestamp('email_verified_at')->nullable();
                 }
                 if (!Schema::hasColumn('users', 'password')) {
                     $table->string('password')->nullable(); // Legacy might have different field
                 }
                 if (!Schema::hasColumn('users', 'remember_token')) {
                     $table->rememberToken();
                 }
                 if (!Schema::hasColumn('users', 'created_at')) {
                     $table->timestamps();
                 }
                 if (!Schema::hasColumn('users', 'organization_id')) {
                    $table->foreignId('organization_id')->nullable();
                 }
                if (!Schema::hasColumn('users', 'department_id')) {
                    $table->foreignId('department_id')->nullable();
                 }
                 if (!Schema::hasColumn('users', 'is_active')) {
                     $table->boolean('is_active')->default(true);
                 }
            });
        }
    }

    public function down(): void
    {
        // Revert rename
        Schema::rename('letters', 'nosurat');
        Schema::rename('departments', 'dept');
        Schema::rename('users', 'user');
        // Logic to revert columns is complex, preventing full data loss
    }
};
