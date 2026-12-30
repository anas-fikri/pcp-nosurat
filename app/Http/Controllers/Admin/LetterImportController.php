<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Department;
use App\Models\Organization;
use App\Models\Branch;
use App\Models\User;
use App\Services\LetterNumberingService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LetterImportController extends Controller
{
    protected LetterNumberingService $numberingService;

    public function __construct(LetterNumberingService $numberingService)
    {
        $this->numberingService = $numberingService;
    }

    public function index()
    {
        return view('admin.letters.import');
    }

    public function preview(Request $request)
    {
        // Custom error handler to convert PHP warnings/notices to exceptions
        $errorHandler = function($errno, $errstr, $errfile, $errline) {
            Log::warning('PHP Warning/Notice captured', [
                'errno' => $errno,
                'errstr' => $errstr,
                'errfile' => $errfile,
                'errline' => $errline,
            ]);
            throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
        };
        
        $previousHandler = set_error_handler($errorHandler);
        ob_start(); // Start output buffering
        
        try {
            // Validate with JSON response for AJAX
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'file' => 'required|mimes:xlsx,xls|max:2048',
            ]);

            if ($validator->fails()) {
                Log::warning('Import Preview - Validation Failed', [
                    'errors' => $validator->errors()->toArray(),
                    'user_id' => auth()->id(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first()
                ], 422);
            }

            $file = $request->file('file');
            
            if (!$file) {
                Log::warning('Import Preview - File Not Found', [
                    'user_id' => auth()->id(),
                    'request_files' => $request->allFiles(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 400);
            }

            Log::info('Import Preview - File Uploaded', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'user_id' => auth()->id(),
            ]);

            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            foreach ($rows as $i => $row) {
                // Nilai mentah, supaya tanggal tidak bergantung pada format tampilan sel.
                $rows[$i][0] = $sheet->getCell('A' . ($i + 1))->getCalculatedValue();
            }

            // Remove header rows (row 1 = instructions, row 2 = empty, row 3 = headers)
            // Data starts from row 4 (index 3)
            if (count($rows) > 3) {
                $rows = array_slice($rows, 3); // Skip first 3 rows
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak memiliki data yang valid. Pastikan data dimulai dari baris ke-4.'
                ]);
            }

        $previewData = [];
        $user = auth()->user();
        
        // Jumlah baris sebelumnya per counter
        $offsets = [];

        foreach ($rows as $index => $row) {
            if (empty($row[0])) continue; // Skip empty rows

            // Format Template:
            // A: tanggal (0)
            // B: jenis - kode jenis surat (1)
            // C: cabang - kode cabang (2)
            // D: perihal (3)
            // E: kepada (4)
            // F: dari (5)
            // G: jabatan (6)
            // H: menyetujui (7)
            // I: kode perusahaan (8)
            // J: kode departemen (9)
            
            try {
                $date = $this->parseDate($row[0]);
                $subject = trim($row[3] ?? '');
                $kodePerusahaan = strtoupper(trim($row[8] ?? ''));

                $org = $this->resolveOrganization($user, Organization::where('code', $kodePerusahaan)->first()?->id, $kodePerusahaan);
                $type = $this->resolveType($org, trim($row[1] ?? ''));
                $branch = $this->resolveBranch($org, strtoupper(trim($row[2] ?? '')));
                $unit = $this->resolveUnit($org, trim($row[9] ?? ''), $user);

                if ($subject === '') {
                    throw new \InvalidArgumentException('Perihal kosong');
                }

                $key = "{$org->id}-{$unit->counterUnitId()}-{$date->format('Y')}";
                $offset = $offsets[$key] ?? 0;
                $offsets[$key] = $offset + 1;

                $preview = $this->numberingService->previewLetterNumber(
                    $org->id, $unit->id, $branch->id, $type->id, $date, $offset
                );

                $previewData[] = [
                    'status' => 'valid',
                    'generated_number' => $preview['number'],
                    'details' => [
                        'date' => $date->format('Y-m-d'),
                        'subject' => $subject,
                        'to' => trim($row[4] ?? ''),
                        'from' => trim($row[5] ?? ''),
                        'position' => trim($row[6] ?? ''),
                        'approver' => trim($row[7] ?? ''),
                        'type_id' => $type->id,
                        'type_code' => $type->code,
                        'type_name' => $type->name,
                        'branch_code' => $branch->code,
                        'department_id' => $unit->id,
                        'organization_id' => $org->id,
                    ]
                ];

            } catch (\Exception $e) {
                Log::warning('Import Preview - Row Processing Error', [
                    'row' => $index + 4,
                    'error' => $e->getMessage(),
                    'row_data' => $row,
                ]);
                $previewData[] = [
                    'status' => 'error',
                    'message' => $e->getMessage(),
                    'row' => $index + 4
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $previewData
        ]);
        } catch (\Exception $e) {
            Log::error('Import Preview Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        } finally {
            // Always clean up
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            restore_error_handler();
        }
    }

    public function store(Request $request)
    {
        $request->validate(['data' => 'required|array']);
        
        $user = auth()->user();
        $importedCount = 0;
        
        DB::beginTransaction();
        try {
            foreach ($request->data as $item) {
                if ($item['status'] !== 'valid') continue;
                
                $details = $item['details'];
                
                // Data datang dari browser, jadi semua relasinya diperiksa ulang.
                $org = $this->resolveOrganization($user, $details['organization_id'] ?? null);
                $type = LetterType::where('organization_id', $org->id)->active()->findOrFail($details['type_id'] ?? null);
                $branch = $this->resolveBranch($org, $details['branch_code'] ?? '');
                $unit = Department::where('organization_id', $org->id)->active()->findOrFail($details['department_id'] ?? null);

                $numberData = $this->numberingService->generateLetterNumber(
                    $org->id,
                    $unit->id,
                    $branch->id,
                    $type->id,
                    new \DateTime($details['date'])
                );

                Letter::create([
                    'organization_id' => $org->id,
                    'department_id' => $unit->id,
                    'branch_id' => $branch->id,
                    'letter_type_id' => $type->id,
                    'from_user_id' => $user->id,
                    'number' => $numberData['number'],
                    'subject' => $details['subject'],
                    'content' => 'Imported Letter - Dari: ' . ($details['from'] ?? '') . ', Jabatan: ' . ($details['position'] ?? ''),
                    'letter_date' => $details['date'],
                    'to_recipients' => ['name' => $details['to']],
                    'status' => 'active',
                    'metadata' => [
                        'approver_name' => $details['approver'] ?? null,
                        'position_name' => $details['position'] ?? null,
                    ],
                ]);
                $importedCount++;
            }
            DB::commit();
            
            Log::info('Import Store - Success', [
                'imported_count' => $importedCount,
                'user_id' => $user->id,
            ]);
            
            return response()->json(['success' => true, 'count' => $importedCount]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Import Store Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Download Excel template for letter import.
     */
    public function downloadTemplate()
    {
        $user = auth()->user();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import Surat');

        // ========== ROW 1: Title ==========
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT SURAT');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '667EEA'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ========== ROW 2: Instructions ==========
        $sheet->setCellValue('A2', 'Petunjuk: Isi data mulai dari baris 4. Nomor surat akan di-generate otomatis oleh sistem. Jangan ubah format kolom.');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 10,
                'color' => ['rgb' => '64748B'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FEF3C7'],
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(25);

        // ========== ROW 3: Headers ==========
        $headers = [
            'A3' => 'Tanggal',
            'B3' => 'Jenis',
            'C3' => 'Cabang',
            'D3' => 'Perihal',
            'E3' => 'Kepada',
            'F3' => 'Dari',
            'G3' => 'Jabatan',
            'H3' => 'Menyetujui',
            'I3' => 'Kode Perusahaan',
            'J3' => 'Kode Unit',
        ];
        
        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        
        $sheet->getStyle('A3:J3')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '667EEA'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '667EEA'],
                ],
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(25);

        // ========== ROW 4: Example Data ==========
        $exampleData = [
            'A4' => now()->format('Y-m-d'),
            'B4' => 'SK', // Contoh kode jenis surat
            'C4' => 'JKT', // Contoh kode cabang
            'D4' => 'Contoh Perihal Surat',
            'E4' => 'PT. Contoh Tujuan',
            'F4' => 'Nama Pengirim',
            'G4' => 'Manager',
            'H4' => 'Nama Approver',
            'I4' => 'YTP', // Contoh kode perusahaan (YTP atau PBA)
            'J4' => $this->unitOptions($user)->last()?->code_path ?? 'OPS-ICT-DEV', // Kode unit lengkap
        ];
        
        foreach ($exampleData as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }
        
        $sheet->getStyle('A4:J4')->applyFromArray([
            'font' => [
                'italic' => true,
                'color' => ['rgb' => '94A3B8'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F1F5F9'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);

        // ========== Column Widths ==========
        $sheet->getColumnDimension('A')->setWidth(15); // Tanggal
        $sheet->getColumnDimension('B')->setWidth(12); // Jenis
        $sheet->getColumnDimension('C')->setWidth(12); // Cabang
        $sheet->getColumnDimension('D')->setWidth(40); // Perihal
        $sheet->getColumnDimension('E')->setWidth(30); // Kepada
        $sheet->getColumnDimension('F')->setWidth(25); // Dari
        $sheet->getColumnDimension('G')->setWidth(20); // Jabatan
        $sheet->getColumnDimension('H')->setWidth(25); // Menyetujui
        $sheet->getColumnDimension('I')->setWidth(18); // Kode Perusahaan
        $sheet->getColumnDimension('J')->setWidth(22); // Kode Unit

        // ========== Sheet 2: Kode Jenis Surat (Reference) ==========
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Kode Jenis Surat');
        
        // Header for reference sheet
        $refSheet->setCellValue('A1', 'DAFTAR KODE JENIS SURAT');
        $refSheet->mergeCells('A1:B1');
        $refSheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '667EEA']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        
        $refSheet->setCellValue('A2', 'Kode');
        $refSheet->setCellValue('B2', 'Nama Jenis Surat');
        $refSheet->getStyle('A2:B2')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);
        
        // Get letter types for reference
        $letterTypes = LetterType::where('organization_id', $user->organization_id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['code', 'name']);
        
        $row = 3;
        foreach ($letterTypes as $type) {
            $refSheet->setCellValue('A' . $row, $type->code);
            $refSheet->setCellValue('B' . $row, $type->name);
            $row++;
        }
        
        $refSheet->getColumnDimension('A')->setWidth(15);
        $refSheet->getColumnDimension('B')->setWidth(40);

        // ========== Sheet 3: Kode Unit (Reference) ==========
        $unitSheet = $spreadsheet->createSheet();
        $unitSheet->setTitle('Kode Unit');
        $unitSheet->fromArray(['Kode Perusahaan', 'Kode Unit', 'Level', 'Nama Unit'], null, 'A1');
        $unitSheet->getStyle('A1:D1')->getFont()->setBold(true);
        foreach ($this->unitOptions($user) as $i => $unit) {
            $unitSheet->fromArray([$unit->organization->code, $unit->code_path, $unit->level_label, $unit->full_path], null, 'A' . ($i + 2));
        }
        foreach (['A' => 18, 'B' => 22, 'C' => 18, 'D' => 60] as $col => $width) {
            $unitSheet->getColumnDimension($col)->setWidth($width);
        }

        // Set active sheet back to first
        $spreadsheet->setActiveSheetIndex(0);

        // Create response
        $filename = 'template-import-surat-' . now()->format('Y-m-d') . '.xlsx';
        
        $writer = new Xlsx($spreadsheet);
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function unitOptions(User $user)
    {
        return Department::options($user->accessibleOrganizationIds());
    }

    /**
     * Tanggal dari sel tanggal Excel, atau teks YYYY-MM-DD / DD/MM/YYYY / DD-MM-YYYY.
     * Format lain ditolak karena 01/02/2026 bisa terbaca sebagai 2 Januari.
     */
    private function parseDate(mixed $value): \DateTime
    {
        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value);
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $date = \DateTime::createFromFormat($format, trim((string) $value));
            $errors = \DateTime::getLastErrors();
            if ($date && ! ($errors && $errors['warning_count'])) {
                return $date;
            }
        }

        throw new \InvalidArgumentException("Tanggal tidak dikenali: {$value} (pakai YYYY-MM-DD atau DD/MM/YYYY)");
    }

    private function resolveOrganization(User $user, mixed $id, ?string $label = null): Organization
    {
        if (! $id) {
            throw new \InvalidArgumentException($label ? "Kode Perusahaan tidak ditemukan: {$label}" : 'Kode Perusahaan kosong');
        }
        if (! in_array((int) $id, $user->accessibleOrganizationIds(), true)) {
            throw new \InvalidArgumentException('Anda tidak memiliki akses ke perusahaan ' . ($label ?? $id));
        }

        return Organization::findOrFail($id);
    }

    private function resolveType(Organization $org, string $code): LetterType
    {
        return LetterType::where('organization_id', $org->id)->active()->where('code', $code)->first()
            ?? throw new \InvalidArgumentException("Kode Jenis Surat tidak ditemukan di {$org->code}: {$code}");
    }

    private function resolveBranch(Organization $org, string $code): Branch
    {
        return Branch::active()->where('code', $code)
            ->where(fn ($q) => $q
                ->where('organization_id', $org->id)
                ->orWhereHas('organizations', fn ($q) => $q->whereKey($org->id)))
            ->first()
            ?? throw new \InvalidArgumentException("Kode Cabang tidak ditemukan di {$org->code}: {$code}");
    }

    /**
     * Menerima kode lengkap (OPS-ICT-DEV) atau bagian akhirnya (ICT-DEV, DEV) selama
     * hanya cocok dengan satu unit. Kolom kosong memakai unit user.
     */
    private function resolveUnit(Organization $org, string $input, User $user): Department
    {
        $units = Department::options([$org->id]);

        if ($input === '') {
            return $units->firstWhere('id', $user->department_id)
                ?? throw new \InvalidArgumentException('Kode Unit kosong');
        }

        $codes = preg_split('/\s*[-\/.>]\s*/', strtoupper($input));
        $codesOf = fn (Department $unit) => $unit->lineage()->map(fn ($u) => strtoupper($u->code))->all();

        $matches = $units->filter(fn ($unit) => array_slice($codesOf($unit), -count($codes)) === $codes);
        $exact = $matches->filter(fn ($unit) => $codesOf($unit) === $codes);
        $matches = $exact->isNotEmpty() ? $exact : $matches;

        return match ($matches->count()) {
            1 => $matches->first(),
            0 => throw new \InvalidArgumentException("Kode Unit tidak ditemukan di {$org->code}: {$input}"),
            default => throw new \InvalidArgumentException("Kode Unit {$input} dimiliki lebih dari satu unit. Tulis lengkap: " . $matches->pluck('code_path')->implode(' atau ')),
        };
    }
}
