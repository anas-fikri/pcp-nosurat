<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel dan kolom yang dipakai aplikasi tetapi selama ini hanya dibuat manual di
 * production. Semua langkah dilewati bila objeknya sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['user_organization' => 'user_id', 'branch_organization' => 'branch_id'] as $name => $key) {
            if (! Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) use ($key) {
                    $table->id();
                    $table->foreignId($key)->constrained()->cascadeOnDelete();
                    $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                    $table->timestamps();
                    $table->unique([$key, 'organization_id']);
                });
            }
        }

        if (! Schema::hasTable('approvers')) {
            Schema::create('approvers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedInteger('hierarchy_level')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // LoginController selalu membaca tabel ini.
        if (! Schema::hasTable('userlogin')) {
            Schema::create('userlogin', function (Blueprint $table) {
                $table->string('username', 50)->primary();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('password')->nullable();
                $table->string('textpass')->nullable();
                $table->string('branch', 50)->nullable();
                $table->string('level', 50)->nullable();
                $table->string('status', 50)->nullable();
            });
        }

        // Nama departemen versi lama, dibaca dashboard untuk surat tanpa department_id.
        if (! Schema::hasColumn('nosurat', 'departemen')) {
            Schema::table('nosurat', function (Blueprint $table) {
                $table->string('departemen', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('nosurat', 'metadata')) {
            Schema::table('nosurat', function (Blueprint $table) {
                $table->json('metadata')->nullable();
            });
        }

        // Form jabatan menerima kode sampai 10 karakter dan tidak mengirim management_code.
        Schema::table('positions', function (Blueprint $table) {
            $table->string('code', 10)->change();
            if (Schema::hasColumn('positions', 'management_code')) {
                $table->string('management_code', 10)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Tidak menghapus apa pun: di production objek ini berisi data dan sudah
        // ada sebelum migrasi ini.
    }
};
