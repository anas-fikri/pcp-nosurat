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
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique()->comment('Organization code (3 letters)');
            $table->string('short_name', 100)->comment('Organization short name');
            $table->string('full_name', 255)->comment('Organization full legal name');
            $table->string('logo_path', 500)->nullable()->comment('Organization logo file path');
            $table->text('address')->nullable()->comment('Organization address');
            $table->string('phone', 50)->nullable()->comment('Organization phone');
            $table->string('email', 100)->nullable()->comment('Organization email');
            $table->json('settings')->nullable()->comment('Organization-specific settings');
            $table->string('management_code', 3)->unique()->comment('Management code for letters');
            $table->boolean('is_active')->default(true)->comment('Organization status');
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_active', 'idx_organizations_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
