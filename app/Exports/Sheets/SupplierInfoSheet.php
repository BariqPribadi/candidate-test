<?php

namespace App\Exports\Sheets;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierInfoSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Supplier';
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Contact', 'Address', 'Certification'];
    }

    public function array(): array
    {
        return [[
            $this->supplier->id,
            $this->supplier->name,
            $this->supplier->contact ?? '',
            $this->supplier->address ?? '',
            $this->supplier->certification ?? '',
        ]];
    }
}
