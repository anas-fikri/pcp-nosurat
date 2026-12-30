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
        Schema::create('nosurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->constrained()->onDelete('restrict')->comment('Originating department');
            $table->foreignId('branch_id')->constrained()->onDelete('restrict')->comment('Originating branch');
            $table->foreignId('letter_type_id')->constrained('tipe_surat')->onDelete('restrict');
            $table->string('number', 100)->comment('Generated letter number');
            $table->string('subject', 500)->comment('Letter subject/title');
            $table->longText('content')->nullable()->comment('Letter content/body');
            $table->foreignId('from_user_id')->constrained('users')->onDelete('restrict')->comment('Letter creator');
            $table->json('to_recipients')->comment('Primary recipients list');
            $table->json('cc_recipients')->nullable()->comment('Copy recipients list');
            $table->json('bcc_recipients')->nullable()->comment('Blind copy recipients list');
            $table->date('letter_date')->comment('Official letter date');
            $table->date('due_date')->nullable()->comment('Response due date');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            // String, bukan enum: aplikasi menyimpan status legacy 'active' / 'non active'.
            $table->string('status', 30)->default('draft');
            $table->json('approval_flow')->nullable()->comment('Approval workflow data');
            $table->unsignedBigInteger('current_approver_id')->nullable()->comment('Current pending approver');
            $table->unsignedBigInteger('signed_by_id')->nullable()->comment('Final signer');
            $table->timestamp('signed_at')->nullable()->comment('Signature timestamp');
            $table->timestamp('sent_at')->nullable()->comment('Send timestamp');
            $table->json('attachments')->nullable()->comment('File attachments list');
            $table->json('metadata')->nullable()->comment('Additional letter metadata');
            $table->string('management_code', 20)->nullable()->comment('Letter management code');
            $table->unsignedBigInteger('reference_letter_id')->nullable()->comment('Reference to other letters');
            $table->string('template_used', 255)->nullable()->comment('Template file used');
            $table->timestamps();
            $table->softDeletes();

            // Foreign keys for nullable fields
            $table->foreign('current_approver_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('signed_by_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('reference_letter_id')->references('id')->on('nosurat')->onDelete('set null');

            // Indexes
            $table->unique(['organization_id', 'number'], 'uk_letters_number');
            $table->index(['organization_id', 'department_id'], 'idx_letters_org_dept');
            $table->index(['status', 'letter_date'], 'idx_letters_status_date');
            $table->index('letter_type_id', 'idx_letters_type');
            $table->index('from_user_id', 'idx_letters_from_user');
            $table->index(['priority', 'due_date'], 'idx_letters_priority_due');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nosurat');
    }
};
