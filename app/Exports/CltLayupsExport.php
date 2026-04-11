<?php

namespace App\Exports;

use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CltLayupsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return CltLayup::with('supplier')->withCount('layers')->withSum('layers', 'thickness')->latest()->get();
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Supplier', 'Species', 'Status', 'Layer Count', 'Total Thickness (mm)', 'Created At'];
    }

    public function map($l): array
    {
        return [
            $l->id,
            $l->name,
            $l->supplier->name,
            $l->species ?? '',
            $l->status,
            $l->layers_count,
            $l->layers_sum_thickness ?? 0,
            $l->created_at->toDateString(),
        ];
    }
}
