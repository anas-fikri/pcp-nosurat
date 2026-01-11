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
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->unsignedBigInteger('department_id')->nullable()->comment('Department if position is department-specific');
            $table->string('code', 3)->comment('Position code (3 letters)');
            $table->string('name', 100)->comment('Position name');
            $table->text('description')->nullable()->comment('Position description');
            $table->unsignedTinyInteger('hierarchy_level')->default(10)->comment('Lower number = higher authority');
            $table->string('management_code', 3)->unique()->comment('Management code for letters');
            $table->json('permissions')->nullable()->comment('Position-specific permissions');
            $table->boolean('is_active')->default(true)->comment('Position status');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            
            $table->unique(['organization_id', 'code'], 'uk_positions_org_code');
            $table->index('organization_id', 'idx_positions_org');
            $table->index('department_id', 'idx_positions_dept');
            $table->index('hierarchy_level', 'idx_positions_hierarchy');
            $table->index('is_active', 'idx_positions_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
