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
        Schema::create('letter_workflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('letter_id');
            $table->unsignedBigInteger('organization_id');
            
            $table->integer('step_order')->comment('Approval sequence');
            $table->unsignedBigInteger('approver_position_id');
            $table->unsignedBigInteger('approver_user_id')->nullable();
            
            $table->enum('status', ['pending', 'approved', 'rejected', 'skipped'])->default('pending');
            $table->timestamp('action_date')->nullable();
            $table->text('comments')->nullable();
            
            $table->timestamps();
            
            $table->foreign('letter_id')->references('id')->on('nosurat')->onDelete('cascade');
            $table->foreign('organization_id')->references('id')->on('organizations')->onDelete('cascade');
            $table->foreign('approver_position_id')->references('id')->on('positions');
            $table->foreign('approver_user_id')->references('id')->on('users')->onDelete('set null');
            
            $table->unique(['letter_id', 'step_order'], 'unique_letter_step');
            $table->index(['organization_id', 'status']);
            $table->index(['approver_user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_workflows');
    }
};
