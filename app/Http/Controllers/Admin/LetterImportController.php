<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterType;
use App\Models\Department;
use App\Services\LetterNumberingService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:2048',
        ]);

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Remove header
        array_shift($rows);

        $previewData = [];
        $user = auth()->user();
        
        // Simulating sequence - we need to establish a base
        // Note: This simulation assumes no other letters are created concurrently.
        // For accurate preview, we just show what it *would* be based on current state.
        
        // Group by type/department/date to handle concurrent increment simulation locally
        $simulatedCounters = []; 

        foreach ($rows as $index => $row) {
            if (empty($row[0])) continue; // Skip empty rows

            // Format: Date | Subject | To | Code Jenis | Code Dept
            // Example: 2024-01-01 | Undangan | PT A | SKP | HRD
            
            try {
                $date = \Carbon\Carbon::parse($row[0]);
                $subject = $row[1];
                $to = $row[2];
                $typeCode = $row[3];
                $deptCode = $row[4];

                // Find IDs
                $type = LetterType::where('code', $typeCode)->where('organization_id', $user->organization_id)->first();
                $dept = Department::where('code', $deptCode)->where('organization_id', $user->organization_id)->first();

                if (!$type || !$dept) {
                    $previewData[] = [
                        'status' => 'error',
                        'message' => "Invalid Code: Type=$typeCode, Dept=$deptCode",
                        'row' => $index + 2
                    ];
                    continue;
                }

                // Simulate Numbering
                // We use a custom method or just preview using current DB state + local increment
                $key = "{$dept->id}-{$date->format('Y')}";
                if (!isset($simulatedCounters[$key])) {
                     $simulatedCounters[$key] = $this->numberingService->getCurrentCounter($user->organization_id, $dept->id, $date->format('Y'));
                }
                $simulatedCounters[$key]++;
                
                // Manually construct number for preview (reusing logic from Service would be better if Service accepted a manual sequence)
                // We'll use the service's preview method and simple logic
                // Actually, accessing the service preview for *each* row might be heavy and doesn't account for the batch itself.
                // We must construct it manually here for batch simulation.
                
                $romanMonth = $this->toRoman($date->format('n'));
                $orgCode = $user->organization->code;
                
                // Format: 00001/SKP/YTP/HRD/JKT/I/2026
                $branchCode = $user->branch ? $user->branch->code : 'XXX'; // Fallback
                
                $generatedNumber = sprintf(
                    '%05d/%s/%s/%s/%s/%s/%s',
                    $simulatedCounters[$key],
                    strtoupper($type->code),
                    strtoupper($orgCode),
                    strtoupper($dept->code),
                    strtoupper($branchCode),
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
                        'to' => $to,
                        'type_id' => $type->id,
                        'department_id' => $dept->id,
                    ]
                ];

            } catch (\Exception $e) {
                $previewData[] = [
                    'status' => 'error',
                    'message' => $e->getMessage(),
                    'row' => $index + 2
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $previewData
        ]);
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
                
                // Real Generation
                $numberData = $this->numberingService->generateLetterNumber(
                    $user->organization_id,
                    $details['department_id'],
                    $user->branch_id ?? 1,
                    $details['type_id'],
                    new \DateTime($details['date'])
                );

                Letter::create([
                    'organization_id' => $user->organization_id,
                    'department_id' => $details['department_id'],
                    'branch_id' => $user->branch_id,
                    'letter_type_id' => $details['type_id'],
                    'from_user_id' => $user->id,
                    'letter_number' => $numberData['number'],
                    'sequential_number' => $numberData['sequential_number'],
                    'subject' => $details['subject'],
                    'content' => 'Imported Letter',
                    'letter_date' => $details['date'],
                    'to_name' => $details['to'],
                    'status' => 'approved', // Imported legacy letters usually approved? Or pending?
                                          // User requirement 6 just says "preview".
                                          // Assuming imported = historical data = approved.
                    'is_imported' => true, // Flag for Export Requirement
                ]);
                $importedCount++;
            }
            DB::commit();
            
            return response()->json(['success' => true, 'count' => $importedCount]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function toRoman($month) {
        $map = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'];
        return $map[$month] ?? '';
    }
}
