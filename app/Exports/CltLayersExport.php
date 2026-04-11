<?php

namespace App\Exports;

use App\Models\CltLayer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CltLayersExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return CltLayer::with(['layup.supplier'])->orderBy('layer_order')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Layup', 'Supplier', 'Layer Order', 'Thickness', 'Width', 'Angle', 'Created At'];
    }

    public function map($l): array
    {
        return [
            $l->id,
            $l->layup->name,
            $l->layup->supplier->name,
            $l->layer_order,
            $l->thickness,
            $l->width,
            $l->angle,
            $l->created_at->toDateString(),
        ];
    }
}
