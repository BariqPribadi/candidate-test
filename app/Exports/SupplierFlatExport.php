<?php

namespace App\Exports;

use App\Models\CltLayer;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierFlatExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Export';
    }

    public function headings(): array
    {
        return [
            'Supplier Name', 'Contact', 'Address', 'Certification',
            'Layup Name', 'Species', 'Status',
            'Layer Order', 'Thickness (mm)', 'Width (mm)', 'Angle (°)',
        ];
    }

    public function collection()
    {
        return CltLayer::whereIn('layup_id', $this->supplier->layups->pluck('id'))
            ->with('layup')
            ->orderBy('layup_id')
            ->orderBy('layer_order')
            ->get();
    }

    public function map($layer): array
    {
        return [
            $this->supplier->name,
            $this->supplier->contact ?? '',
            $this->supplier->address ?? '',
            $this->supplier->certification ?? '',
            $layer->layup->name,
            $layer->layup->species ?? '',
            $layer->layup->status,
            $layer->layer_order,
            $layer->thickness,
            $layer->width,
            $layer->angle,
        ];
    }
}
