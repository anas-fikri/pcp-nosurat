<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditUnits extends Command
{
    protected $signature = 'units:audit';

    protected $description = 'Periksa struktur divisi/departemen/sub departemen dan relasinya (hanya membaca)';

    public function handle(): int
    {
        $units = Department::withTrashed()->get()->keyBy('id');
        $parentLevel = [Department::DEPARTMENT => Department::DIVISION, Department::SUB_DEPARTMENT => Department::DEPARTMENT];

        $invalid = $units->filter(function (Department $unit) use ($units, $parentLevel) {
            if ($unit->trashed() || ($unit->level === Department::DEPARTMENT && ! $unit->parent_id)) {
                return false;
            }
            $parent = $units->get($unit->parent_id);
            if ($unit->level === Department::DIVISION) {
                return (bool) $unit->parent_id;
            }

            return ! $parent || $parent->trashed()
                || $parent->level !== ($parentLevel[$unit->level] ?? null)
                || (int) $parent->organization_id !== (int) $unit->organization_id;
        });

        $active = $units->reject(fn (Department $unit) => $unit->trashed());
        $activeIds = $active->where('is_active', true)->keys();

        $checks = [
            'Unit dengan induk tidak valid' => $invalid->count(),
            'Unit tanpa organisasi' => $active->whereNull('organization_id')->count(),
            'Departemen belum punya divisi' => $active->where('level', Department::DEPARTMENT)->whereNull('parent_id')->count(),
            'Organisasi aktif tanpa unit aktif' => Organization::active()->whereDoesntHave('departments', fn ($q) => $q->active())->count(),
            'User aktif tanpa unit aktif' => User::where('is_active', true)->where('is_super_admin', false)
                ->where(fn ($q) => $q->whereNull('department_id')->orWhereNotIn('department_id', $activeIds))->count(),
            'Surat tanpa unit yang valid' => Letter::where(fn ($q) => $q->whereNull('department_id')->orWhereNotIn('department_id', $units->keys()))->count(),
            'Surat dengan unit dari organisasi lain' => Letter::join('departments', 'departments.id', '=', 'nosurat.department_id')
                ->whereColumn('departments.organization_id', '!=', 'nosurat.organization_id')->count(),
            'Nomor surat ganda' => DB::query()->fromSub(
                Letter::withTrashed()->select('organization_id', 'number')->whereNotNull('number')
                    ->groupBy('organization_id', 'number')->havingRaw('COUNT(*) > 1'),
                'duplicates'
            )->count(),
        ];

        $this->table(['Pemeriksaan', 'Jumlah'], collect($checks)->map(fn ($count, $name) => [$name, $count])->values());

        return array_sum($checks) === 0 ? self::SUCCESS : self::FAILURE;
    }
}
