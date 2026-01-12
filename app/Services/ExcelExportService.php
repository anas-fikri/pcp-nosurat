<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\Department;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Illuminate\Support\Carbon;

class ExcelExportService
{
    /**
     * Export letters to beautiful Excel file.
     */
    public function exportLetters(
        int $organizationId,
        ?int $departmentId = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Surat');

        // Company Header
        $this->addHeader($sheet, $startDate, $endDate);

        // Get data
        $query = Letter::with(['letterType:id,name,code', 'department:id,name,code', 'fromUser:id,name'])
            ->where('organization_id', $organizationId);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $letters = $query->orderByDesc('created_at')->get();

        // Table Header - Row 7
        $headerRow = 7;
        $headers = ['No', 'Nomor Surat', 'Tanggal', 'Perihal', 'Jenis Surat', 'Departemen', 'Pembuat', 'Status'];
        
        // Write headers using column letters
        $columns = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($columns as $idx => $col) {
            $sheet->setCellValue($col . $headerRow, $headers[$idx]);
        }

        // Style header row
        $headerRange = 'A' . $headerRow . ':H' . $headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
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
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        // Data rows
        $row = $headerRow + 1;
        $no = 1;
        foreach ($letters as $letter) {
            $sheet->setCellValue('A' . $row, $no);
            $sheet->setCellValue('B' . $row, $letter->letter_number);
            $sheet->setCellValue('C' . $row, $letter->letter_date?->format('d/m/Y'));
            $sheet->setCellValue('D' . $row, $letter->subject);
            $sheet->setCellValue('E' . $row, $letter->letterType?->name);
            $sheet->setCellValue('F' . $row, $letter->department?->name);
            $sheet->setCellValue('G' . $row, $letter->fromUser?->name ?? 'Unknown');
            $sheet->setCellValue('H' . $row, $this->getStatusLabel($letter->status));

            // Alternate row colors
            $fillColor = $no % 2 == 0 ? 'F8FAFC' : 'FFFFFF';
            $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $fillColor],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            // Center align No and Date columns
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Style status cell based on status
            $statusColor = $this->getStatusColor($letter->status);
            $sheet->getStyle('H' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => $statusColor['text']],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $statusColor['bg']],
                ],
            ]);

            $sheet->getRowDimension($row)->setRowHeight(25);
            $row++;
            $no++;
        }

        // Auto-size columns
        foreach ($columns as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Set minimum widths
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->getColumnDimension('D')->setWidth(40);

        // Summary section
        $summaryRow = $row + 2;
        $this->addSummary($sheet, $summaryRow, $letters);

        return $spreadsheet;
    }

    /**
     * Add header section to the sheet.
     */
    private function addHeader($sheet, $startDate, $endDate): void
    {
        // Title
        $sheet->setCellValue('A1', 'LAPORAN SURAT');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 18,
                'color' => ['rgb' => '667EEA'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(35);

        // Subtitle
        $sheet->setCellValue('A2', 'NoSurat v4.0 - Sistem Penomoran Surat');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => 12,
                'color' => ['rgb' => '64748B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // Period info
        $periodText = 'Periode: ';
        if ($startDate && $endDate) {
            $periodText .= Carbon::parse($startDate)->format('d M Y') . ' - ' . Carbon::parse($endDate)->format('d M Y');
        } else {
            $periodText .= 'Semua Data';
        }
        
        $sheet->setCellValue('A4', $periodText);
        $sheet->mergeCells('A4:H4');
        $sheet->getStyle('A4')->applyFromArray([
            'font' => [
                'italic' => true,
                'color' => ['rgb' => '64748B'],
            ],
        ]);

        // Generated date
        $sheet->setCellValue('A5', 'Digenerate: ' . now()->format('d M Y, H:i'));
        $sheet->mergeCells('A5:H5');
        $sheet->getStyle('A5')->applyFromArray([
            'font' => [
                'size' => 10,
                'color' => ['rgb' => '94A3B8'],
            ],
        ]);
    }

    /**
     * Add summary section.
     */
    private function addSummary($sheet, $row, $letters): void
    {
        $sheet->setCellValue('A' . $row, 'RINGKASAN');
        $sheet->mergeCells('A' . $row . ':B' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => '667EEA'],
            ],
        ]);

        $summaryData = [
            ['Total Surat', $letters->count()],
            ['Draft', $letters->where('status', 'draft')->count()],
            ['Menunggu Persetujuan', $letters->whereIn('status', ['submitted', 'pending_approval'])->count()],
            ['Disetujui', $letters->where('status', 'approved')->count()],
            ['Selesai (Signed)', $letters->where('status', 'signed')->count()],
            ['Ditolak', $letters->where('status', 'rejected')->count()],
        ];

        $row++;
        foreach ($summaryData as $item) {
            $sheet->setCellValue('A' . $row, $item[0]);
            $sheet->setCellValue('B' . $row, $item[1]);
            
            $sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
            
            $sheet->getStyle('B' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            
            $row++;
        }
    }

    /**
     * Get status label in Indonesian.
     */
    private function getStatusLabel(string $status): string
    {
        return match($status) {
            'draft' => 'Draft',
            'submitted', 'pending_approval' => 'Menunggu',
            'approved' => 'Disetujui',
            'signed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst($status),
        };
    }

    /**
     * Get status colors.
     */
    private function getStatusColor(string $status): array
    {
        return match($status) {
            'draft' => ['bg' => 'E2E8F0', 'text' => '64748B'],
            'submitted', 'pending_approval' => ['bg' => 'FEF3C7', 'text' => 'B45309'],
            'approved' => ['bg' => 'DBEAFE', 'text' => '1D4ED8'],
            'signed' => ['bg' => 'D1FAE5', 'text' => '047857'],
            'rejected' => ['bg' => 'FEE2E2', 'text' => 'DC2626'],
            default => ['bg' => 'F1F5F9', 'text' => '475569'],
        };
    }
}
