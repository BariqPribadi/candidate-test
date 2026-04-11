<?php

namespace App\Exports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuppliersExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return Supplier::withCount('layups')->latest()->get();
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Contact', 'Address', 'Certification', 'Total Layups', 'Created At'];
    }

    public function map($supplier): array
    {
        return [
            $supplier->id,
            $supplier->name,
            $supplier->contact ?? '',
            $supplier->address ?? '',
            $supplier->certification ?? '',
            $supplier->layups_count,
            $supplier->created_at->toDateString(),
        ];
    }
}
