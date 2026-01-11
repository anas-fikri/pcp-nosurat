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
        Schema::create('letter_numbering_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->onDelete('cascade');
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->year('current_year')->comment('Numbering year');
            $table->unsignedInteger('current_counter')->default(0)->comment('Current sequential number');
            $table->date('last_reset_date')->comment('Last counter reset date');
            $table->timestamps();

            // Unique constraint - one config per org/dept/year
            $table->unique(['organization_id', 'department_id', 'current_year'], 'uk_numbering_org_dept_year');
            $table->index(['organization_id', 'department_id'], 'idx_numbering_org_dept');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_numbering_configs');
    }
};
