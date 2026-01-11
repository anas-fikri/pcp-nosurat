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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('For hierarchical departments');
            $table->string('code', 3)->comment('Department code (3 letters)');
            $table->string('name', 100)->comment('Department name');
            $table->text('description')->nullable()->comment('Department description');
            $table->unsignedBigInteger('head_user_id')->nullable()->comment('Department head');
            $table->string('management_code', 3)->unique()->comment('Management code for letters');
            $table->unsignedInteger('letter_counter')->default(0)->comment('Current letter counter per year per organization');
            $table->year('counter_reset_year')->nullable()->comment('Last counter reset year');
            $table->json('settings')->nullable()->comment('Department-specific settings');
            $table->boolean('is_active')->default(true)->comment('Department status');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('parent_id')->references('id')->on('departments')->onDelete('set null');
            
            $table->unique(['organization_id', 'code'], 'uk_departments_org_code');
            $table->index('organization_id', 'idx_departments_org');
            $table->index('parent_id', 'idx_departments_parent');
            $table->index('is_active', 'idx_departments_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
