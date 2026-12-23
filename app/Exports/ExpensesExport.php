<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExpensesExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(private Collection $expenses, private float $total)
    {
    }

    public function headings(): array
    {
        return ['#', __('Date'), __('Category'), __('Amount (BDT)'), __('Payment Method'), __('Paid To'), __('Description'), __('Entered By')];
    }

    public function array(): array
    {
        $rows = $this->expenses->values()->map(fn ($e, $i) => [
            $i + 1,
            $e->expense_date->format('d-m-Y'),
            t_name($e->category->name),
            (float) $e->amount,
            $e->payment_method_label,
            $e->paid_to,
            $e->description,
            $e->user->name,
        ])->all();

        $rows[] = ['', '', __('TOTAL'), $this->total, '', '', '', ''];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $last = $this->expenses->count() + 2;
        $sheet->getStyle("D2:D{$last}")->getNumberFormat()->setFormatCode('#,##0.00');

        return [
            1 => ['font' => ['bold' => true]],
            $last => ['font' => ['bold' => true]],
        ];
    }
}
