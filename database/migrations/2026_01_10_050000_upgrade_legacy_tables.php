<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Sengaja dikosongkan.
 *
 * Versi awal migrasi ini menghapus tabel `users`, `departments`, dan `positions`,
 * lalu mengganti nama `nosurat` menjadi `letters`, padahal model Letter memakai
 * `nosurat`. Bila dijalankan di database berisi data, user dan departemen hilang.
 * Upgrade data legacy dilakukan lewat database/migrations_sql. File ini tetap ada
 * supaya riwayat di tabel `migrations` tetap cocok.
 */
return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
