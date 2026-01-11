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
        Schema::create('tipe_surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->string('code', 3)->comment('Letter type code (3 letters)');
            $table->string('name', 100)->comment('Letter type name');
            $table->text('description')->nullable()->comment('Type description');
            $table->string('template_path', 500)->nullable()->comment('Default template file path');
            $table->string('management_code', 3)->unique()->comment('Management code for numbering');
            $table->boolean('requires_approval')->default(true)->comment('Requires approval workflow');
            $table->json('approval_levels')->nullable()->comment('Required approval hierarchy levels');
            $table->string('color', 7)->default('#6c757d')->comment('Display color (hex)');
            $table->boolean('is_active')->default(true)->comment('Type status');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code'], 'uk_letter_types_org_code');
            $table->index('organization_id', 'idx_letter_types_org');
            $table->index('is_active', 'idx_letter_types_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipe_surat');
    }
};
