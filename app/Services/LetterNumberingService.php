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
     * Generate letter number with format:
     * {5 angka nomor urut}/{3 huruf kode surat}/{3 huruf kode perusahaan}/{3 huruf kode departemen}/{3 huruf kode cabang}/{angka romawi bulan}/{4 angka tahun}
     * 
     * Example: 00001/SKP/YTP/HRD/JKT/I/2026
     *
     * @param int $organizationId
     * @param int $departmentId
     * @param int $branchId
     * @param int $letterTypeId
     * @param DateTime $letterDate
     * @return array
     */
    public function generateLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        DateTime $letterDate
    ): array {
        return DB::transaction(function() use ($organizationId, $departmentId, $branchId, $letterTypeId, $letterDate) {
            $year = $letterDate->format('Y');
            $month = (int) $letterDate->format('n');
            $romanMonth = $this->toRomanNumeral($month);
            
            // Get or create numbering config for this org/dept/year
            $config = LetterNumberingConfig::firstOrCreate(
                [
                    'organization_id' => $organizationId,
                    'department_id' => $departmentId,
                    'current_year' => $year
                ],
                [
                    'current_counter' => 0,
                    'last_reset_date' => $letterDate->format('Y-01-01')
                ]
            );

            // SYNC LOGIC: Check actual max number in DB to prevent duplicates
            $actualMax = \App\Models\Letter::where('organization_id', $organizationId)
                ->where('department_id', $departmentId)
                ->whereYear('letter_date', $year)
                ->max('sequential_number');

            if ($actualMax && $actualMax >= $config->current_counter) {
                $config->current_counter = $actualMax;
                $config->save();
            }
            
            // Increment counter atomically
            $config->increment('current_counter');
            $sequentialNumber = $config->current_counter;
            
            // Get required data
            $organization = Organization::findOrFail($organizationId);
            $department = Department::findOrFail($departmentId);
            $branch = Branch::findOrFail($branchId);
            $letterType = LetterType::findOrFail($letterTypeId);
            
            // Format: 00001/SKP/YTP/HRD/JKT/I/2026
            $formattedNumber = sprintf(
                '%05d/%s/%s/%s/%s/%s/%s',
                $sequentialNumber,
                strtoupper($letterType->code),      // SKP
                strtoupper($organization->code),    // YTP
                strtoupper($department->code),      // HRD
                strtoupper($branch->code),          // JKT
                $romanMonth,                        // I
                $year                               // 2026
            );
            
            return [
                'number' => $formattedNumber,
                'sequential_number' => $sequentialNumber,
                'management_code' => $this->generateManagementCode($organizationId, $departmentId, $sequentialNumber, $year),
                'components' => [
                    'sequence' => $sequentialNumber,
                    'letter_type' => $letterType->code,
                    'organization' => $organization->code,
                    'department' => $department->code,
                    'branch' => $branch->code,
                    'month_roman' => $romanMonth,
                    'year' => $year,
                ]
            ];
        });
    }

    /**
     * Preview letter number without incrementing counter.
     *
     * @param int $organizationId
     * @param int $departmentId
     * @param int $branchId
     * @param int $letterTypeId
     * @param DateTime $letterDate
     * @return array
     */
    public function previewLetterNumber(
        int $organizationId,
        int $departmentId,
        int $branchId,
        int $letterTypeId,
        DateTime $letterDate
    ): array {
        $year = $letterDate->format('Y');
        $month = (int) $letterDate->format('n');
        $romanMonth = $this->toRomanNumeral($month);
        
        // Get current config or estimate next number
        $config = LetterNumberingConfig::where([
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
            'current_year' => $year
        ])->first();
        
        $sequentialNumber = $config ? $config->current_counter + 1 : 1;
        
        // Get required data
        $organization = Organization::findOrFail($organizationId);
        $department = Department::findOrFail($departmentId);
        $branch = Branch::findOrFail($branchId);
        $letterType = LetterType::findOrFail($letterTypeId);
        
        // Format preview
        $formattedNumber = sprintf(
            '%05d/%s/%s/%s/%s/%s/%s',
            $sequentialNumber,
            strtoupper($letterType->code),
            strtoupper($organization->code),
            strtoupper($department->code),
            strtoupper($branch->code),
            $romanMonth,
            $year
        );
        
        return [
            'number' => $formattedNumber,
            'is_preview' => true,
            'next_sequence' => $sequentialNumber,
        ];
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
        $config = LetterNumberingConfig::where([
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
            'current_year' => $year
        ])->first();

        return $config ? $config->current_counter : 0;
    }
}
