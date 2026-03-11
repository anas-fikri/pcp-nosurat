<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Department;
use App\Models\Organization;
use App\Services\LetterNumberingService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
        
        // Simulating sequence
        $simulatedCounters = []; 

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
                $date = \Carbon\Carbon::parse($row[0]);
                $typeCode = trim($row[1] ?? '');
                $branchCode = strtoupper(trim($row[2] ?? ''));
                $subject = trim($row[3] ?? '');
                $kepada = trim($row[4] ?? '');
                $dari = trim($row[5] ?? '');
                $jabatan = trim($row[6] ?? '');
                $menyetujui = trim($row[7] ?? '');
                $kodePerusahaan = strtoupper(trim($row[8] ?? '')); // Kode Perusahaan (YTP, PBA, etc.)
                $kodeDepartemen = strtoupper(trim($row[9] ?? '')); // Kode Departemen

                if (empty($kodePerusahaan)) {
                    $previewData[] = [
                        'status' => 'error',
                        'message' => "Kode Perusahaan kosong (harus YTP atau PBA)",
                        'row' => $index + 4
                    ];
                    continue;
                }

                // Find Organization by code from Excel
                $org = Organization::where('code', $kodePerusahaan)->first();
                if (!$org) {
                    $previewData[] = [
                        'status' => 'error',
                        'message' => "Kode Perusahaan tidak ditemukan: $kodePerusahaan",
                        'row' => $index + 4
                    ];
                    continue;
                }
                $orgId = $org->id;

                // Find Letter Type by code - use organization from Excel
                $type = LetterType::where('code', $typeCode)
                    ->where('organization_id', $orgId)
                    ->first();

                // Use department code from Excel, fallback to user's department
                $dept = $user->department;
                $deptId = $dept ? $dept->id : 1;
                $deptCode = !empty($kodeDepartemen) ? $kodeDepartemen : ($dept ? $dept->code : 'DEPT');

                if (!$type) {
                    $previewData[] = [
                        'status' => 'error',
                        'message' => "Kode Jenis Surat tidak ditemukan: $typeCode",
                        'row' => $index + 4 // Actual Excel row number
                    ];
                    continue;
                }

                if (empty($branchCode)) {
                    $previewData[] = [
                        'status' => 'error',
                        'message' => "Kode Cabang kosong",
                        'row' => $index + 4
                    ];
                    continue;
                }

                // Simulate Numbering - use organization from Excel
                $key = "{$orgId}-{$deptId}-{$date->format('Y')}";
                if (!isset($simulatedCounters[$key])) {
                     $simulatedCounters[$key] = $this->numberingService->getCurrentCounter($orgId, $deptId, $date->format('Y'));
                }
                $simulatedCounters[$key]++;
                
                // Construct preview number - use kodePerusahaan from Excel
                $romanMonth = $this->toRoman($date->format('n'));
                
                $generatedNumber = sprintf(
                    '%05d/%s/%s/%s/%s/%s/%s',
                    $simulatedCounters[$key],
                    strtoupper($type->code),
                    $kodePerusahaan, // Use company code from Excel (YTP or PBA)
                    strtoupper($deptCode),
                    $branchCode, // Use branch code from Excel
                    $romanMonth,
                    $date->format('Y')
                );

                $previewData[] = [
                    'status' => 'valid',
                    'row_data' => $row,
                    'generated_number' => $generatedNumber,
                    'details' => [
                        'date' => $date->format('Y-m-d'),
                        'subject' => $subject,
                        'to' => $kepada,
                        'from' => $dari,
                        'position' => $jabatan,
                        'approver' => $menyetujui,
                        'type_id' => $type->id,
                        'type_code' => $type->code,
                        'type_name' => $type->name,
                        'branch_code' => $branchCode, // Store branch code as string
                        'department_id' => $deptId,
                        'company_code' => $kodePerusahaan, // Store company code (YTP, PBA)
                        'organization_id' => $orgId, // Store organization ID for store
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
            
            // Clean up output buffer
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            restore_error_handler();
            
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
                
                // Real Generation - find branch by code from Excel, fallback to user's branch
                $branch = \App\Models\Branch::where('code', $details['branch_code'])->first();
                if (!$branch) {
                    throw new \Exception("Branch dengan kode '{$details['branch_code']}' tidak ditemukan.");
                }
                $branchId = $branch->id;

                // Use organization from Excel data, not user's default org
                $orgId = $details['organization_id'] ?? $user->organization_id;

                $numberData = $this->numberingService->generateLetterNumber(
                    $orgId,
                    $details['department_id'],
                    $branchId,
                    $details['type_id'],
                    new \DateTime($details['date'])
                );

                Letter::create([
                    'organization_id' => $orgId,
                    'department_id' => $details['department_id'],
                    'branch_id' => $branchId,
                    'letter_type_id' => $details['type_id'],
                    'from_user_id' => $user->id,
                    'number' => $numberData['number'],
                    'subject' => $details['subject'],
                    'content' => 'Imported Letter - Dari: ' . ($details['from'] ?? '') . ', Jabatan: ' . ($details['position'] ?? ''),
                    'letter_date' => $details['date'],
                    'to_recipients' => ['name' => $details['to']],
                    'status' => 'active',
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
            'J3' => 'Kode Departemen',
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
            'J4' => 'IT', // Contoh kode departemen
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
        $sheet->getColumnDimension('J')->setWidth(18); // Kode Departemen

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

    private function toRoman($month) {
        $map = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
        return $map[$month] ?? '';
    }
}
