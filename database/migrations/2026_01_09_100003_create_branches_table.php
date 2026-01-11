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
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->string('code', 3)->comment('Branch code (3 letters)');
            $table->string('name', 100)->comment('Branch name');
            $table->text('address')->nullable()->comment('Branch address');
            $table->string('phone', 50)->nullable()->comment('Branch phone');
            $table->string('email', 100)->nullable()->comment('Branch email');
            $table->unsignedBigInteger('manager_user_id')->nullable()->comment('Branch manager');
            $table->string('management_code', 3)->unique()->comment('Management code for letters');
            $table->boolean('is_active')->default(true)->comment('Branch status');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code'], 'uk_branches_org_code');
            $table->index('organization_id', 'idx_branches_org');
            $table->index('is_active', 'idx_branches_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
