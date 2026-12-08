<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Export generik laporan: header + baris array. Dipakai Admin\ReportController. */
class ReportExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(protected array $headings, protected array $rows) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        return $this->rows;
    }
}
