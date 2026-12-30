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
        if (Schema::hasColumn('nosurat', 'is_imported')) {
            return;
        }

        Schema::table('nosurat', function (Blueprint $table) {
            $table->boolean('is_imported')->default(false)->after('status')->comment('Flag for imported legacy letters');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nosurat', function (Blueprint $table) {
            $table->dropColumn('is_imported');
        });
    }
};
