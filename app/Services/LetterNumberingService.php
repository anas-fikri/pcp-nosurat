<?php

namespace App\Services;

use App\Models\LetterNumberingConfig;
use App\Models\Organization;
use App\Models\Department;
use App\Models\Branch;
use App\Models\LetterType;
use Illuminate\Support\Facades\DB;
use DateTime;

class LetterNumberingService
{
    /**
     * Roman numeral mapping for months.
     */
    private array $romanNumerals = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
    ];

    /**
     * Ambil nomor berikutnya. Format:
     * {5 angka urut}/{jenis surat}/{organisasi}/{divisi-departemen-sub}/{cabang}/{bulan romawi}/{tahun}
     *
     * Contoh: 00001/SKP/YTP/OPS-ICT-DEV/JKT/I/2026
     *
     * Panggil di dalam transaksi yang sama dengan penyimpanan surat, supaya nomor
     * kembali bila surat gagal disimpan.
     */
    public function generateLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        DateTime $letterDate
    ): array {
        return DB::transaction(function () use ($organizationId, $departmentId, $branchId, $letterTypeId, $letterDate) {
            $year = $letterDate->format('Y');
            $codes = $this->codes($organizationId, $departmentId, $branchId, $letterTypeId);
            $key = [
                'organization_id' => $organizationId,
                'department_id' => $codes['unit']->counterUnitId(),
                'current_year' => $year,
            ];

            $config = LetterNumberingConfig::where($key)->lockForUpdate()->first();
            if (! $config) {
                // Permintaan lain bisa membuat baris yang sama lebih dulu; yang kalah
                // mengunci dan membaca baris milik pemenang.
                DB::table('letter_numbering_configs')->insertOrIgnore($key + [
                    'current_counter' => 0,
                    'last_reset_date' => "{$year}-01-01",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $config = LetterNumberingConfig::where($key)->lockForUpdate()->firstOrFail();
            }

            $sequentialNumber = $config->current_counter + 1;
            $config->update(['current_counter' => $sequentialNumber]);

            return [
                'number' => $this->format($sequentialNumber, $codes, $letterDate),
                'sequential_number' => $sequentialNumber,
                'management_code' => $this->generateManagementCode($organizationId, $departmentId, $sequentialNumber, $year),
                'components' => [
                    'sequence' => $sequentialNumber,
                    'letter_type' => $codes['type'],
                    'organization' => $codes['organization'],
                    'department' => $codes['unit']->code_path,
                    'branch' => $codes['branch'],
                    'month_roman' => $this->toRomanNumeral((int) $letterDate->format('n')),
                    'year' => $year,
                ],
            ];
        });
    }

    /**
     * Perkiraan nomor tanpa menaikkan counter. $offset dipakai preview impor untuk
     * baris ke-n pada counter yang sama.
     */
    public function previewLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        DateTime $letterDate,
        int $offset = 0
    ): array {
        $codes = $this->codes($organizationId, $departmentId, $branchId, $letterTypeId);
        $sequentialNumber = $this->getCurrentCounter($organizationId, $departmentId, (int) $letterDate->format('Y')) + 1 + $offset;

        return [
            'number' => $this->format($sequentialNumber, $codes, $letterDate),
            'is_preview' => true,
            'next_sequence' => $sequentialNumber,
        ];
    }

    private function codes(int $organizationId, int $departmentId, int $branchId, int $letterTypeId): array
    {
        return [
            'type' => strtoupper(LetterType::findOrFail($letterTypeId)->code),
            'organization' => strtoupper(Organization::findOrFail($organizationId)->code),
            'unit' => Department::with('parent.parent')->findOrFail($departmentId),
            'branch' => strtoupper(Branch::findOrFail($branchId)->code),
        ];
    }

    private function format(int $sequence, array $codes, DateTime $date): string
    {
        return sprintf(
            '%05d/%s/%s/%s/%s/%s/%s',
            $sequence,
            $codes['type'],
            $codes['organization'],
            $codes['unit']->code_path,
            $codes['branch'],
            $this->toRomanNumeral((int) $date->format('n')),
            $date->format('Y')
        );
    }

    /**
     * Convert month number to Roman numeral.
     *
     * @param int $month
     * @return string
     */
    private function toRomanNumeral(int $month): string
    {
        return $this->romanNumerals[$month] ?? '';
    }

    /**
     * Generate management code for internal tracking.
     *
     * @param int $organizationId
     * @param int $departmentId
     * @param int $sequentialNumber
     * @param string $year
     * @return string
     */
    private function generateManagementCode(int $organizationId, int $departmentId, int $sequentialNumber, string $year): string
    {
        $org = Organization::find($organizationId);
        return sprintf(
            '%s%02d%04d%s',
            substr($org->code ?? 'XXX', 0, 1),
            $departmentId % 100,
            $sequentialNumber % 10000,
            substr($year, -2)
        );
    }

    /**
     * Reset yearly counter for a department.
     *
     * @param int $organizationId
     * @param int $departmentId
     * @param int $year
     * @return void
     */
    public function resetYearlyCounter(int $organizationId, int $departmentId, int $year): void
    {
        $departmentId = Department::findOrFail($departmentId)->counterUnitId();

        LetterNumberingConfig::updateOrCreate(
            [
                'organization_id' => $organizationId,
                'department_id' => $departmentId,
                'current_year' => $year
            ],
            [
                'current_counter' => 0,
                'last_reset_date' => "{$year}-01-01"
            ]
        );
    }

    /**
     * Get current counter for a department/year.
     *
     * @param int $organizationId
     * @param int $departmentId
     * @param int $year
     * @return int
     */
    public function getCurrentCounter(int $organizationId, int $departmentId, int $year): int
    {
        $departmentId = Department::findOrFail($departmentId)->counterUnitId();

        $config = LetterNumberingConfig::where([
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
            'current_year' => $year
        ])->first();

        return $config ? $config->current_counter : 0;
    }
}
