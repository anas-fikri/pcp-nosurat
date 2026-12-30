<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hierarki divisi -> departemen -> sub departemen di tabel `departments`.
 *
 * Baris lama menjadi level 'department' sehingga id, relasi user/surat, counter,
 * dan format nomornya tidak berubah sampai unit itu dipasangkan ke divisi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $levels = $this->levelsForExistingRows();
        $this->assertCountersUnique();

        Schema::table('departments', function (Blueprint $table) {
            if (! Schema::hasColumn('departments', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->index('idx_departments_parent');
            }
            if (! Schema::hasColumn('departments', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('departments', 'head_user_id')) {
                $table->unsignedBigInteger('head_user_id')->nullable();
            }
            if (! Schema::hasColumn('departments', 'management_code')) {
                $table->string('management_code', 40)->nullable();
            }
            if (! Schema::hasColumn('departments', 'level')) {
                $table->string('level', 20)->default('department')->index('idx_departments_level');
            }
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->string('code', 10)->change();
            $table->string('management_code', 40)->nullable()->change();
        });

        // Kode sub departemen cukup unik di dalam departemennya.
        if (Schema::hasIndex('departments', 'uk_departments_org_code')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->unique(['organization_id', 'parent_id', 'code'], 'uk_departments_org_parent_code');
                $table->dropUnique('uk_departments_org_code');
            });
        }

        // Nomor kini memuat sampai tiga kode unit.
        Schema::table('nosurat', function (Blueprint $table) {
            $number = collect(Schema::getColumns('nosurat'))->firstWhere('name', 'number');
            if (preg_match('/^varchar\((\d+)\)/', $number['type'], $m) && (int) $m[1] < 100) {
                $table->string('number', 100)->nullable($number['nullable'])->change();
            }
        });

        // Tanpa unique ini dua permintaan bisa membuat dua counter untuk unit yang sama.
        $counterKey = ['organization_id', 'department_id', 'current_year'];
        if (! Schema::hasIndex('letter_numbering_configs', $counterKey, 'unique')) {
            Schema::table('letter_numbering_configs', function (Blueprint $table) use ($counterKey) {
                $table->unique($counterKey, 'uk_numbering_org_dept_year');
            });
        }

        foreach ($levels as $level => $ids) {
            DB::table('departments')->whereIn('id', $ids)->update(['level' => $level]);
        }
    }

    public function down(): void
    {
        // Lebar kolom dibiarkan: menyempitkannya bisa memotong data.
        if (! Schema::hasIndex('departments', 'uk_departments_org_code')) {
            $duplicate = DB::table('departments')->select('organization_id', 'code')
                ->groupBy('organization_id', 'code')->havingRaw('COUNT(*) > 1')->exists();
            if ($duplicate) {
                throw new RuntimeException('Rollback dibatalkan: ada kode unit yang sama dalam satu organisasi.');
            }
        }

        if (Schema::hasIndex('departments', 'uk_departments_org_parent_code')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->unique(['organization_id', 'code'], 'uk_departments_org_code');
                $table->dropUnique('uk_departments_org_parent_code');
            });
        }

        Schema::table('departments', function (Blueprint $table) {
            $table->dropIndex('idx_departments_level');
            $table->dropColumn('level');
        });
    }

    /** Diperiksa sebelum DDL karena MySQL tidak bisa me-rollback DDL. */
    private function levelsForExistingRows(): array
    {
        if (! Schema::hasColumn('departments', 'parent_id')) {
            return [];
        }

        $parents = DB::table('departments')->pluck('parent_id', 'id')->all();
        $hasParent = fn (int $id): bool => ! empty($parents[$id]) && array_key_exists($parents[$id], $parents);
        $depthOf = function (int $id) use ($parents, $hasParent): int {
            $start = $id;
            for ($depth = 1; $hasParent($id); $depth++) {
                if ($depth === 3) {
                    throw new RuntimeException("Migrasi dibatalkan: unit {$start} lebih dari tiga tingkat atau parent_id berputar.");
                }
                $id = $parents[$id];
            }

            return $depth;
        };

        $rootOf = function (int $id) use ($parents, $hasParent): int {
            while ($hasParent($id)) {
                $id = $parents[$id];
            }

            return $id;
        };

        $depths = $heights = [];
        foreach (array_keys($parents) as $id) {
            $depths[$id] = $depthOf($id);
            $root = $rootOf($id);
            $heights[$root] = max($heights[$root] ?? 1, $depths[$id]);
        }

        $levels = [];
        foreach ($depths as $id => $depth) {
            // Pohon tiga tingkat dimulai dari divisi; yang lebih pendek dari departemen.
            $names = $heights[$rootOf($id)] === 3
                ? ['division', 'department', 'sub_department']
                : ['department', 'sub_department'];
            $levels[$names[$depth - 1]][] = $id;
        }

        return $levels;
    }

    private function assertCountersUnique(): void
    {
        $duplicate = DB::table('letter_numbering_configs')
            ->select('organization_id', 'department_id', 'current_year')
            ->groupBy('organization_id', 'department_id', 'current_year')
            ->havingRaw('COUNT(*) > 1')->first();

        if ($duplicate) {
            throw new RuntimeException('Migrasi dibatalkan: counter ganda di letter_numbering_configs untuk '
                .json_encode($duplicate).'. Gabungkan dulu dengan counter terbesar.');
        }
    }
};
