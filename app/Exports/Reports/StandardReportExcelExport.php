<?php

namespace App\Exports\Reports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

/**
 * Black & white Excel layout that matches reports/pdf/standard-report.blade.php.
 * Used for: maintenance_history, vehicle_status, monthly_maintenance,
 *           maintenance_schedule, maintenance_cost.
 */
class StandardReportExcelExport implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    private const COMPANY = 'Port Equipment Co Ltd.';

    private const ADDRESS = [
        '*649, 308 Street Preah Ssowath',
        'Sangkat Sras Chork',
        'Khan Daun penh, Phnom penh',
        'Cambodia',
    ];

    private const HEADER_ROW = 10;     // table header row
    private const FIRST_DATA_ROW = 11; // first data row

    private array $headers = [];
    private array $body = [];
    private ?array $totalRow = null;
    private array $colTypes = [];
    private array $boldCols = [];
    private array $rows = [];
    private array $openCells = [];     // [[row, col], ...] cells shown bold italic

    private int $n;                    // number of columns used by the layout
    private int $left;                 // columns used by the company name zone
    private int $right;                // columns used by the address zone
    private ?int $labelIndex = null;   // index of the TOTAL label cell
    private bool $labelOnly = false;
    private int $lastDataRow;
    private int $totalRowNumber = 0;
    private int $lastTableRow;
    private array $widths = [];

    public function __construct(private readonly array $report)
    {
        $this->headers = array_values($report['headers'] ?? []);
        $this->n = max(count($this->headers), 6);
        // Few columns (e.g. Monthly Maintenance): keep the side zones to one column
        // so the title keeps a wide middle zone.
        $this->left = $this->right = $this->n <= 7 ? 1 : max(2, (int) round($this->n * 0.28));

        $this->detectColumns();
        $this->splitTotalRow();
        $this->computeWidths();
        $this->buildRows();
    }

    /* ------------------------------------------------------------ data */

    private function detectColumns(): void
    {
        foreach ($this->headers as $i => $header) {
            $h = strtolower((string) $header);

            $type = 'text';
            if (str_contains($h, 'cost')) {
                $type = 'money';
            } else {
                foreach (['kilometers', 'records', 'schedules', 'interval', 'completed', 'in progress', 'pending'] as $k) {
                    if (str_contains($h, $k)) {
                        $type = 'number';
                        break;
                    }
                }
            }

            $this->colTypes[$i] = $type;
            $this->boldCols[$i] = in_array($h, ['reported cost', 'total cost'], true);
        }
    }

    private function splitTotalRow(): void
    {
        $rows = array_values(array_map(fn($r) => array_values((array) $r), $this->report['rows'] ?? []));

        if ($rows) {
            foreach (end($rows) as $cell) {
                if (is_string($cell) && str_starts_with(strtoupper(trim($cell)), 'TOTAL')) {
                    $this->totalRow = array_pop($rows);
                    break;
                }
            }
        }

        $this->body = $rows;

        if ($this->totalRow !== null) {
            foreach ($this->totalRow as $i => $cell) {
                if (is_string($cell) && str_starts_with(strtoupper(trim($cell)), 'TOTAL')) {
                    $this->labelIndex = $i;
                    break;
                }
            }

            $this->labelOnly = $this->labelIndex === 0
                && collect(array_slice($this->totalRow, 1))->every(fn($c) => $c === '' || $c === null);
        }
    }

    private function value(mixed $value, int $col): mixed
    {
        if ($value === null || $value === '') {
            return '';
        }

        $type = $this->colTypes[$col] ?? 'text';

        if (in_array($type, ['money', 'number'], true) && is_numeric($value)) {
            return $type === 'number' && floor((float) $value) == (float) $value
                ? (int) $value
                : (float) $value;
        }

        return $value;
    }

    private function blank(): array
    {
        return array_fill(0, $this->n, '');
    }

    private function buildRows(): void
    {
        $n = $this->n;
        $title = $this->report['title'] ?? 'Report';
        $half = (int) ceil($n / 2);

        // Rows 1-4: company (left) | title (center) | address (right).
        for ($i = 0; $i < 4; $i++) {
            $row = $this->blank();
            if ($i === 0) {
                $row[0] = self::COMPANY;
                $row[$this->left] = $title;
            }
            $row[$n - $this->right] = self::ADDRESS[$i];
            $this->rows[] = $row;
        }

        // Row 5: spacer.
        $this->rows[] = $this->blank();

        // Rows 6-7: information fields (two columns).
        $statusLabel = ($this->report['vehicle_status_label'] ?? '') ?: 'All Vehicle Statuses';

        $r = $this->blank();
        $r[0] = 'Generated At';
        $r[1] = ': ' . ($this->report['generated_at'] ?? '');
        $r[$half] = 'Generated By';
        $r[$half + 1] = ': ' . ($this->report['generated_by'] ?? '');
        $this->rows[] = $r;

        $r = $this->blank();
        $r[0] = 'Date Range';
        $r[1] = ': ' . ($this->report['period_label'] ?? '');
        $r[$half] = 'Vehicle Status';
        $r[$half + 1] = ': ' . $statusLabel;
        $this->rows[] = $r;

        // Row 8: spacer, row 9: section title, row 10: table header.
        $this->rows[] = $this->blank();
        $r = $this->blank();
        $r[0] = 'Report Details';
        $this->rows[] = $r;
        $this->rows[] = array_pad($this->headers, $n, '');

        // Data rows.
        $rowNumber = self::FIRST_DATA_ROW;

        foreach ($this->body as $row) {
            $out = $this->blank();
            foreach ($row as $i => $cell) {
                $out[$i] = $this->value($cell, $i);

                if (is_string($cell) && in_array(strtolower(str_replace('_', ' ', $cell)), ['in progress', 'open'], true)) {
                    $this->openCells[] = [$rowNumber, $i + 1];
                }
            }
            $this->rows[] = $out;
            $rowNumber++;
        }

        if (empty($this->body)) {
            $r = $this->blank();
            $r[0] = 'No records found.';
            $this->rows[] = $r;
            $rowNumber++;
        }

        $this->lastDataRow = $rowNumber - 1;
        $this->lastTableRow = $this->lastDataRow;

        // TOTAL row.
        if ($this->totalRow !== null) {
            $t = $this->blank();
            foreach ($this->totalRow as $i => $cell) {
                $t[$i] = $this->value($cell, $i);
            }

            // Empty cells before the label are merged into one label cell.
            if ($this->labelIndex !== null && $this->labelIndex > 0) {
                $label = $t[$this->labelIndex];
                for ($i = 0; $i <= $this->labelIndex; $i++) {
                    $t[$i] = '';
                }
                $t[0] = $label;
            }

            $this->rows[] = $t;
            $this->totalRowNumber = $rowNumber;
            $this->lastTableRow = $rowNumber;
        }
    }

    /* ---------------------------------------------------------- Excel API */

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        $title = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->report['title'] ?? 'Report');

        return mb_substr($title ?: 'Report', 0, 31);
    }

    /**
     * Column widths come from the content, then every report is scaled up to the
     * same minimum total width so reports with few columns are not narrower.
     */
    private function computeWidths(): void
    {
        $target = 190;   // minimum total sheet width (in Excel character units)
        $raw = [];

        for ($i = 0; $i < $this->n; $i++) {
            $longest = mb_strlen((string) ($this->headers[$i] ?? '')) * 1.15;

            foreach ($this->body as $row) {
                $longest = max($longest, mb_strlen((string) ($row[$i] ?? '')) + 3);
            }

            if (($this->colTypes[$i] ?? null) === 'money') {
                $longest = max($longest, 13);
            }

            $raw[$i] = min(max($longest, 12), 38);
        }

        $total = array_sum($raw);
        $factor = $total > 0 && $total < $target ? $target / $total : 1;

        foreach ($raw as $i => $width) {
            $this->widths[Coordinate::stringFromColumnIndex($i + 1)] = min($width * $factor, 45);
        }
    }

    public function columnWidths(): array
    {
        return $this->widths;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $n = $this->n;
                $c = fn(int $i) => Coordinate::stringFromColumnIndex($i);
                $last = $c($n);
                $black = ['rgb' => '000000'];
                $lastRow = $this->lastTableRow;

                // Base font and alignment.
                $sheet->getStyle("A1:{$last}{$lastRow}")->applyFromArray([
                    'font' => ['name' => 'Arial', 'size' => 10, 'color' => $black],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                /* Header block (rows 1-4) */

                $midStart = $this->left + 1;
                $midEnd = $n - $this->right;
                $addrStart = $n - $this->right + 1;

                $sheet->mergeCells("A1:{$c($this->left)}4");
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);

                $sheet->mergeCells("{$c($midStart)}1:{$c($midEnd)}4");
                $sheet->getStyle("{$c($midStart)}1")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 22],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => false, 'shrinkToFit' => true],
                ]);

                for ($r = 1; $r <= 4; $r++) {
                    $sheet->mergeCells("{$c($addrStart)}{$r}:{$last}{$r}");
                    $sheet->getStyle("{$c($addrStart)}{$r}")->applyFromArray([
                        'font' => ['size' => 9, 'color' => ['rgb' => '333333']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                    ]);
                    $sheet->getRowDimension($r)->setRowHeight(17);
                }

                // Thick rule under the header.
                $sheet->getStyle("A4:{$last}4")->getBorders()->getBottom()
                    ->setBorderStyle(Border::BORDER_MEDIUM)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF000000'));

                $sheet->getRowDimension(5)->setRowHeight(6);

                /* Information fields (rows 6-7) */

                $half = (int) ceil($n / 2);

                foreach ([6, 7] as $r) {
                    $sheet->mergeCells("B{$r}:{$c($half)}{$r}");
                    $sheet->mergeCells("{$c($half + 2)}{$r}:{$last}{$r}");
                    $sheet->getStyle("A{$r}")->getFont()->setBold(true);
                    $sheet->getStyle("{$c($half + 1)}{$r}")->getFont()->setBold(true);
                    $sheet->getStyle("A{$r}:{$last}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("A{$r}:{$last}{$r}")->getFont()->setSize(11);
                    $sheet->getRowDimension($r)->setRowHeight(18);
                }

                $sheet->getRowDimension(8)->setRowHeight(6);

                /* Section title (row 9) */

                $sheet->getStyle('A9')->getFont()->setBold(true)->setSize(12);
                $sheet->getRowDimension(9)->setRowHeight(20);

                /* Table header (row 10) */

                $h = self::HEADER_ROW;
                $sheet->getStyle("A{$h}:{$last}{$h}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '374151']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => $black],
                        'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => $black],
                    ],
                ]);
                $sheet->getRowDimension($h)->setRowHeight(32);

                /* Body rows */

                $first = self::FIRST_DATA_ROW;

                for ($r = $first; $r <= $this->lastDataRow; $r++) {
                    $sheet->getRowDimension($r)->setRowHeight(22);
                    $sheet->getStyle("A{$r}:{$last}{$r}")->getBorders()->getBottom()
                        ->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFC8C8C8'));

                    // Light gray banding on every second row.
                    if (($r - $first) % 2 === 1) {
                        $sheet->getStyle("A{$r}:{$last}{$r}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
                    }
                }

                if (empty($this->body)) {
                    $sheet->mergeCells("A{$first}:{$last}{$first}");
                    $sheet->getStyle("A{$first}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                /* Column alignment and number formats */

                foreach ($this->colTypes as $i => $type) {
                    $col = $c($i + 1);
                    $range = "{$col}{$first}:{$col}{$lastRow}";

                    if ($type === 'text') {
                        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                        continue;
                    }

                    $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                    if ($lastRow >= $first) {
                        $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getNumberFormat()
                            ->setFormatCode($type === 'money' ? '$#,##0.00' : '#,##0');
                    }

                    if ($this->boldCols[$i] ?? false) {
                        $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getFont()->setBold(true);
                    }
                }

                // "In Progress" statuses: bold italic.
                foreach ($this->openCells as [$r, $col]) {
                    $sheet->getStyle($c($col) . $r)->getFont()->setBold(true)->setItalic(true);
                }

                /* TOTAL row */

                if ($this->totalRowNumber) {
                    $t = $this->totalRowNumber;

                    $sheet->getRowDimension($t)->setRowHeight(26);
                    $sheet->getStyle("A{$t}:{$last}{$t}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                        'borders' => [
                            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => $black],
                        ],
                    ]);

                    if ($this->labelOnly) {
                        $sheet->mergeCells("A{$t}:{$last}{$t}");
                        $sheet->getStyle("A{$t}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    } elseif ($this->labelIndex !== null && $this->labelIndex > 0) {
                        $sheet->mergeCells("A{$t}:{$c($this->labelIndex + 1)}{$t}");
                        $sheet->getStyle("A{$t}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    }
                }

                // Closing rule under the table.
                $sheet->getStyle("A{$lastRow}:{$last}{$lastRow}")->getBorders()->getBottom()
                    ->setBorderStyle(Border::BORDER_MEDIUM)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF000000'));

                /* Sheet / print setup */

                $sheet->setShowGridlines(false);
                $sheet->setPrintGridlines(false);

                // Keep the report header and table header visible while scrolling the data rows.
                $sheet->freezePane('A' . $first);

                $sheet->getPageSetup()
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setRowsToRepeatAtTopByStartAndEnd($h, $h);
                $sheet->getPageSetup()->setFitToPage(true);
                $sheet->getPageSetup()->setPrintArea("A1:{$last}{$lastRow}");

                // 12.7 mm / 10.6 mm margins, like the PDF.
                $sheet->getPageMargins()->setLeft(0.5)->setRight(0.5)->setTop(0.42)->setBottom(0.42);
            },
        ];
    }
}